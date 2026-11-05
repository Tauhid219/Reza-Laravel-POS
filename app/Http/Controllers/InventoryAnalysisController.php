<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryAnalysisController extends Controller
{
    /**
     * "Money Sitting on a Shelf" - Dead Capital Analyzer.
     */
    public function deadCapital(Request $request): View
    {
        $days = (int) $request->get('days', 60);
        $categoryId = $request->get('category_id');
        $cutoffDate = Carbon::now()->subDays($days);

        // Subquery: Get product IDs sold within the window
        $recentlySoldProductIds = OrderItem::where('created_at', '>=', $cutoffDate)
            ->distinct()
            ->pluck('product_id')
            ->toArray();

        // Query active products with positive stock that have NOT been sold in the window
        $query = Product::where('status', true)
            ->where('stock_quantity', '>', 0)
            ->whereNotIn('id', $recentlySoldProductIds)
            ->with(['category', 'unit']);

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        $allDeadProducts = $query->get()->map(function ($product) use ($cutoffDate) {
            // Find last order item for this product
            $lastSoldItem = OrderItem::where('product_id', $product->id)->latest()->first();
            $lastSoldAt = $lastSoldItem ? $lastSoldItem->created_at : null;

            $referenceDate = $lastSoldAt ?? $product->created_at;
            $daysStagnant = (int) $referenceDate->diffInDays(now());

            $lockedCapital = (float) ($product->stock_quantity * $product->cost_price);
            $potentialRevenue = (float) ($product->stock_quantity * $product->selling_price);

            $product->last_sold_at = $lastSoldAt;
            $product->days_stagnant = $daysStagnant;
            $product->locked_capital = $lockedCapital;
            $product->potential_revenue = $potentialRevenue;

            return $product;
        })->sortByDesc('locked_capital');

        // Paginate manual collection
        $currentPage = (int) $request->get('page', 1);
        $perPage = 15;
        $paginatedItems = new \Illuminate\Pagination\LengthAwarePaginator(
            $allDeadProducts->forPage($currentPage, $perPage)->values(),
            $allDeadProducts->count(),
            $perPage,
            $currentPage,
            ['path' => route('inventory.dead_capital'), 'query' => $request->query()]
        );

        $metrics = [
            'total_dead_capital' => (float) $allDeadProducts->sum('locked_capital'),
            'potential_retail' => (float) $allDeadProducts->sum('potential_revenue'),
            'stagnant_sku_count' => $allDeadProducts->count(),
            'total_stagnant_units' => (float) $allDeadProducts->sum('stock_quantity'),
        ];

        $categories = Category::where('status', true)->orderBy('name')->get();

        return view('inventory.dead_capital', compact('paginatedItems', 'metrics', 'days', 'categories'));
    }

    /**
     * Bulk Price Modifier tool interface.
     */
    public function bulkPriceIndex(Request $request): View
    {
        $categories = Category::where('status', true)->withCount('products')->orderBy('name')->get();

        return view('inventory.bulk_price', compact('categories'));
    }

    /**
     * Real-time preview of bulk price modifications (JSON API).
     */
    public function bulkPricePreview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'action_type' => 'required|in:percentage_increase,percentage_decrease,fixed_increase,fixed_decrease,target_margin',
            'value' => 'required|numeric|min:0.01',
            'rounding' => 'required|in:none,integer,round_ten',
        ]);

        $query = Product::where('status', true);
        if (!empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        $products = $query->with('category')->orderBy('name')->get();
        $preview = [];

        foreach ($products as $prod) {
            $currentPrice = (float) $prod->selling_price;
            $costPrice = (float) $prod->cost_price;
            $val = (float) $validated['value'];
            $newPrice = $currentPrice;

            switch ($validated['action_type']) {
                case 'percentage_increase':
                    $newPrice = $currentPrice + ($currentPrice * ($val / 100));
                    break;
                case 'percentage_decrease':
                    $newPrice = max(0, $currentPrice - ($currentPrice * ($val / 100)));
                    break;
                case 'fixed_increase':
                    $newPrice = $currentPrice + $val;
                    break;
                case 'fixed_decrease':
                    $newPrice = max(0, $currentPrice - $val);
                    break;
                case 'target_margin':
                    // Selling price = Cost price * (1 + margin%)
                    $newPrice = $costPrice * (1 + ($val / 100));
                    break;
            }

            // Apply Rounding Rule
            if ($validated['rounding'] === 'integer') {
                $newPrice = round($newPrice);
            } elseif ($validated['rounding'] === 'round_ten') {
                $newPrice = round($newPrice / 10) * 10;
            } else {
                $newPrice = round($newPrice, 2);
            }

            $currentMargin = $currentPrice > 0 ? (($currentPrice - $costPrice) / $currentPrice) * 100 : 0;
            $newMargin = $newPrice > 0 ? (($newPrice - $costPrice) / $newPrice) * 100 : 0;

            $preview[] = [
                'id' => $prod->id,
                'name' => $prod->name,
                'code' => $prod->code,
                'category' => $prod->category?->name ?? 'General',
                'cost_price' => $costPrice,
                'current_price' => $currentPrice,
                'new_price' => $newPrice,
                'difference' => $newPrice - $currentPrice,
                'current_margin' => round($currentMargin, 1),
                'new_margin' => round($newMargin, 1),
            ];
        }

        return response()->json([
            'total_affected' => count($preview),
            'preview' => $preview,
        ]);
    }

    /**
     * Execute Batch Price Modification.
     */
    public function bulkPriceUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'action_type' => 'required|in:percentage_increase,percentage_decrease,fixed_increase,fixed_decrease,target_margin',
            'value' => 'required|numeric|min:0.01',
            'rounding' => 'required|in:none,integer,round_ten',
            'notes' => 'nullable|string|max:255',
        ]);

        $affectedCount = DB::transaction(function () use ($validated) {
            $query = Product::where('status', true);
            if (!empty($validated['category_id'])) {
                $query->where('category_id', $validated['category_id']);
            }

            $products = $query->lockForUpdate()->get();
            $count = 0;

            foreach ($products as $prod) {
                $currentPrice = (float) $prod->selling_price;
                $costPrice = (float) $prod->cost_price;
                $val = (float) $validated['value'];
                $newPrice = $currentPrice;

                switch ($validated['action_type']) {
                    case 'percentage_increase':
                        $newPrice = $currentPrice + ($currentPrice * ($val / 100));
                        break;
                    case 'percentage_decrease':
                        $newPrice = max(0, $currentPrice - ($currentPrice * ($val / 100)));
                        break;
                    case 'fixed_increase':
                        $newPrice = $currentPrice + $val;
                        break;
                    case 'fixed_decrease':
                        $newPrice = max(0, $currentPrice - $val);
                        break;
                    case 'target_margin':
                        $newPrice = $costPrice * (1 + ($val / 100));
                        break;
                }

                if ($validated['rounding'] === 'integer') {
                    $newPrice = round($newPrice);
                } elseif ($validated['rounding'] === 'round_ten') {
                    $newPrice = round($newPrice / 10) * 10;
                } else {
                    $newPrice = round($newPrice, 2);
                }

                $prod->update(['selling_price' => $newPrice]);
                $count++;
            }

            return $count;
        });

        return redirect()->route('inventory.bulk_price')
            ->with('success', "Bulk price update successfully applied to {$affectedCount} products!");
    }
}

