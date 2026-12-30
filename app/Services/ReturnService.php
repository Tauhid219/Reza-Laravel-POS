<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductSerial;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Goods coming back from a customer, or going back to a supplier. */
class ReturnService
{
    public function __construct(
        private StockService $stock,
        private CashLedger $cash,
        private PeriodService $periods,
    ) {}

    /**
     * The customer gets back what was really paid for the item: line price less
     * its share of the invoice discount, plus its share of VAT. Unpaid dues are
     * cleared first and only the rest is refunded.
     *
     * @param  array<int, array{quantity: mixed, restock?: mixed}>  $items  keyed by order_item id
     */
    public function returnSale(Order $order, array $items, string $refundMethod, string $reason): SaleReturn
    {
        return DB::transaction(function () use ($order, $items, $refundMethod, $reason) {
            $this->periods->assertOpen(now());
            $order = Order::lockForUpdate()->with(['items.product', 'items.productSerial'])->findOrFail($order->id);

            if ($order->order_status !== 'completed') {
                $this->fail('items', 'Only completed sales can be returned.');
            }

            $factor = $order->subtotal > 0 ? $order->total_amount / $order->subtotal : 0;
            $lines = [];

            foreach ($order->items as $item) {
                $quantity = round((float) ($items[$item->id]['quantity'] ?? 0), 2);
                if ($quantity <= 0) {
                    continue;
                }
                $left = round($item->quantity - $item->returned_quantity, 2);
                if ($quantity > $left) {
                    $this->fail('items', "Only {$left} of '{$item->product_name}' can still be returned.");
                }
                if ($item->serial_number && ($item->productSerial?->status !== 'sold' || $item->productSerial->order_id !== $order->id)) {
                    $this->fail('items', "Serial '{$item->serial_number}' cannot be returned: it has a warranty claim or has already come back.");
                }
                $lines[] = [
                    'item' => $item,
                    'quantity' => $quantity,
                    'restock' => (bool) ($items[$item->id]['restock'] ?? false),
                    'amount' => round($item->subtotal / $item->quantity * $quantity * $factor, 2),
                ];
            }

            if ($lines === []) {
                $this->fail('items', 'Enter a return quantity for at least one item.');
            }

            $total = round(array_sum(array_column($lines, 'amount')), 2);
            $remaining = round($order->total_amount - $order->returned_amount, 2);
            $everythingBack = $order->items->every(function ($item) use ($lines) {
                $now = collect($lines)->first(fn ($l) => $l['item']->id === $item->id)['quantity'] ?? 0;

                return round($item->quantity - $item->returned_quantity - $now, 2) <= 0;
            });
            if ($everythingBack || $total > $remaining) { // absorb rounding differences
                $lines[array_key_last($lines)]['amount'] = round($lines[array_key_last($lines)]['amount'] + $remaining - $total, 2);
                $total = $remaining;
            }

            $dueAdjusted = min((float) $order->due_amount, $total);
            $refund = round($total - $dueAdjusted, 2);
            $register = $refund > 0 && $refundMethod === 'cash' ? $this->cash->requireRegister('refund_method') : $this->cash->openRegister();

            $return = SaleReturn::create([
                'return_no' => DocumentNumber::next('SRN'),
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'user_id' => auth()->id(),
                'total_amount' => $total,
                'tax_amount' => $order->total_amount > 0 ? round($total * $order->tax_amount / $order->total_amount, 2) : 0,
                'restocked_cost' => round(collect($lines)->where('restock', true)->sum(fn ($l) => $l['item']->unit_cost * $l['quantity']), 2),
                'due_adjusted' => $dueAdjusted,
                'refund_amount' => $refund,
                'refund_method' => $refund > 0 ? $refundMethod : null,
                'reason' => $reason,
                'returned_at' => now(),
            ]);

            foreach ($lines as $line) {
                $item = $line['item'];
                $return->items()->create([
                    'order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $line['quantity'],
                    'amount' => $line['amount'],
                    'unit_cost' => $item->unit_cost,
                    'restocked' => $line['restock'],
                    'serial_number' => $item->serial_number,
                ]);
                $item->increment('returned_quantity', $line['quantity']);

                if ($line['restock']) {
                    $this->stock->move($item->product, $line['quantity'], 'sale_return', $return, (float) $item->unit_cost);
                }
                if ($item->serial_number) {
                    $item->productSerial->update([
                        'status' => $line['restock'] ? 'in_stock' : 'damaged',
                        'order_id' => null, 'order_item_id' => null, 'sold_at' => null, 'warranty_expires_at' => null,
                    ]);
                }
            }

            if ($dueAdjusted > 0) {
                Customer::whereKey($order->customer_id)->decrement('total_due', $dueAdjusted);
            }
            $due = round($order->due_amount - $dueAdjusted, 2);
            $order->update([
                'returned_amount' => $order->returned_amount + $total,
                'due_amount' => $due,
                'payment_status' => $due <= 0 ? 'paid' : $order->payment_status,
            ]);

            $this->cash->record('sale_refund', -$refund, $refundMethod, $return, $register, ['customer_id' => $order->customer_id]);

            return $return;
        });
    }

