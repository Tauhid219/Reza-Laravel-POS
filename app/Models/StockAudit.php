<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'audit_no',
        'category_id',
        'user_id',
        'status',
        'total_items_audited',
        'surplus_count',
        'shortage_count',
        'matched_count',
        'total_variance_cost',
        'reconciled_at',
        'reconciled_by',
        'notes',
    ];

    protected $casts = [
        'reconciled_at' => 'datetime',
        'total_variance_cost' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StockAuditItem::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    /**
     * Recalculate summary metrics from audit items.
     */
    public function recalculateSummary(): void
    {
        $items = $this->items;

        $totalItems = $items->count();
        $surplusCount = 0;
        $shortageCount = 0;
        $matchedCount = 0;
        $totalVarianceCost = 0;

        foreach ($items as $item) {
            $variance = (float) $item->variance_quantity;
            if ($variance > 0) {
                $surplusCount++;
            } elseif ($variance < 0) {
                $shortageCount++;
            } else {
                $matchedCount++;
            }
            $totalVarianceCost += (float) $item->variance_cost;
        }

        $this->update([
            'total_items_audited' => $totalItems,
            'surplus_count' => $surplusCount,
            'shortage_count' => $shortageCount,
            'matched_count' => $matchedCount,
            'total_variance_cost' => $totalVarianceCost,
        ]);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'bg-warning text-dark',
            'reconciled' => 'bg-success text-white',
            'cancelled' => 'bg-danger text-white',
            default => 'bg-secondary text-white',
        };
    }
}

