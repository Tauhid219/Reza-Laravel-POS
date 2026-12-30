<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Models\Concerns\RecordsActivity;

class Customer extends Model
{
    use RecordsActivity;

    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'total_due' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'can_buy_on_due' => 'boolean',
            'is_walk_in' => 'boolean',
            'status' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check if customer can take additional credit.
     */
    public function canTakeCredit(float $additionalAmount = 0): bool
    {
        if ($this->is_walk_in || !$this->can_buy_on_due) {
            return false;
        }

        if ($this->credit_limit > 0) {
            return ($this->total_due + $additionalAmount) <= $this->credit_limit;
        }

        return true;
    }

    /**
     * Calculate available credit before hitting limit.
     */
    public function remainingCredit(): float
    {
        if ($this->credit_limit <= 0) {
            return 9999999.00; // Unlimited
        }

        return max(0.00, (float) ($this->credit_limit - $this->total_due));
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }
}
