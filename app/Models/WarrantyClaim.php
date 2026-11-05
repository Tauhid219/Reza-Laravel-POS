<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_no',
        'order_id',
        'product_id',
        'product_serial_id',
        'serial_number',
        'customer_id',
        'customer_name',
        'customer_phone',
        'problem_description',
        'physical_condition',
        'accessories_included',
        'status',
        'supplier_id',
        'supplier_challan_no',
        'sent_to_supplier_at',
        'received_from_supplier_at',
        'resolution_type',
        'new_serial_number',
        'resolution_notes',
        'delivered_at',
        'received_by',
        'delivered_by',
        'notes',
    ];

    protected $casts = [
        'sent_to_supplier_at' => 'datetime',
        'received_from_supplier_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productSerial(): BelongsTo
    {
        return $this->belongsTo(ProductSerial::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function deliverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    /**
     * Query Scopes
     */
    public function scopeInStore($query)
    {
        return $query->where('status', 'received_in_store');
    }

    public function scopeWithSupplier($query)
    {
        return $query->where('status', 'sent_to_supplier');
    }

    public function scopeReadyForPickup($query)
    {
        return $query->where('status', 'ready_for_delivery');
    }

    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered_to_customer');
    }

    public function scopeOverdue($query, int $days = 14)
    {
        return $query->whereNotIn('status', ['delivered_to_customer', 'rejected'])
            ->where('created_at', '<=', Carbon::now()->subDays($days));
    }

    /**
     * Helper accessors
     */
    public function getDaysOpenAttribute(): int
    {
        $endTime = $this->delivered_at ?? now();
        return (int) $this->created_at->diffInDays($endTime);
    }

    public function isOverdue(int $days = 14): bool
    {
        return !in_array($this->status, ['delivered_to_customer', 'rejected']) 
            && $this->created_at->diffInDays(now()) >= $days;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'received_in_store' => 'In Store (Pending Dispatch)',
            'sent_to_supplier' => 'With Supplier / Service Center',
            'received_from_supplier' => 'Received from Supplier',
            'ready_for_delivery' => 'Ready for Customer Pickup',
            'delivered_to_customer' => 'Delivered to Customer',
            'rejected' => 'Claim Rejected',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'received_in_store' => 'bg-warning text-dark',
            'sent_to_supplier' => 'bg-blue text-white',
            'received_from_supplier' => 'bg-azure text-white',
            'ready_for_delivery' => 'bg-teal text-white',
            'delivered_to_customer' => 'bg-success text-white',
            'rejected' => 'bg-danger text-white',
            default => 'bg-secondary text-white',
        };
    }
}

