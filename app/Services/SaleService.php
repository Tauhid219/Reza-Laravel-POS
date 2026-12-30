<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Setting;
use App\Models\TradeIn;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\PaymentMethod;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and voids sales. Every amount is worked out here from the database;
 * figures sent by the browser are only compared against the result.
 */
class SaleService
{
    public const DEFAULT_MAX_DISCOUNT = 10;

    public function __construct(
        private StockService $stock,
        private CashLedger $cash,
        private PeriodService $periods,
    ) {}

    public function checkout(array $data, User $user): Order
    {
        $token = $data['client_token'] ?? null;

        if ($token && $existing = Order::where('client_token', $token)->first()) {
            return $existing; // the same sale submitted twice
        }

        try {
            return DB::transaction(fn () => $this->createSale($data, $user));
        } catch (UniqueConstraintViolationException $e) {
            $existing = $token ? Order::where('client_token', $token)->first() : null;

            return $existing ?? throw $e;
        }
    }

    private function createSale(array $data, User $user): Order
    {
        $this->periods->assertOpen(now());

        $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        $lines = $this->priceLines($data['items'], $products, $user);

        $gross = $lines->sum(fn ($l) => $l['unit_price'] * $l['quantity']);
        $subtotal = round($lines->sum('subtotal'), 2);
        [$discount, $rate] = $this->orderDiscount($data, $subtotal);
        $this->assertDiscountAllowed($gross, $lines->sum('discount') + $discount, $user);

        $taxRate = (float) ($data['tax_percentage'] ?? 0);
        $tax = round(($subtotal - $discount) * $taxRate / 100, 2);
        $total = round($subtotal - $discount + $tax, 2);

        if (abs($total - (float) $data['total_amount']) > 0.05) {
            $this->fail('total_amount', 'The total has changed (now ৳'.number_format($total, 2).'). Prices may have been updated: refresh the POS page and try again.');
        }

        $tradeIn = $data['trade_in'] ?? null;
        $tradeValue = $tradeIn ? round((float) $tradeIn['valuation'], 2) : 0.0;
        if ($tradeIn) {
            $this->assertTradeInAllowed($customer, $tradeValue, $total, $user);
        }

        $payable = round($total - $tradeValue, 2);
        [$payments, $change] = $this->resolvePayments($data, $payable);
        $paid = round(array_sum(array_column($payments, 'amount')), 2);
        $due = round($payable - $paid, 2);

        $this->assertCreditAllowed($customer, $due, $data['payment_type'] === 'credit');

        $register = collect($payments)->contains('method', 'cash')
            ? $this->cash->requireRegister()
            : $this->cash->openRegister();

        $order = Order::create([
            'invoice_no' => DocumentNumber::next(Setting::get('invoice_prefix') ?: 'INV-'),
            'client_token' => $data['client_token'] ?? null,
            'customer_id' => $customer->id,
            'attention_to' => $data['attention_to'] ?? null,
            'customer_bin' => $data['customer_bin'] ?? $customer->bin_vat_no,
            'user_id' => $user->id,
            'cash_register_id' => $register?->id,
            'order_date' => now(),
            'total_items' => $lines->count(),
            'subtotal' => $subtotal,
            'discount_type' => $rate === null ? 'fixed' : 'percentage',
            'discount_amount' => $discount,
            'discount_rate' => $rate,
            'tax_percentage' => $taxRate,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'total_cost' => round($lines->sum(fn ($l) => $l['unit_cost'] * $l['quantity']), 2),
            'trade_in_amount' => $tradeValue,
            'paid_amount' => $paid + $tradeValue,
            'due_amount' => $due,
            'change_amount' => $change,
            'payment_type' => $this->paymentType($payments, $data['payment_type'], $due),
            'payment_status' => $due <= 0 ? 'paid' : ($paid + $tradeValue > 0 ? 'partial' : 'due'),
            'order_status' => 'completed',
            'note' => $data['note'] ?? null,
        ]);

        foreach ($lines as $line) {
            $this->sellLine($order, $line);
        }

        if ($due > 0) {
            $customer->increment('total_due', $due);
        }

        foreach ($payments as $payment) {
            $order->payments()->create([
                'user_id' => $user->id,
                'amount' => $payment['amount'],
                'payment_method' => $payment['method'],
                'transaction_reference' => $payment['reference'] ?? null,
                'payment_date' => now(),
            ]);
            $this->cash->record('sale', $payment['amount'], $payment['method'], $order, $register, ['customer_id' => $customer->id]);
            if ($payment['method'] === 'cash') {
                $register->increment('cash_sales', $payment['amount']);
            }
        }

        if ($tradeIn) {
            $this->receiveTradeIn($order, $customer, $tradeIn, $tradeValue, $user);
        }

        return $order;
    }

