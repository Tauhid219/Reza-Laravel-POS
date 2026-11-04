<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    /**
     * Display a listing of purchases.
     */
    public function index(Request $request): View
    {
        $query = Purchase::with(['supplier', 'user'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('purchase_no', 'like', "%{$search}%")
                ->orWhereHas('supplier', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $purchases = $query->paginate(15)->withQueryString();
        $suppliers = Supplier::where('status', true)->orderBy('name')->get();

        $totalPurchasesSum = Purchase::sum('total_amount');
        $totalPaidSum = Purchase::sum('paid_amount');
        $totalDueSum = Purchase::sum('due_amount');

        return view('purchases.index', compact('purchases', 'suppliers', 'totalPurchasesSum', 'totalPaidSum', 'totalDueSum'));
    }

    /**
     * Show the form for creating a new purchase (Goods In).
     */
    public function create(): View
    {
        $suppliers = Supplier::where('status', true)->orderBy('name')->get();
        $products = Product::where('status', true)->with('unit')->orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'products'));
    }

    /**
     * Store a newly created purchase in storage with Serial Number Inflow.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.cost_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.serials' => 'nullable|string',
        ]);

        $purchase = DB::transaction(function () use ($validated) {
            // Generate Unique Purchase Number
            $purchaseNo = 'PUR-' . date('Ymd') . '-' . mt_rand(1000, 9999);

            // Calculate Subtotals & Pre-validate Serials
            $totalAmount = 0;
            $processedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                $quantity = (float) $itemData['quantity'];
                $subtotal = $itemData['cost_price'] * $quantity;
                $totalAmount += $subtotal;

                $serialsList = [];
                if ($product->is_serial_tracked) {
                    $rawSerials = $itemData['serials'] ?? '';
                    $tokens = preg_split('/[\r\n,;\s]+/', trim($rawSerials), -1, PREG_SPLIT_NO_EMPTY);
                    $uniqueTokens = array_unique($tokens);

                    if (count($uniqueTokens) !== (int) $quantity) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Product '{$product->name}' is serial-tracked. Exactly " . (int) $quantity . 
                                " unique serial number(s) required, but " . count($uniqueTokens) . " entered."
                            ],
                        ]);
                    }

                    // Check for duplicate serials across database
                    $existing = ProductSerial::whereIn('serial_number', $uniqueTokens)->pluck('serial_number')->toArray();
                    if (!empty($existing)) {
                        throw ValidationException::withMessages([
                            'items' => [
                                "Serial number(s) already exist in database: " . implode(', ', $existing)
                            ],
                        ]);
                    }

                    $serialsList = $uniqueTokens;
                }

                $processedItems[] = [
                    'product' => $product,
                    'cost_price' => $itemData['cost_price'],
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                    'serials' => $serialsList,
                ];
            }

            $paidAmount = min((float) $validated['paid_amount'], $totalAmount);
            $dueAmount = max(0, $totalAmount - $paidAmount);

            if ($dueAmount == 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            } else {
                $paymentStatus = 'due';
            }

            // Create Purchase Header
            $purchase = Purchase::create([
                'purchase_no' => $purchaseNo,
                'supplier_id' => $validated['supplier_id'],
                'user_id' => auth()->id(),
                'purchase_date' => $validated['purchase_date'],
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'status' => 'received',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create Purchase Items and Inward Product Serials
            foreach ($processedItems as $item) {
                $purchaseItem = $purchase->items()->create([
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['subtotal'],
                    'serials_text' => !empty($item['serials']) ? implode(', ', $item['serials']) : null,
                ]);

                // Create individual ProductSerial records
                foreach ($item['serials'] as $sn) {
                    ProductSerial::create([
                        'product_id' => $item['product']->id,
                        'serial_number' => $sn,
                        'purchase_id' => $purchase->id,
                        'purchase_item_id' => $purchaseItem->id,
                        'status' => 'in_stock',
                        'warranty_months' => $item['product']->warranty_months,
                    ]);
                }

                // Increment Product Stock and update latest Cost Price
                $item['product']->increment('stock_quantity', $item['quantity']);
                $item['product']->cost_price = $item['cost_price'];
                $item['product']->save();
            }

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Purchase recorded successfully! Serial numbers added to active inventory stock.');
    }

    /**
     * Display the specified purchase invoice.
     */
    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'user', 'items.product.unit', 'items.serials']);

        return view('purchases.show', compact('purchase'));
    }
}
