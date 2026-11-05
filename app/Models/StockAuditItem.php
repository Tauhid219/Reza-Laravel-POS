<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAuditItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_audit_id',
        'product_id',
        'system_quantity',
        'physical_quantity',
        'variance_quantity',
        'unit_cost',
        'variance_cost',
        'reason',
        'notes',
    ];

    protected $casts = [
        'system_quantity' => 'decimal:2',
        'physical_quantity' => 'decimal:2',
        'variance_quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'variance_cost' => 'decimal:2',
    ];

    public function stockAudit(): BelongsTo
    {
        return $this->belongsTo(StockAudit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getReasonLabelAttribute(): string
    {
        return match ($this->reason) {
            'counting_error' => 'Counting Error',
            'damaged' => 'Damaged / Broken',
            'theft_shrinkage' => 'Theft / Shrinkage',
            'supplier_variance' => 'Supplier Delivery Variance',
            'expired' => 'Expired / Obsolete',
            'other' => 'Other Reason',
            default => $this->reason ? ucfirst(str_replace('_', ' ', $this->reason)) : 'None Specified',
        };
    }
}