    /** @return Collection<int, array<string, mixed>> */
    private function priceLines(array $items, Collection $products, User $user): Collection
    {
        $wanted = [];
        $serials = [];

        return collect($items)->map(function (array $item) use ($products, $user, &$wanted, &$serials) {
            $product = $products[$item['product_id']];
            $quantity = round((float) $item['quantity'], 2);
            $price = round((float) $item['price'], 2);
            $discount = round((float) ($item['discount'] ?? 0), 2);

            if (! $product->status) {
                $this->fail('items', "'{$product->name}' is inactive and cannot be sold.");
            }

            $wanted[$product->id] = ($wanted[$product->id] ?? 0) + $quantity;
            if ($wanted[$product->id] > (float) $product->stock_quantity) {
                $this->fail('items', "Insufficient stock for '{$product->name}'. Available: {$product->stock_quantity}, Requested: {$wanted[$product->id]}.");
            }

            if ($price !== round((float) $product->selling_price, 2) && ! $user->can('pos.price_override')) {
                $this->fail('items', "The price of '{$product->name}' is ৳{$product->selling_price}. You are not allowed to change it.");
            }

            if ($discount > $price * $quantity) {
                $this->fail('items', "Discount on '{$product->name}' is larger than its price.");
            }

            $serial = null;
            if ($product->is_serial_tracked) {
                $serial = $this->lockSerial($product, trim($item['serial_number'] ?? ''), $quantity, $serials);
                $serials[] = $serial->serial_number;
            }

            return [
                'product' => $product,
                'serial' => $serial,
                'quantity' => $quantity,
                'unit_price' => $price,
                'unit_cost' => (float) $product->cost_price,
                'discount' => $discount,
                'subtotal' => round($price * $quantity - $discount, 2),
            ];
        });
    }

    private function lockSerial(Product $product, string $number, float $quantity, array $used): ProductSerial
    {
        if ($number === '') {
            $this->fail('items', "Serial number is required for serial-tracked product '{$product->name}'.");
        }
        if ($quantity !== 1.0) {
            $this->fail('items', "'{$product->name}' is serial-tracked: sell one unit per serial number.");
        }
        if (in_array($number, $used, true)) {
            $this->fail('items', "Duplicate serial number '{$number}' cannot be sold twice in the same order.");
        }

        return ProductSerial::where('product_id', $product->id)->where('serial_number', $number)->inStock()->lockForUpdate()->first()
            ?? $this->fail('items', "Serial '{$number}' for '{$product->name}' is invalid, already sold, or not available in stock.");
    }

    /** @return array{0: float, 1: float|null} amount in taka and, for percentage discounts, the rate */
    private function orderDiscount(array $data, float $subtotal): array
    {
        if (($data['discount_type'] ?? 'fixed') === 'percentage') {
            $rate = (float) ($data['discount_value'] ?? 0);
            if ($rate > 100) {
                $this->fail('discount_value', 'Discount cannot be more than 100%.');
            }

            return [round($subtotal * $rate / 100, 2), $rate];
        }

        $amount = round((float) ($data['discount_value'] ?? $data['discount_amount'] ?? 0), 2);
        if ($amount > $subtotal) {
            $this->fail('discount_value', 'Discount cannot be more than the subtotal.');
        }

        return [$amount, null];
    }

    private function assertDiscountAllowed(float $gross, float $discount, User $user): void
    {
        $max = (float) (Setting::get('max_cashier_discount') ?? self::DEFAULT_MAX_DISCOUNT);

        if ($discount > 0 && $gross > 0 && ! $user->can('pos.discount_unlimited') && round($discount / $gross * 100, 2) > $max) {
            $this->fail('discount_value', "You can give at most {$max}% discount. Ask a manager to complete this sale.");
        }
    }

    private function assertTradeInAllowed(Customer $customer, float $value, float $total, User $user): void
    {
        if (! $user->can('pos.trade_in')) {
            $this->fail('trade_in', 'You are not allowed to accept trade-ins.');
        }
        if ($customer->is_walk_in) {
            $this->fail('trade_in', 'Select or add the customer first: the seller of a used item must be on record.');
        }
        if ($value > $total) {
            $this->fail('trade_in.valuation', 'The trade-in value cannot be more than the bill (৳'.number_format($total, 2).').');
        }
    }