    /** @param array<int, array{quantity?: mixed, serials?: list<string>}> $items keyed by purchase_item id */
    public function returnPurchase(Purchase $purchase, array $items, string $refundMethod, bool $intoDrawer, string $reason): PurchaseReturn
    {
        return DB::transaction(function () use ($purchase, $items, $refundMethod, $intoDrawer, $reason) {
            $this->periods->assertOpen(now());
            $purchase = Purchase::lockForUpdate()->with('items.product')->findOrFail($purchase->id);
            $lines = [];

            foreach ($purchase->items as $item) {
                $serials = array_values(array_filter($items[$item->id]['serials'] ?? []));
                $quantity = $item->product->is_serial_tracked ? (float) count($serials) : round((float) ($items[$item->id]['quantity'] ?? 0), 2);
                if ($quantity <= 0) {
                    continue;
                }
                $left = round($item->quantity - $item->returned_quantity, 2);
                if ($quantity > $left) {
                    $this->fail('items', "Only {$left} of '{$item->product->name}' can still be returned to the supplier.");
                }
                if ($serials && ProductSerial::where('purchase_item_id', $item->id)->inStock()->whereIn('serial_number', $serials)->lockForUpdate()->count() !== count($serials)) {
                    $this->fail('items', "One of the selected serials of '{$item->product->name}' is no longer in stock.");
                }
                $lines[] = compact('item', 'quantity', 'serials') + ['amount' => round($item->cost_price * $quantity, 2)];
            }

            if ($lines === []) {
                $this->fail('items', 'Choose at least one item to return.');
            }

            $total = round(array_sum(array_column($lines, 'amount')), 2);
            $dueAdjusted = min((float) $purchase->due_amount, $total);
            $refund = round($total - $dueAdjusted, 2);
            $register = $refund > 0 && $refundMethod === 'cash' && $intoDrawer ? $this->cash->requireRegister('refund_method') : null;

            $return = PurchaseReturn::create([
                'return_no' => DocumentNumber::next('PRN'),
                'purchase_id' => $purchase->id,
                'supplier_id' => $purchase->supplier_id,
                'user_id' => auth()->id(),
                'total_amount' => $total,
                'due_adjusted' => $dueAdjusted,
                'refund_amount' => $refund,
                'refund_method' => $refund > 0 ? $refundMethod : null,
                'reason' => $reason,
                'returned_at' => now(),
            ]);

            foreach ($lines as $line) {
                $return->items()->create([
                    'purchase_item_id' => $line['item']->id,
                    'product_id' => $line['item']->product_id,
                    'quantity' => $line['quantity'],
                    'amount' => $line['amount'],
                    'serials_text' => $line['serials'] ? implode(', ', $line['serials']) : null,
                ]);
                $line['item']->increment('returned_quantity', $line['quantity']);
                $this->stock->move($line['item']->product, -$line['quantity'], 'purchase_return', $return, (float) $line['item']->cost_price);
                if ($line['serials']) {
                    ProductSerial::whereIn('serial_number', $line['serials'])->update(['status' => 'returned']);
                }
            }

            $due = round($purchase->due_amount - $dueAdjusted, 2);
            $purchase->update([
                'returned_amount' => $purchase->returned_amount + $total,
                'due_amount' => $due,
                'payment_status' => $due <= 0 ? 'paid' : $purchase->payment_status,
            ]);

            $this->cash->record('purchase_refund', $refund, $refundMethod, $return, $register, ['supplier_id' => $purchase->supplier_id]);

            return $return;
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
