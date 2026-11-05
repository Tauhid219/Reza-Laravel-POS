<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSerial extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'warranty_months' => 'integer',
            'warranty_expires_at' => 'datetime',
            'sold_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function warrantyClaims(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('status', 'in_stock');
    }

    public function scopeSold(Builder $query): Builder
    {
        return $query->where('status', 'sold');
    }

    /**
     * Check if item is currently within its warranty period.
     */
    public function isUnderWarranty(): bool
    {
        if (!$this->warranty_expires_at) {
            return false;
        }

        return now()->lessThanOrEqualTo($this->warranty_expires_at);
    }

    /**
     * Days remaining in warranty (positive if valid, negative if expired).
     */
    public function daysRemainingWarranty(): int
    {
        if (!$this->warranty_expires_at) {
            return 0;
        }

        return (int) now()->diffInDays($this->warranty_expires_at, false);
    }
}