    private function assertCreditAllowed(Customer $customer, float $due, bool $creditRequested): void
    {
        if ($due <= 0 && ! $creditRequested) {
            return;
        }
        if ($customer->is_walk_in) {
            $this->fail('customer_id', 'Walk-in customers cannot purchase on credit/due. Please select a registered account or collect full payment.');
        }
        if (! $customer->can_buy_on_due) {
            $this->fail('customer_id', "Credit blocked: Customer '{$customer->name}' does not have 'Can buy on due' authorization in their profile.");
        }
        if (! $customer->canTakeCredit($due)) {
            $this->fail('paid_amount', "Credit limit exceeded for '{$customer->name}'! Allowed limit: ৳".number_format($customer->credit_limit, 2)
                .', Current debt: ৳'.number_format($customer->total_due, 2)
                .', Available credit: ৳'.number_format($customer->remainingCredit(), 2)
                .', New due requested: ৳'.number_format($due, 2).'.');
        }
    }

    /**
     * Turns what the customer handed over into payment rows net of change.
     *
     * @return array{0: list<array{method: string, amount: float, reference?: string|null}>, 1: float}
     */
    private function resolvePayments(array $data, float $payable): array
    {
        $rows = collect($data['payments'] ?? [])
            ->map(fn ($p) => ['method' => PaymentMethod::normalize($p['method']), 'amount' => round((float) $p['amount'], 2), 'reference' => $p['reference'] ?? null])
            ->filter(fn ($p) => $p['amount'] > 0);

        if ($rows->isEmpty() && (float) $data['paid_amount'] > 0) {
            $rows->push(['method' => $data['payment_type'], 'amount' => round((float) $data['paid_amount'], 2)]);
        }

        // A down payment on a credit sale is cash unless stated otherwise
        $rows = $rows->map(fn ($p) => $p['method'] === 'credit' ? [...$p, 'method' => 'cash'] : $p)->values();

        if ($bad = $rows->first(fn ($p) => ! in_array($p['method'], PaymentMethod::keys(), true))) {
            $this->fail('payments', "Unknown payment method '{$bad['method']}'.");
        }

        $change = round($rows->sum('amount') - $payable, 2);
        if ($change <= 0) {
            return [$rows->all(), 0.0];
        }

        $cashIndex = $rows->search(fn ($p) => $p['method'] === 'cash');
        if ($cashIndex === false || $rows[$cashIndex]['amount'] < $change) {
            $this->fail('payments', 'Card or mobile payments cannot be more than the bill. Change can only be given from cash.');
        }

        $rows = $rows->all();
        $rows[$cashIndex]['amount'] = round($rows[$cashIndex]['amount'] - $change, 2);

        return [array_values(array_filter($rows, fn ($p) => $p['amount'] > 0)), $change];
    }

    private function paymentType(array $payments, string $requested, float $due): string
    {
        $methods = array_unique(array_column($payments, 'method'));

        return match (true) {
            $due > 0 && ($methods === [] || $requested === 'credit') => 'credit',
            count($methods) > 1 => 'split',
            count($methods) === 1 => PaymentMethod::orderType(reset($methods)),
            default => 'cash',
        };
    }

