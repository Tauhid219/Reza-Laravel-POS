<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockAuditController extends Controller
{
    /**
     * Display a listing of stock audits.
     */
    public function index(Request $request): View
    {
        $query = StockAudit::with(['category', 'user', 'reconciler']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('audit_no', 'like', "%{$search}%");
        }

        $audits = $query->latest()->paginate(15)->withQueryString();

        $metrics = [
            'total' => StockAudit::count(),
            'draft' => StockAudit::where('status', 'draft')->count(),
            'reconciled' => StockAudit::where('status', 'reconciled')->count(),
            'net_variance' => (float) StockAudit::where('status', 'reconciled')->sum('total_variance_cost'),
        ];

        $categories = Category::where('status', true)->orderBy('name')->get();

        return view('inventory.audit.index', compact('audits', 'metrics', 'categories'));
    }

    /**
     * Show form to initiate a new stock count audit.
     */
    public function create(): View
    {
        $categories = Category::where('status', true)->withCount('products')->orderBy('name')->get();
        $totalProductsCount = Product::where('status', true)->count();

        return view('inventory.audit.create', compact('categories', 'totalProductsCount'));
    }

    /**
     * Initialize a new stock audit session.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $audit = DB::transaction(function () use ($validated) {
            $auditNo = 'AUD-' . date('Ymd') . '-' . mt_rand(1000, 9999);

            $audit = StockAudit::create([
                'audit_no' => $auditNo,
                'category_id' => $validated['category_id'] ?? null,
                'user_id' => auth()->id(),
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Query products in scope
            $productsQuery = Product::where('status', true);
            if (!empty($validated['category_id'])) {
                $productsQuery->where('category_id', $validated['category_id']);
            }
            $products = $productsQuery->orderBy('name')->get();

            foreach ($products as $prod) {
                $audit->items()->create([
                    'product_id' => $prod->id,
                    'system_quantity' => $prod->stock_quantity,
                    'physical_quantity' => $prod->stock_quantity, // initialized to current system qty
                    'variance_quantity' => 0.00,
                    'unit_cost' => $prod->cost_price,
                    'variance_cost' => 0.00,
                    'reason' => null,
                ]);
            }

            $audit->recalculateSummary();

            return $audit;
        });

        return redirect()->route('stock_audit.count', $audit)
            ->with('success', "Stock audit session {$audit->audit_no} initialized with {$audit->total_items_audited} products!");
    }

    /**
     * Live counting sheet interface.
     */
    public function edit(StockAudit $audit): View|RedirectResponse
    {
        if ($audit->status !== 'draft') {
            return redirect()->route('stock_audit.show', $audit)
                ->with('info', "Audit {$audit->audit_no} has already been reconciled.");
        }

        $audit->load(['items.product.unit', 'category']);

        return view('inventory.audit.count', compact('audit'));
    }

    /**
     * Update physical counts and reasons (Save Draft).
     */
    public function update(Request $request, StockAudit $audit): RedirectResponse
    {
        if ($audit->status !== 'draft') {
            return redirect()->route('stock_audit.show', $audit);
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:stock_audit_items,id',
            'items.*.physical_quantity' => 'required|numeric|min:0',
            'items.*.reason' => 'nullable|in:counting_error,damaged,theft_shrinkage,supplier_variance,expired,other',
            'items.*.notes' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated, $audit) {
            foreach ($validated['items'] as $itemData) {
                $item = StockAuditItem::where('stock_audit_id', $audit->id)
                    ->where('id', $itemData['id'])
                    ->first();

                if ($item) {
                    $physical = (float) $itemData['physical_quantity'];
                    $variance = $physical - (float) $item->system_quantity;
                    $varianceCost = $variance * (float) $item->unit_cost;

                    $item->update([
                        'physical_quantity' => $physical,
                        'variance_quantity' => $variance,
                        'variance_cost' => $varianceCost,
                        'reason' => $variance != 0 ? ($itemData['reason'] ?? 'counting_error') : null,
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }
            }

            if (isset($validated['notes'])) {
                $audit->notes = $validated['notes'];
                $audit->save();
            }

            $audit->recalculateSummary();
        });

        return redirect()->route('stock_audit.count', $audit)
            ->with('success', 'Physical counts saved to draft audit sheet!');
    }

    /**
     * Apply reconciliation: Adjust product inventory to match physical count.
     */
    public function reconcile(Request $request, StockAudit $audit): RedirectResponse
    {
        if ($audit->status !== 'draft') {
            return redirect()->route('stock_audit.show', $audit);
        }

        DB::transaction(function () use ($request, $audit) {
            // If items payload is provided, update physical counts first
            if ($request->has('items') && is_array($request->items)) {
                foreach ($request->items as $itemData) {
                    $item = StockAuditItem::where('stock_audit_id', $audit->id)
                        ->where('id', $itemData['id'])
                        ->first();

                    if ($item) {
                        $physical = (float) ($itemData['physical_quantity'] ?? $item->physical_quantity);
                        $variance = $physical - (float) $item->system_quantity;
                        $varianceCost = $variance * (float) $item->unit_cost;

                        $item->update([
                            'physical_quantity' => $physical,
                            'variance_quantity' => $variance,
                            'variance_cost' => $varianceCost,
                            'reason' => $variance != 0 ? ($itemData['reason'] ?? 'counting_error') : null,
                            'notes' => $itemData['notes'] ?? null,
                        ]);
                    }
                }
            }

            // Refresh audit items and adjust product inventory
            $items = $audit->items()->with('product')->get();

            foreach ($items as $item) {
                if ($item->variance_quantity != 0) {
                    // Update actual product stock to match physical counted quantity
                    $item->product->update([
                        'stock_quantity' => $item->physical_quantity,
                    ]);
                }
            }

            $audit->update([
                'status' => 'reconciled',
                'reconciled_at' => now(),
                'reconciled_by' => auth()->id(),
            ]);

            $audit->recalculateSummary();
        });

        return redirect()->route('stock_audit.show', $audit)
            ->with('success', "Stock audit {$audit->audit_no} reconciled successfully! Inventory quantities updated.");
    }

    /**
     * Display the reconciliation report / audit adjustment voucher.
     */
    public function show(StockAudit $audit): View
    {
        $audit->load(['items.product.unit', 'category', 'user', 'reconciler']);

        return view('inventory.audit.show', compact('audit'));
    }
}
