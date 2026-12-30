<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CashLedger;
use App\Services\PeriodService;
use App\Services\ReturnService;
use App\Services\StockService;
use App\Support\DocumentNumber;
use App\Support\PaymentMethod;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            $query->where(function ($query) use ($search) {
                $query->where('purchase_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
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
    public function store(Request $request, StockService $stock, CashLedger $cash, PeriodService $periods): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date|before_or_equal:today',
            'payment_method' => ['nullable', Rule::in(PaymentMethod::keys())],
            'from_drawer' => 'nullable|boolean',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.cost_price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.serials' => 'nullable|string',
        ]);

        $purchase = DB::transaction(function () use ($validated, $request, $stock, $cash, $periods) {
            $periods->assertOpen($validated['purchase_date'], 'purchase_date');
            $method = $validated['payment_method'] ?? 'cash';
            $allSerials = [];

            // Generate Unique Purchase Number
            $purchaseNo = DocumentNumber::next('PUR');

            // Calculate Subtotals & Pre-validate Serials
            $totalAmount = 0;
            $processedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::lockForUpdate()->findOrFail($itemData['product_id']);
                $quantity = (float) $itemData['quantity'];
                $subtotal = round($itemData['cost_price'] * $quantity, 2);
                $totalAmount += $subtotal;

                $serialsList = [];
                if ($product->is_serial_tracked) {
                    $rawSerials = $itemData['serials'] ?? '';
                    $tokens = preg_split('/[\r\n,;\s]+/', trim($rawSerials), -1, PREG_SPLIT_NO_EMPTY);
                    $uniqueTokens = array_unique($tokens);

                    if (array_intersect($uniqueTokens, $allSerials)) {
                        throw ValidationException::withMessages(['items' => ['The same serial number was entered on two lines: '.implode(', ', array_intersect($uniqueTokens, $allSerials))]]);
                    }
                    $allSerials = array_merge($allSerials, $uniqueTokens);

                    if ((float) count($uniqueTokens) !== $quantity) {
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
                $stock->move($item['product'], $item['quantity'], 'purchase', $purchase, (float) $item['cost_price']);
                $item['product']->update(['cost_price' => $item['cost_price']]);
            }

            $register = $request->boolean('from_drawer') && $method === 'cash' && $paidAmount > 0 ? $cash->requireRegister('from_drawer') : null;
            $cash->record('purchase_payment', -$paidAmount, $method, $purchase, $register, [
                'supplier_id' => $purchase->supplier_id,
                'occurred_at' => Carbon::parse($validated['purchase_date'])->setTimeFrom(now()),
            ]);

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
        $purchase->load(['supplier', 'user', 'items.product.unit', 'items.serials', 'returns.items.product']);

        return view('purchases.show', compact('purchase'));
    }

    /**
     * Form for sending goods back to the supplier.
     */
    public function createReturn(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'items.product.unit', 'items.serials' => fn ($q) => $q->where('status', 'in_stock')]);

        return view('purchases.return', compact('purchase'));
    }

    public function storeReturn(Request $request, Purchase $purchase, ReturnService $returns): RedirectResponse
    {
        $data = $request->validate([
            'items' => 'required|array',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.serials' => 'nullable|array',
            'items.*.serials.*' => 'string|max:191|distinct',
            'refund_method' => ['required', Rule::in(PaymentMethod::keys())],
            'into_drawer' => 'nullable|boolean',
            'reason' => 'required|string|max:255',
        ]);
        $return = $returns->returnPurchase($purchase, $data['items'], $data['refund_method'], $request->boolean('into_drawer'), $data['reason']);

        return redirect()->route('purchases.show', $purchase)->with('success', "Return {$return->return_no} of ৳".number_format($return->total_amount, 2).' saved.');
    }
}
