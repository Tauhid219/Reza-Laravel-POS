<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\ProductSerial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Display POS terminal interface.
     */
    public function index(): View
    {
        $activeRegister = CashRegister::where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $categories = Category::where('status', true)->orderBy('name')->get();

        $products = Product::where('status', true)
            ->with(['category', 'unit'])
            ->with(['serials' => function ($q) {
                $q->where('status', 'in_stock');
            }])
            ->orderBy('name')
            ->get()
            ->map(function ($product) {
                $product->available_serials = $product->serials->pluck('serial_number')->toArray();
                return $product;
            });

        $customers = Customer::where('status', true)
            ->orderBy('is_walk_in', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $defaultCustomer = $customers->firstWhere('is_walk_in', true) ?? $customers->first();

        return view('pos.index', compact('activeRegister', 'categories', 'products', 'customers', 'defaultCustomer'));
    }

    /**
     * Live search products by name, barcode, or unique serial number (JSON for POS).
     */
    public function search(Request $request): JsonResponse
    {
        $term = trim($request->get('query', ''));

        // First check if query exactly matches an in-stock serial number
        $serialMatch = ProductSerial::where('serial_number', $term)
            ->where('status', 'in_stock')
            ->with(['product.unit'])
            ->first();

        if ($serialMatch && $serialMatch->product) {
            $product = $serialMatch->product;
            $product->matched_serial = $serialMatch->serial_number;
            $product->available_serials = [$serialMatch->serial_number];
            return response()->json([$product]);
        }

        // Otherwise search products by name or code
        $products = Product::where('status', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('code', 'like', "%{$term}%");
            })
            ->with(['unit', 'serials' => function ($q) {
                $q->where('status', 'in_stock');
            }])
            ->limit(20)
            ->get()
            ->map(function ($product) {
                $product->available_serials = $product->serials->pluck('serial_number')->toArray();
                return $product;
            });

        return response()->json($products);
    }

    /**
     * Process POS sale checkout with Serial Tracking, Credit Controls & Corporate Metadata.
     */
    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.serial_number' => 'nullable|string',
            'subtotal' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:fixed,percentage',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_percentage' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_type' => 'required|in:cash,card,mobile_banking,credit,split',
            'note' => 'nullable|string|max:500',
            'attention_to' => 'nullable|string|max:191',
            'customer_bin' => 'nullable|string|max:100',
            'payments' => 'nullable|array',
            'payments.*.method' => 'required|string',
            'payments.*.amount' => 'required|numeric|min:0',
        ]);

        // Active Cash Register
        $activeRegister = CashRegister::where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $order = DB::transaction(function () use ($validated, $activeRegister) {
            $totalAmount = (float) $validated['total_amount'];
            $paidAmount = (float) $validated['paid_amount'];
            $changeAmount = max(0, $paidAmount - $totalAmount);
            $dueAmount = max(0, $totalAmount - $paidAmount);

            // Fetch Customer with Lock
            $customer = Customer::lockForUpdate()->findOrFail($validated['customer_id']);

            // 1. Strict Credit Control Guardrail
            if ($dueAmount > 0 || $validated['payment_type'] === 'credit') {
                if ($customer->is_walk_in) {
                    throw ValidationException::withMessages([
                        'customer_id' => ['Walk-in customers cannot purchase on credit/due. Please select a registered account or collect full payment.'],
                    ]);
                }

                if (!$customer->can_buy_on_due) {
                    throw ValidationException::withMessages([
                        'customer_id' => ["Credit blocked: Customer '{$customer->name}' does not have 'Can buy on due' authorization in their profile."],
                    ]);
                }

                if ($customer->credit_limit > 0) {
                    $projectedDue = (float) ($customer->total_due + $dueAmount);
                    if ($projectedDue > (float) $customer->credit_limit) {
                        $availableCredit = max(0, (float) ($customer->credit_limit - $customer->total_due));
                        throw ValidationException::withMessages([
                            'paid_amount' => [
                                "Credit limit exceeded for '{$customer->name}'! Allowed limit: ৳" . number_format($customer->credit_limit, 2) . 
                                ", Current debt: ৳" . number_format($customer->total_due, 2) . 
                                ", Available credit: ৳" . number_format($availableCredit, 2) . 
                                ", New due requested: ৳" . number_format($dueAmount, 2) . "."
                            ],
                        ]);
                    }
                }
            }

            // 2. Validate Stock Availability, Serials & Calculate Cost (COGS)
            $totalCost = 0;
            $itemsToProcess = [];
            $usedSerials = [];

            foreach ($validated['items'] as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => ['Selected product not found.'],
                    ]);
                }

                if ($product->stock_quantity < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for '{$product->name}'. Available: {$product->stock_quantity}, Requested: {$item['quantity']}."],
                    ]);
                }

                $serialRecord = null;
                if ($product->is_serial_tracked) {
                    $serialNo = trim($item['serial_number'] ?? '');

                    if (empty($serialNo)) {
                        throw ValidationException::withMessages([
                            'items' => ["Serial number is required for serial-tracked product '{$product->name}'."],
                        ]);
                    }

                    if (in_array($serialNo, $usedSerials)) {
                        throw ValidationException::withMessages([
                            'items' => ["Duplicate serial number '{$serialNo}' cannot be sold twice in the same order."],
                        ]);
                    }

                    $serialRecord = ProductSerial::where('product_id', $product->id)
                        ->where('serial_number', $serialNo)
                        ->where('status', 'in_stock')
                        ->lockForUpdate()
                        ->first();

                    if (!$serialRecord) {
                        throw ValidationException::withMessages([
                            'items' => ["Serial '{$serialNo}' for '{$product->name}' is invalid, already sold, or not available in stock."],
                        ]);
                    }

                    $usedSerials[] = $serialNo;
                }

                $totalCost += ($product->cost_price * $item['quantity']);
                $itemsToProcess[] = [
                    'product' => $product,
                    'serial_record' => $serialRecord,
                    'serial_number' => $serialRecord?->serial_number,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'unit_cost' => $product->cost_price,
                    'discount' => $item['discount'] ?? 0,
                    'subtotal' => ($item['price'] * $item['quantity']) - ($item['discount'] ?? 0),
                ];
            }

            // 3. Payment Status
            if ($dueAmount == 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            } else {
                $paymentStatus = 'due';
            }

            $invoiceNo = 'INV-' . date('Ymd') . '-' . mt_rand(1000, 9999);

            // 4. Create Order with Corporate & Attention Fields
            $order = Order::create([
                'invoice_no' => $invoiceNo,
                'customer_id' => $customer->id,
                'attention_to' => $validated['attention_to'] ?? null,
                'customer_bin' => $validated['customer_bin'] ?? $customer->bin_vat_no,
                'user_id' => auth()->id(),
                'cash_register_id' => $activeRegister?->id,
                'order_date' => now(),
                'total_items' => count($itemsToProcess),
                'subtotal' => $validated['subtotal'],
                'discount_type' => $validated['discount_type'] ?? 'fixed',
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'tax_percentage' => $validated['tax_percentage'] ?? 0,
                'tax_amount' => $validated['tax_amount'] ?? 0,
                'total_amount' => $totalAmount,
                'total_cost' => $totalCost,
                'paid_amount' => min($paidAmount, $totalAmount),
                'due_amount' => $dueAmount,
                'change_amount' => $changeAmount,
                'payment_type' => $validated['payment_type'],
                'payment_status' => $paymentStatus,
                'order_status' => 'completed',
                'note' => $validated['note'] ?? null,
            ]);

            // 5. Create Order Items, Link Serials, Decrement Stock
            foreach ($itemsToProcess as $itemData) {
                $warrantyExpiresAt = null;
                if ($itemData['product']->warranty_months > 0) {
                    $warrantyExpiresAt = now()->addMonths($itemData['product']->warranty_months);
                }

                $orderItem = $order->items()->create([
                    'product_id' => $itemData['product']->id,
                    'product_name' => $itemData['product']->name,
                    'product_serial_id' => $itemData['serial_record']?->id,
                    'serial_number' => $itemData['serial_number'],
                    'warranty_expires_at' => $warrantyExpiresAt,
                    'unit_cost' => $itemData['unit_cost'],
                    'unit_price' => $itemData['unit_price'],
                    'quantity' => $itemData['quantity'],
                    'discount' => $itemData['discount'],
                    'subtotal' => $itemData['subtotal'],
                ]);

                // If serial tracked, update ProductSerial to sold
                if ($itemData['serial_record']) {
                    $itemData['serial_record']->update([
                        'status' => 'sold',
                        'order_id' => $order->id,
                        'order_item_id' => $orderItem->id,
                        'sold_at' => now(),
                        'warranty_expires_at' => $warrantyExpiresAt,
                    ]);
                }

                $itemData['product']->decrement('stock_quantity', $itemData['quantity']);
            }

            // 6. Update Customer Due Balance if credit/partial
            if ($dueAmount > 0 && !$customer->is_walk_in) {
                $customer->increment('total_due', $dueAmount);
            }

            // 7. Record Payments
            if (!empty($validated['payments'])) {
                foreach ($validated['payments'] as $p) {
                    if ($p['amount'] > 0) {
                        $order->payments()->create([
                            'user_id' => auth()->id(),
                            'amount' => $p['amount'],
                            'payment_method' => $p['method'],
                            'payment_date' => now(),
                        ]);

                        if (strtolower($p['method']) === 'cash' && $activeRegister) {
                            $activeRegister->increment('cash_sales', $p['amount']);
                        }
                    }
                }
            } else {
                $actualPaid = min($paidAmount, $totalAmount);
                if ($actualPaid > 0) {
                    $order->payments()->create([
                        'user_id' => auth()->id(),
                        'amount' => $actualPaid,
                        'payment_method' => $validated['payment_type'],
                        'payment_date' => now(),
                    ]);

                    if ($validated['payment_type'] === 'cash' && $activeRegister) {
                        $activeRegister->increment('cash_sales', $actualPaid);
                    }
                }
            }

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Sale completed successfully!',
            'order_id' => $order->id,
            'invoice_no' => $order->invoice_no,
            'total_amount' => $order->total_amount,
            'paid_amount' => $order->paid_amount,
            'change_amount' => $order->change_amount,
            'due_amount' => $order->due_amount,
            'receipt_url' => route('orders.receipt', $order),
            'invoice_url' => route('orders.invoice', $order),
        ], 201);
    }
}
