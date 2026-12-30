<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\CashTransaction;
use App\Support\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Records every receipt (+) and payment (-) of money. A drawer's expected cash
 * is always its opening float plus the cash rows recorded against it.
 */
class CashLedger
{
    public function openRegister(): ?CashRegister
    {
        return CashRegister::where('user_id', auth()->id())->open()->latest('opened_at')->first();
    }

    /** The current user's open drawer, or a validation error when there is none. */
    public function requireRegister(string $field = 'cash_register'): CashRegister
    {
        return $this->openRegister() ?? throw ValidationException::withMessages([
            $field => ['Open your cash register shift first: this transaction moves cash in or out of the drawer.'],
        ]);
    }

    /** @param array{customer_id?: int|null, supplier_id?: int|null, note?: string|null, occurred_at?: mixed} $extra */
    public function record(string $type, float $amount, string $method, Model $reference, ?CashRegister $register = null, array $extra = []): ?CashTransaction
    {
        if (round($amount, 2) == 0.0) {
            return null;
        }

        $method = PaymentMethod::normalize($method);

        return CashTransaction::create([
            // Card / mobile money never enters the drawer, but belongs to the shift
            'cash_register_id' => $register?->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'payment_method' => $method,
            'amount' => round($amount, 2),
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'occurred_at' => now(),
            ...$extra,
        ]);
    }

    /** @return array{cash_sales: float, other_in: float, cash_out: float, expected: float} */
    public function drawerSummary(CashRegister $register): array
    {
        $cash = CashTransaction::where('cash_register_id', $register->id)->where('payment_method', 'cash');

        $sales = (float) (clone $cash)->where('type', 'sale')->sum('amount');
        $otherIn = (float) (clone $cash)->where('type', '<>', 'sale')->where('amount', '>', 0)->sum('amount');
        $out = (float) (clone $cash)->where('amount', '<', 0)->sum('amount');

        return [
            'cash_sales' => $sales,
            'other_in' => $otherIn,
            'cash_out' => abs($out),
            'expected' => round((float) $register->cash_in_hand + $sales + $otherIn + $out, 2),
        ];
    }
}
