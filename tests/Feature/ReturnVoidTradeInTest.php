<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\SaleReturn;
use App\Models\TradeIn;

function returnItems(Order $order, float $quantity, bool $restock = true, string $method = 'cash')
{
    return test()->post(route('orders.return.store', $order), [
        'items' => [$order->items->first()->id => ['quantity' => $quantity, 'restock' => $restock ? 1 : 0]],
        'refund_method' => $method, 'reason' => 'Customer changed mind',
    ]);
}

test('a partial return refunds what was really paid and restocks', function () {
    signIn();
    $product = makeProduct();
    // 4 x 100 less 10% plus 5% VAT = 378, so 94.50 each
    sell($product, 4, ['discount_type' => 'percentage', 'discount_value' => 10, 'tax_percentage' => 5, 'total_amount' => 378, 'paid_amount' => 378])->assertCreated();

    returnItems(lastOrder(), 1)->assertSessionHas('success');

    $return = SaleReturn::first();
    expect((float) $return->refund_amount)->toBe(94.5)
        ->and((float) $return->tax_amount)->toBe(4.5)
        ->and((float) $product->fresh()->stock_quantity)->toBe(7.0)
        ->and(drawerCash())->toBe(1283.5);

    returnItems(lastOrder(), 4)->assertSessionHasErrors('items');
    returnItems(lastOrder(), 3)->assertSessionHas('success');
    expect((float) lastOrder()->returned_amount)->toBe(378.0)->and(drawerCash())->toBe(1000.0);
});

test('a return clears the due first and refunds only the rest', function () {
    signIn();
    $customer = makeCustomer();
    sell(makeProduct(), 2, ['customer_id' => $customer->id, 'paid_amount' => 50, 'payment_type' => 'credit'])->assertCreated();
    expect((float) $customer->fresh()->total_due)->toBe(150.0);

    returnItems(lastOrder(), 1);
    expect((float) $customer->fresh()->total_due)->toBe(50.0)->and((float) SaleReturn::first()->refund_amount)->toBe(0.0);

    returnItems(lastOrder(), 1);
    expect((float) $customer->fresh()->total_due)->toBe(0.0)
        ->and((float) SaleReturn::latest('id')->first()->refund_amount)->toBe(50.0)
        ->and(drawerCash())->toBe(1000.0);
});

test('damaged returns do not go back on the shelf', function () {
    signIn();
    $product = makeProduct();
    sell($product, 2);

    returnItems(lastOrder(), 1, restock: false);

    expect((float) $product->fresh()->stock_quantity)->toBe(8.0);
    $this->get(route('orders.show', lastOrder()))->assertOk()->assertSee('damaged');
});

test('a returned serial can be sold again', function () {
    signIn();
    $product = makeProduct(['is_serial_tracked' => true, 'stock_quantity' => 1]);
    $serial = ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-1', 'status' => 'in_stock']);
    $sale = ['items' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 100, 'serial_number' => 'SN-1']]];

    sell($product, 1, $sale)->assertCreated();
    sell($product, 1, $sale)->assertJsonValidationErrors('items');
    returnItems(lastOrder(), 1);
    expect($serial->fresh()->status)->toBe('in_stock');
    sell($product, 1, $sale)->assertCreated();
});

test('cancelling a sale reverses stock, money and due, once', function () {
    signIn();
    $customer = makeCustomer();
    $product = makeProduct();
    sell($product, 3, ['customer_id' => $customer->id, 'paid_amount' => 100, 'payment_type' => 'credit']);

    $this->post(route('orders.void', lastOrder()), ['reason' => 'Wrong customer'])->assertSessionHas('success');
    expect((float) $product->fresh()->stock_quantity)->toBe(10.0)
        ->and((float) $customer->fresh()->total_due)->toBe(0.0)
        ->and(drawerCash())->toBe(1000.0)
        ->and(lastOrder()->order_status)->toBe('cancelled');

    $this->post(route('orders.void', lastOrder()), ['reason' => 'Again'])->assertSessionHasErrors('order');
    returnItems(lastOrder(), 1)->assertSessionHasErrors('items');
    $this->get(route('orders.receipt', lastOrder()))->assertSee('CANCELLED');
    $this->get(route('orders.show', lastOrder()))->assertSee('Wrong customer');
});

test('only an administrator may cancel and only managers may return', function () {
    signIn();
    sell(makeProduct());
    $order = lastOrder();

    signIn('Cashier');
    $this->get(route('orders.return', $order))->assertForbidden();
    returnItems($order, 1)->assertForbidden();
    signIn('Manager');
    $this->get(route('orders.return', $order))->assertOk();
    $this->post(route('orders.void', $order), ['reason' => 'x'])->assertForbidden();
});

test('a trade-in pays part of the bill and enters stock as a used item', function () {
    signIn();
    $customer = makeCustomer();
    $laptop = makeProduct(['selling_price' => 50000, 'cost_price' => 45000]);
    $tradeIn = ['item_name' => 'HP 440 G5', 'valuation' => 12000, 'serial_number' => 'OLD-1', 'resale_price' => 15000];

    sell($laptop, 1, ['trade_in' => $tradeIn, 'paid_amount' => 38000])->assertJsonValidationErrors('trade_in');
    sell($laptop, 1, ['customer_id' => $customer->id, 'trade_in' => $tradeIn, 'paid_amount' => 38000])->assertCreated()->assertJson(['due_amount' => 0]);

    $used = Product::find(TradeIn::first()->product_id);
    expect((float) $used->stock_quantity)->toBe(1.0)
        ->and((float) $used->cost_price)->toBe(12000.0)
        ->and((float) $used->selling_price)->toBe(15000.0)
        ->and(ProductSerial::where('serial_number', 'OLD-1')->value('status'))->toBe('in_stock')
        ->and((float) lastOrder()->paid_amount)->toBe(50000.0)
        ->and(drawerCash())->toBe(39000.0);
    $this->get(route('orders.receipt', lastOrder()))->assertSee('HP 440 G5')->assertSee('38,000.00');

    $this->post(route('orders.void', lastOrder()), ['reason' => 'Undo'])->assertSessionHas('success');
    expect((float) $used->fresh()->stock_quantity)->toBe(0.0)->and($used->fresh()->status)->toBeFalse()->and(drawerCash())->toBe(1000.0);
});

test('a trade-in worth more than the bill is refused', function () {
    signIn();
    sell(makeProduct(), 1, ['customer_id' => makeCustomer()->id, 'trade_in' => ['item_name' => 'TV', 'valuation' => 101], 'paid_amount' => 0])
        ->assertJsonValidationErrors('trade_in.valuation');
});

test('a sale cannot be cancelled after its traded-in item was sold', function () {
    signIn();
    sell(makeProduct(), 1, ['customer_id' => makeCustomer()->id, 'trade_in' => ['item_name' => 'Radio', 'valuation' => 30], 'paid_amount' => 70])->assertCreated();
    $order = lastOrder();
    sell(Product::find(TradeIn::first()->product_id))->assertCreated();

    $this->post(route('orders.void', $order), ['reason' => 'x'])->assertSessionHasErrors('order');
    expect($order->fresh()->order_status)->toBe('completed');
});
