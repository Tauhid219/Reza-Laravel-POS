<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Supplier;
use App\Models\WarrantyClaim;
use App\Support\DocumentNumber;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class WarrantyController extends Controller
{
    /**
     * Display a listing of warranty claims (Store Claims Desk).
     */
    public function index(Request $request): View
    {
        $query = WarrantyClaim::with(['product', 'productSerial', 'customer', 'supplier', 'receiver']);

        // Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('claim_no', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            if ($request->status === 'overdue') {
                $query->overdue(14);
            } else {
                $query->where('status', $request->status);
            }
        }

        // Supplier filter
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        $claims = $query->latest()->paginate(15)->withQueryString();

        // Metrics for summary cards
        $metrics = [
            'total' => WarrantyClaim::count(),
            'in_store' => WarrantyClaim::inStore()->count(),
            'with_suppliers' => WarrantyClaim::withSupplier()->count(),
            'ready_for_pickup' => WarrantyClaim::readyForPickup()->count(),
            'overdue' => WarrantyClaim::overdue(14)->count(),
        ];

        $suppliers = Supplier::where('status', true)->orderBy('name')->get();

        return view('warranty.index', compact('claims', 'metrics', 'suppliers'));
    }

    /**
     * "Look It Up" Tab - Search warranty status by Serial, Invoice #, or Customer Phone.
     */
    public function lookup(Request $request): View
    {
        $term = trim($request->get('query', ''));
        $results = collect();

        if (!empty($term)) {
            // 1. Search by exact Serial Number in ProductSerial
            $serials = ProductSerial::where('serial_number', 'like', "%{$term}%")
                ->with(['product', 'order.customer', 'purchase.supplier'])
                ->get();

            foreach ($serials as $sn) {
                $order = $sn->order;
                $customer = $order?->customer;
                $daysRemaining = $sn->daysRemainingWarranty();
                $isUnderWarranty = $sn->isUnderWarranty();

                $results->push([
                    'type' => 'serial',
                    'product' => $sn->product,
                    'serial_record' => $sn,
                    'serial_number' => $sn->serial_number,
                    'order' => $order,
                    'customer' => $customer,
                    'customer_name' => $customer?->name ?? 'Walk-in Customer',
                    'customer_phone' => $customer?->phone ?? 'N/A',
                    'sale_date' => $sn->sold_at ?? $order?->created_at,
                    'warranty_months' => $sn->warranty_months,
                    'warranty_expires_at' => $sn->warranty_expires_at,
                    'is_under_warranty' => $isUnderWarranty,
                    'days_remaining' => $daysRemaining,
                    'status' => $sn->status,
                    'previous_claims' => WarrantyClaim::where('serial_number', $sn->serial_number)->latest()->get(),
                ]);
            }

            // 2. Search by Order Invoice Number or Customer Phone if no exact serial match found
            if ($results->isEmpty()) {
                $orders = Order::where('invoice_no', $term)
                    ->orWhereHas('customer', function ($q) use ($term) {
                        $q->where(fn ($c) => $c->where('phone', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"));
                    })
                    ->with(['items.product', 'customer'])
                    ->limit(10)
                    ->get();

                foreach ($orders as $ord) {
                    foreach ($ord->items as $item) {
                        $warrantyExpiresAt = $item->warranty_expires_at;
                        $isUnderWarranty = $warrantyExpiresAt ? now()->lessThanOrEqualTo($warrantyExpiresAt) : false;
                        $daysRemaining = $warrantyExpiresAt ? (int) now()->diffInDays($warrantyExpiresAt, false) : 0;

                        $results->push([
                            'type' => 'order_item',
                            'product' => $item->product,
                            'serial_record' => $item->productSerial,
                            'serial_number' => $item->serial_number ?? 'N/A',
                            'order' => $ord,
                            'customer' => $ord->customer,
                            'customer_name' => $ord->customer?->name ?? 'Walk-in Customer',
                            'customer_phone' => $ord->customer?->phone ?? 'N/A',
                            'sale_date' => $ord->created_at,
                            'warranty_months' => $item->product?->warranty_months ?? 0,
                            'warranty_expires_at' => $warrantyExpiresAt,
                            'is_under_warranty' => $isUnderWarranty,
                            'days_remaining' => $daysRemaining,
                            'status' => 'sold',
                            'previous_claims' => $item->serial_number ? WarrantyClaim::where('serial_number', $item->serial_number)->latest()->get() : collect(),
                        ]);
                    }
                }
            }
        }

        return view('warranty.lookup', compact('term', 'results'));
    }

    /**
     * Show form for creating a new warranty intake claim.
     */
    public function create(Request $request): View
    {
        $products = Product::where('status', true)->orderBy('name')->get();
        $suppliers = Supplier::where('status', true)->orderBy('name')->get();

        // Optional pre-fill data from lookup or query string
        $prefill = [
            'serial_number' => $request->get('serial_number', ''),
            'product_id' => $request->get('product_id', ''),
            'order_id' => $request->get('order_id', ''),
            'customer_name' => $request->get('customer_name', ''),
            'customer_phone' => $request->get('customer_phone', ''),
            'customer_id' => $request->get('customer_id', ''),
        ];

        return view('warranty.create', compact('products', 'suppliers', 'prefill'));
    }

    /**
     * Store newly created warranty intake claim.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'serial_number' => 'required|string|max:191',
            'customer_name' => 'required|string|max:191',
            'customer_phone' => 'required|string|max:50',
            'problem_description' => 'required|string',
            'physical_condition' => 'nullable|string|max:255',
            'accessories_included' => 'nullable|string|max:255',
            'order_id' => 'nullable|exists:orders,id',
            'customer_id' => 'nullable|exists:customers,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'notes' => 'nullable|string',
        ]);

        $claim = DB::transaction(function () use ($validated) {
            // Generate Unique RMA Claim Number
            $claimNo = DocumentNumber::next('RMA');

            // Find matching product serial if exists
            $productSerial = ProductSerial::where('serial_number', trim($validated['serial_number']))
                ->where('product_id', $validated['product_id'])
                ->first();

            if ($productSerial && $productSerial->status === 'rma') {
                throw \Illuminate\Validation\ValidationException::withMessages(['serial_number' => ['This serial already has an open warranty claim.']]);
            }

            // Transition serial status to RMA if found
            if ($productSerial) {
                $productSerial->update(['status' => 'rma']);
            }

            // Create Warranty Claim
            return WarrantyClaim::create([
                'claim_no' => $claimNo,
                'order_id' => $validated['order_id'] ?? null,
                'product_id' => $validated['product_id'],
                'product_serial_id' => $productSerial?->id,
                'serial_number' => trim($validated['serial_number']),
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => trim($validated['customer_name']),
                'customer_phone' => trim($validated['customer_phone']),
                'problem_description' => trim($validated['problem_description']),
                'physical_condition' => $validated['physical_condition'] ?? null,
                'accessories_included' => $validated['accessories_included'] ?? null,
                'status' => 'received_in_store',
                'supplier_id' => $validated['supplier_id'] ?? null,
                'received_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        return redirect()->route('warranty.show', $claim)
            ->with('success', "Warranty Claim {$claim->claim_no} registered successfully in store!");
    }

    /**
     * Display a specific warranty claim and its lifecycle actions.
     */
    public function show(WarrantyClaim $claim): View
    {
        $claim->load(['product', 'productSerial', 'customer', 'supplier', 'receiver', 'deliverer', 'order']);
        $suppliers = Supplier::where('status', true)->orderBy('name')->get();

        return view('warranty.show', compact('claim', 'suppliers'));
    }

    /**
     * Print 80mm POS Thermal Claim Slip with Barcode.
     */
    public function slip(WarrantyClaim $claim): View
    {
        $claim->load(['product', 'customer', 'receiver']);

        $generator = new BarcodeGeneratorSVG();
        $barcodeSvg = $generator->getBarcode($claim->claim_no, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 45);

        return view('warranty.slip', compact('claim', 'barcodeSvg'));
    }

    /**
     * Dispatch Claim to Supplier / Vendor Service Center.
     */
    public function sendToSupplier(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        abort_unless(in_array($claim->status, ['received_in_store'], true), 409, 'Only a claim waiting in the store can be sent to a supplier.');

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'supplier_challan_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $claim->update([
            'status' => 'sent_to_supplier',
            'supplier_id' => $validated['supplier_id'],
            'supplier_challan_no' => $validated['supplier_challan_no'] ?? null,
            'sent_to_supplier_at' => now(),
            'notes' => ! empty($validated['notes']) ? ($claim->notes . "\n[Sent to Supplier]: " . $validated['notes']) : $claim->notes,
        ]);

        return redirect()->route('warranty.show', $claim)
            ->with('success', "Item dispatched to supplier with Challan/Ref: {$claim->supplier_challan_no}!");
    }

    /**
     * Receive Repaired or Replaced Unit back from Supplier.
     */
    public function receiveFromSupplier(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        abort_unless(in_array($claim->status, ['sent_to_supplier'], true), 409, 'This claim is not with a supplier.');

        $validated = $request->validate([
            'resolution_type' => 'required|in:repaired,replaced,refunded,rejected',
            'new_serial_number' => 'nullable|string|max:191|required_if:resolution_type,replaced|unique:product_serials,serial_number',
            'resolution_notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $claim) {
            $newSerial = null;

            if ($validated['resolution_type'] === 'replaced' && !empty($validated['new_serial_number'])) {
                $newSerial = trim($validated['new_serial_number']);

                // Create new ProductSerial record for replacement unit
                ProductSerial::create([
                    'product_id' => $claim->product_id,
                    'serial_number' => $newSerial,
                    'status' => 'rma', // will become sold upon customer handover
                    'warranty_months' => $claim->product->warranty_months,
                    'warranty_expires_at' => $claim->productSerial?->warranty_expires_at ?? now()->addMonths($claim->product->warranty_months),
                ]);
            }

            $claim->update([
                'status' => 'ready_for_delivery',
                'received_from_supplier_at' => now(),
                'resolution_type' => $validated['resolution_type'],
                'new_serial_number' => $newSerial,
                'resolution_notes' => $validated['resolution_notes'] ?? null,
            ]);
        });

        return redirect()->route('warranty.show', $claim)
            ->with('success', "Service unit received from supplier. Status updated to Ready for Pickup!");
    }

    /**
     * Deliver working / replaced item to Customer (Close Ticket).
     */
    public function deliverToCustomer(Request $request, WarrantyClaim $claim): RedirectResponse
    {
        abort_unless(in_array($claim->status, ['received_in_store', 'received_from_supplier', 'ready_for_delivery'], true), 409, 'This claim cannot be delivered in its current state.');

        $validated = $request->validate([
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $claim) {
            // Update original serial or new replacement serial to sold
            if ($claim->resolution_type === 'replaced' && $claim->new_serial_number) {
                $newSn = ProductSerial::where('serial_number', $claim->new_serial_number)
                    ->where('product_id', $claim->product_id)
                    ->first();
                if ($newSn) {
                    $newSn->update([
                        'status' => 'sold',
                        'order_id' => $claim->order_id,
                        'sold_at' => now(),
                    ]);
                }
            } elseif ($claim->productSerial) {
                $claim->productSerial->update(['status' => 'sold']);
            }

            $claim->update([
                'status' => 'delivered_to_customer',
                'delivered_at' => now(),
                'delivered_by' => auth()->id(),
                'notes' => ! empty($validated['notes']) ? ($claim->notes . "\n[Delivered to Customer]: " . $validated['notes']) : $claim->notes,
            ]);
        });

        return redirect()->route('warranty.show', $claim)
            ->with('success', "Warranty Claim {$claim->claim_no} delivered to customer and successfully closed!");
    }

    /**
     * Tab 3: With Suppliers - Dispatched Items Overview.
     */
    public function suppliers(Request $request): View
    {
        $query = WarrantyClaim::withSupplier()->with(['product', 'supplier', 'customer']);

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('claim_no', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhere('supplier_challan_no', 'like', "%{$search}%");
            });
        }

        $claims = $query->latest('sent_to_supplier_at')->paginate(15)->withQueryString();
        $suppliers = Supplier::where('status', true)->orderBy('name')->get();

        return view('warranty.suppliers', compact('claims', 'suppliers'));
    }
}
