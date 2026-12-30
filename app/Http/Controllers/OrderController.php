<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\ReturnService;
use App\Services\SaleService;
use App\Support\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class OrderController extends Controller
{
    /**
     * Display a listing of sales orders.
     */
    public function index(Request $request): View
    {
        $query = Order::with(['customer', 'user']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        $orders = $query->latest('order_date')->paginate(15)->withQueryString();
        $totalSalesSum = Order::completed()->sum(DB::raw('total_amount - returned_amount'));
        $totalDueSum = Order::completed()->sum('due_amount');

        return view('orders.index', compact('orders', 'totalSalesSum', 'totalDueSum'));
    }

    /**
     * Display the specified sales order details.
     */
    public function show(Order $order): View
    {
        $order->load(['customer', 'user', 'cashRegister', 'items.product', 'payments', 'returns.items.product', 'returns.user', 'tradeIn.product', 'voider']);

        return view('orders.show', compact('order'));
    }

    /**
     * 80mm / 58mm Thermal POS Receipt View.
     */
    public function receipt(Order $order): View
    {
        $order->load(['customer', 'user', 'items.product', 'payments', 'tradeIn']);

        $generator = new BarcodeGeneratorSVG();
        $barcodeSvg = $generator->getBarcode($order->invoice_no, BarcodeGeneratorSVG::TYPE_CODE_128, 1.8, 38);

        return view('orders.receipt', compact('order', 'barcodeSvg'));
    }

    /**
     * A4 Standard Printable Invoice View.
     */
    public function invoice(Order $order): View
    {
        $order->load(['customer', 'user', 'items.product', 'payments', 'tradeIn']);

        $generator = new BarcodeGeneratorSVG();
        $barcodeSvg = $generator->getBarcode($order->invoice_no, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 45);

        return view('orders.invoice', compact('order', 'barcodeSvg'));
    }

    /**
     * Display listing of due / credit sales orders.
     */
    public function dueOrders(Request $request): View
    {
        $query = Order::completed()->where('due_amount', '>', 0)->with(['customer', 'user']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->latest('order_date')->paginate(15)->withQueryString();
        $totalOutstandingDue = Order::completed()->sum('due_amount');

        return view('orders.due', compact('orders', 'totalOutstandingDue'));
    }

    /**
     * Form for taking items back from a customer.
     */
    public function createReturn(Order $order): View|RedirectResponse
    {
        if ($order->order_status !== 'completed') {
            return redirect()->route('orders.show', $order)->with('error', 'A cancelled sale cannot be returned.');
        }
        $order->load(['customer', 'items.product', 'items.productSerial']);

        return view('orders.return', compact('order'));
    }

    public function storeReturn(Request $request, Order $order, ReturnService $returns): RedirectResponse
    {
        $data = $request->validate([
            'items' => 'required|array',
            'items.*.quantity' => 'nullable|numeric|min:0',
            'items.*.restock' => 'nullable|boolean',
            'refund_method' => ['required', Rule::in(PaymentMethod::keys())],
            'reason' => 'required|string|max:255',
        ]);

        $return = $returns->returnSale($order, $data['items'], $data['refund_method'], $data['reason']);

        return redirect()->route('orders.show', $order)->with('success', "Return {$return->return_no} saved. Refund: ৳".number_format($return->refund_amount, 2)
            .($return->due_adjusted > 0 ? ', due reduced by ৳'.number_format($return->due_adjusted, 2) : '').'.');
    }

    /**
     * Cancel a sale entered by mistake.
     */
    public function void(Request $request, Order $order, SaleService $sales): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $sales->void($order, $data['reason']);

        return redirect()->route('orders.show', $order)->with('success', "Sale {$order->invoice_no} cancelled. Stock and money have been reversed.");
    }
}
