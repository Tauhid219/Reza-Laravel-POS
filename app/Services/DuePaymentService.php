<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Support\DocumentNumber;
use App\Support\PaymentMethod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Settles outstanding invoices, oldest first. */
class DuePaymentService
{
    public function __construct(private CashLedger $cash, private PeriodService $periods) {}

    public function collectFromCustomer(Customer $customer, float $amount, string $method, ?string $note = null): CustomerPayment
    {
        return DB::transaction(function () use ($customer, $amount, $method, $note) {
            $this->periods->assertOpen(now(), 'amount');
            $customer = Customer::lockForUpdate()->findOrFail($customer->id);
            $method = PaymentMethod::normalize($method);
            $this->assertNotMoreThan($amount, (float) $customer->total_due);

            $payment = CustomerPayment::create([
                'payment_no' => DocumentNumber::next('RCV'),
                'customer_id' => $customer->id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'payment_method' => $method,
                'note' => $note,
                'paid_at' => now(),
            ]);

            $left = $amount;
            $orders = Order::completed()->where('customer_id', $customer->id)->where('due_amount', '>', 0)
                ->orderBy('order_date')->orderBy('id')->lockForUpdate()->get();
            foreach ($orders as $order) {
                if ($left <= 0) {
                    break;
                }
                $part = min($left, (float) $order->due_amount);
                $left = round($left - $part, 2);
                $order->payments()->create([
                    'user_id' => auth()->id(),
                    'customer_payment_id' => $payment->id,
                    'amount' => $part,
                    'payment_method' => $method,
                    'transaction_reference' => $payment->payment_no,
                    'payment_date' => now(),
                    'note' => $note,
                ]);
                $due = round($order->due_amount - $part, 2);
                $order->update(['paid_amount' => $order->paid_amount + $part, 'due_amount' => $due, 'payment_status' => $due <= 0 ? 'paid' : 'partial']);
            }
            // Whatever is left settles the opening balance, which has no invoice

            $customer->decrement('total_due', $amount);
            $this->cash->record('due_collection', $amount, $method, $payment, $this->cash->openRegister(), ['customer_id' => $customer->id, 'note' => $note]);

            return $payment;
        });
    }

    public function paySupplier(Supplier $supplier, float $amount, string $method, bool $fromDrawer, ?string $note = null): SupplierPayment
    {
        return DB::transaction(function () use ($supplier, $amount, $method, $fromDrawer, $note) {
            $this->periods->assertOpen(now(), 'amount');
            $purchases = Purchase::where('supplier_id', $supplier->id)->where('due_amount', '>', 0)
                ->orderBy('purchase_date')->orderBy('id')->lockForUpdate()->get();
            $this->assertNotMoreThan($amount, (float) $purchases->sum('due_amount'));
            $register = $fromDrawer && $method === 'cash' ? $this->cash->requireRegister('from_drawer') : null;

            $payment = SupplierPayment::create([
                'payment_no' => DocumentNumber::next('PAY'),
                'supplier_id' => $supplier->id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'payment_method' => $method,
                'note' => $note,
                'paid_at' => now(),
            ]);

            $left = $amount;
            foreach ($purchases as $purchase) {
                if ($left <= 0) {
                    break;
                }
                $part = min($left, (float) $purchase->due_amount);
                $left = round($left - $part, 2);
                $due = round($purchase->due_amount - $part, 2);
                $purchase->update(['paid_amount' => $purchase->paid_amount + $part, 'due_amount' => $due, 'payment_status' => $due <= 0 ? 'paid' : 'partial']);
            }

            $this->cash->record('supplier_payment', -$amount, $method, $payment, $register, ['supplier_id' => $supplier->id, 'note' => $note]);

            return $payment;
        });
    }

    private function assertNotMoreThan(float $amount, float $due): void
    {
        if ($amount > round($due, 2)) {
            throw ValidationException::withMessages(['amount' => ['The amount is more than the outstanding due of ৳'.number_format($due, 2).'.']]);
        }
    }
}
