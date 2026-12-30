<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Support\PaymentMethod;
use Illuminate\Support\Collection;

/** Running-balance statements. Positive balance = still owed. */
class StatementService
{
    public function forCustomer(Customer $customer): Collection
    {
        $rows = collect();
        foreach (Order::completed()->where('customer_id', $customer->id)->get() as $order) {
            $rows->push($this->row($order->order_date, 'Sale', $order->invoice_no, $order->total_amount, 0, route('orders.show', $order)));
            if ($order->trade_in_amount > 0) {
                $rows->push($this->row($order->order_date, 'Trade-in', $order->invoice_no, 0, $order->trade_in_amount));
            }
        }
        foreach (SaleReturn::where('customer_id', $customer->id)->get() as $return) {
            $rows->push($this->row($return->returned_at, 'Return', $return->return_no, 0, $return->total_amount));
        }
        // Money in lowers what the customer owes; money out (refunds) raises it.
        // A cancelled sale's receipt and refund cancel each other out.
        foreach (CashTransaction::where('customer_id', $customer->id)->get() as $tx) {
            $rows->push($this->row($tx->occurred_at, $this->label($tx), $this->number($tx), max(0, -$tx->amount), max(0, $tx->amount)));
        }

        return $this->withBalance($rows, (float) $customer->total_due);
    }

    public function forSupplier(Supplier $supplier): Collection
    {
        $rows = collect();
        foreach (Purchase::where('supplier_id', $supplier->id)->get() as $purchase) {
            $rows->push($this->row($purchase->purchase_date, 'Purchase', $purchase->purchase_no, $purchase->total_amount, 0, route('purchases.show', $purchase)));
        }
        foreach (PurchaseReturn::where('supplier_id', $supplier->id)->get() as $return) {
            $rows->push($this->row($return->returned_at, 'Return', $return->return_no, 0, $return->total_amount));
        }
        foreach (CashTransaction::where('supplier_id', $supplier->id)->get() as $tx) {
            $rows->push($this->row($tx->occurred_at, $this->label($tx), $this->number($tx), max(0, $tx->amount), max(0, -$tx->amount)));
        }

        return $this->withBalance($rows, (float) Purchase::where('supplier_id', $supplier->id)->sum('due_amount'));
    }

    private function row($date, string $type, ?string $number, $debit, $credit, ?string $url = null): array
    {
        return ['date' => $date, 'type' => $type, 'number' => $number, 'debit' => (float) $debit, 'credit' => (float) $credit, 'url' => $url];
    }

    private function label(CashTransaction $tx): string
    {
        $name = match ($tx->type) {
            'sale_refund', 'purchase_refund' => 'Refund',
            'sale_void' => 'Cancelled sale refund',
            default => 'Payment',
        };

        return $name.' ('.PaymentMethod::label($tx->payment_method).')';
    }

    private function number(CashTransaction $tx): ?string
    {
        $ref = $tx->reference;

        return $ref?->payment_no ?? $ref?->invoice_no ?? $ref?->return_no ?? $ref?->purchase_no;
    }

    private function withBalance(Collection $rows, float $current): Collection
    {
        $rows = $rows->sortBy(fn ($r) => $r['date']->timestamp)->values();
        $opening = round($current - $rows->sum('debit') + $rows->sum('credit'), 2);
        if ($opening != 0) {
            $rows->prepend($this->row(null, 'Opening balance', null, max(0, $opening), max(0, -$opening)));
        }

        $balance = 0.0;

        return $rows->map(function ($row) use (&$balance) {
            $balance = round($balance + $row['debit'] - $row['credit'], 2);

            return $row + ['balance' => $balance];
        });
    }
}