    private function sellLine(Order $order, array $line): void
    {
        $product = $line['product'];
        $expires = $product->warranty_months > 0 ? now()->addMonths($product->warranty_months) : null;

        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_serial_id' => $line['serial']?->id,
            'serial_number' => $line['serial']?->serial_number,
            'warranty_expires_at' => $expires,
            'unit_cost' => $line['unit_cost'],
            'unit_price' => $line['unit_price'],
            'quantity' => $line['quantity'],
            'discount' => $line['discount'],
            'subtotal' => $line['subtotal'],
        ]);

        $line['serial']?->update([
            'status' => 'sold',
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'sold_at' => now(),
            'warranty_expires_at' => $expires,
        ]);

        $this->stock->move($product, -$line['quantity'], 'sale', $order, $line['unit_cost']);
    }

    /** The old item is paid for with goods, so it enters stock at the agreed value. */
    private function receiveTradeIn(Order $order, Customer $customer, array $data, float $value, User $user): void
    {
        $category = Category::firstOrCreate(['slug' => 'used-trade-in-goods'], ['name' => 'Used / Trade-In Goods', 'status' => true]);
        $serialNo = trim($data['serial_number'] ?? '');

        $product = Product::create([
            'category_id' => $category->id,
            'name' => trim($data['item_name']).' (Used)',
            'code' => DocumentNumber::next('TI'),
            'cost_price' => $value,
            'selling_price' => round((float) ($data['resale_price'] ?? 0), 2) ?: $value,
            'stock_quantity' => 0,
            'alert_quantity' => 0,
            'is_serial_tracked' => $serialNo !== '',
            'warranty_months' => 0,
            'description' => $data['condition_note'] ?? null,
            'status' => true,
        ]);

        if ($serialNo !== '') {
            $serial = ProductSerial::where('serial_number', $serialNo)->lockForUpdate()->first();
            if ($serial && $serial->status !== 'sold') {
                $this->fail('trade_in.serial_number', "Serial '{$serialNo}' is already in the system with status '{$serial->status}'.");
            }
            // An item this shop sold earlier comes back under its old serial
            ($serial ?? new ProductSerial(['serial_number' => $serialNo]))->fill([
                'product_id' => $product->id, 'status' => 'in_stock', 'order_id' => null, 'order_item_id' => null,
                'sold_at' => null, 'warranty_months' => 0, 'warranty_expires_at' => null,
            ])->save();
        }

        TradeIn::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'user_id' => $user->id,
            'item_name' => trim($data['item_name']),
            'serial_number' => $serialNo ?: null,
            'condition_note' => $data['condition_note'] ?? null,
            'valuation' => $value,
        ]);

        $order->payments()->create([
            'user_id' => $user->id, 'amount' => $value, 'payment_method' => 'trade_in', 'payment_date' => now(),
        ]);
        $this->stock->move($product, 1, 'trade_in', $order, $value);
    }

    /** Cancels a whole sale as if it never happened. For partial returns see ReturnService. */
    public function void(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason) {
            $order = Order::lockForUpdate()->with(['items.product', 'items.productSerial', 'payments', 'tradeIn.product'])->findOrFail($order->id);

            if ($order->order_status !== 'completed') {
                $this->fail('order', 'This sale is already cancelled.');
            }
            if ($order->returned_amount > 0) {
                $this->fail('order', 'This sale already has returns. Return the remaining items instead of cancelling it.');
            }
            $this->periods->assertOpen($order->order_date, 'order');

            foreach ($order->items as $item) {
                if ($item->serial_number) {
                    $this->assertSerialStillSold($item->productSerial, $order);
                    $item->productSerial->update(['status' => 'in_stock', 'order_id' => null, 'order_item_id' => null, 'sold_at' => null, 'warranty_expires_at' => null]);
                }
                $this->stock->move($item->product, (float) $item->quantity, 'sale_void', $order, (float) $item->unit_cost);
            }

            if ($order->tradeIn) {
                $this->giveBackTradeIn($order);
            }

            $refunds = $order->payments->where('payment_method', '<>', 'trade_in')->groupBy('payment_method')->map->sum('amount');
            $register = $refunds->has('cash') ? $this->cash->requireRegister('order') : $this->cash->openRegister();
            foreach ($refunds as $method => $amount) {
                $this->cash->record('sale_void', -$amount, $method, $order, $register, ['customer_id' => $order->customer_id, 'note' => $reason]);
            }

            if ($order->due_amount > 0) {
                Customer::whereKey($order->customer_id)->decrement('total_due', $order->due_amount);
            }

            $order->update([
                'order_status' => 'cancelled', 'due_amount' => 0,
                'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $reason,
            ]);
            ActivityLog::record('sale_voided', $order, ['reason' => $reason, 'total' => $order->total_amount]);
        });
    }

    private function giveBackTradeIn(Order $order): void
    {
        $product = $order->tradeIn->product;
        if ($product->stock_quantity < 1) {
            $this->fail('order', "The traded-in '{$product->name}' has already been sold, so this sale cannot be cancelled. Use a return instead.");
        }
        $this->stock->move($product, -1, 'trade_in_void', $order);
        $product->serials()->update(['status' => 'returned']);
        $product->update(['status' => false]);
    }

    private function assertSerialStillSold(?ProductSerial $serial, Order $order): void
    {
        if (! $serial || $serial->status !== 'sold' || $serial->order_id !== $order->id) {
            $this->fail('order', "Serial '{$serial?->serial_number}' has moved on since this sale (warranty claim, return or trade-in), so the sale cannot be cancelled.");
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
