<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * The only place that may change products.stock_quantity. Every change leaves
 * a row in stock_movements, so the stock figure can always be explained.
 */
class StockService
{
    public function move(Product $product, float $quantity, string $type, ?Model $reference = null, ?float $unitCost = null, ?string $note = null): ?StockMovement
    {
        if (round($quantity, 2) == 0.0) {
            return null;
        }

        $current = (float) Product::whereKey($product->id)->lockForUpdate()->value('stock_quantity');
        $balance = round($current + $quantity, 2);

        if ($balance < 0) {
            throw ValidationException::withMessages([
                'items' => ["Insufficient stock for '{$product->name}'. Available: {$current}, Requested: ".abs($quantity).'.'],
            ]);
        }

        Product::whereKey($product->id)->update(['stock_quantity' => $balance]);
        $product->setAttribute('stock_quantity', $balance)->syncOriginalAttribute('stock_quantity');

        return StockMovement::create([
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'quantity' => $quantity,
            'balance_after' => $balance,
            'unit_cost' => $unitCost ?? $product->cost_price,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
        ]);
    }
}
