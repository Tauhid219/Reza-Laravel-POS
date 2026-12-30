<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

                return $product->makeHidden(['cost_price', 'serials']);
            });

        $customers = Customer::where('status', true)
            ->orderBy('is_walk_in', 'desc')
            ->orderBy('name', 'asc')
            ->get();

        $defaultCustomer = $customers->firstWhere('is_walk_in', true) ?? $customers->first();

        $defaultTaxRate = (float) Setting::get('default_tax_rate', 0);

        return view('pos.index', compact('activeRegister', 'categories', 'products', 'customers', 'defaultCustomer', 'defaultTaxRate'));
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

            return response()->json([$product->makeHidden('cost_price')]);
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

                return $product->makeHidden(['cost_price', 'serials']);
            });

        return response()->json($products);
    }

    /**
     * Process a POS sale. All rules and amounts live in SaleService.
     */
    public function checkout(Request $request, SaleService $sales): JsonResponse
    {
        $data = $request->validate([
            'client_token' => 'nullable|uuid',
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.discount' => 'nullable|numeric|min:0',
            'items.*.serial_number' => 'nullable|string',
            'discount_type' => 'nullable|in:fixed,percentage',
            'discount_value' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_type' => 'required|in:cash,card,mobile_banking,credit,split',
            'note' => 'nullable|string|max:500',
            'attention_to' => 'nullable|string|max:191',
            'customer_bin' => 'nullable|string|max:100',
            'payments' => 'nullable|array',
            'payments.*.method' => 'required|string|max:30',
            'payments.*.amount' => 'required|numeric|min:0',
            'payments.*.reference' => 'nullable|string|max:100',
            'trade_in' => 'nullable|array',
            'trade_in.item_name' => 'required_with:trade_in|string|max:180',
            'trade_in.valuation' => 'required_with:trade_in|numeric|min:1',
            'trade_in.resale_price' => 'nullable|numeric|min:0',
            'trade_in.serial_number' => 'nullable|string|max:191',
            'trade_in.condition_note' => 'nullable|string|max:255',
        ]);

        $order = $sales->checkout($data, $request->user());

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
