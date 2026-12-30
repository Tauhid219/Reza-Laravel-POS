<?php

use App\Models\CashTransaction;
use App\Models\Order;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Support\Str;

test('a sale whose total was tampered with is refused', function () {
    signIn();
    $product = makeProduct(['selling_price' => 1000]);

    sell($product, 1, ['total_amount' => 1, 'paid_amount' => 1])->assertJsonValidationErrors('total_amount');

    expect(Order::count())->toBe(0)->and((float) $product->fresh()->stock_quantity)->toBe(10.0);
});

test('a cashier cannot change prices but a manager can', function () {
    $product = makeProduct();
    $cheap = ['items' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 50]], 'total_amount' => 50, 'paid_amount' => 50];

    signIn('Cashier');
    sell($product, 1, $cheap)->assertJsonValidationErrors('items');

    signIn('Manager');
    sell($product, 1, $cheap)->assertCreated();
});

test('cashier discount is capped by the shop setting', function () {
    $product = makeProduct();
    $sale = fn (float $rate) => sell($product, 1, ['discount_type' => 'percentage', 'discount_value' => $rate, 'total_amount' => 100 - $rate, 'paid_amount' => 100 - $rate]);

    signIn('Cashier');
    $sale(10)->assertCreated();
    $sale(11)->assertJsonValidationErrors('discount_value');

    Setting::set('max_cashier_discount', 20);
    $sale(20)->assertCreated();

    signIn('Manager');
    $sale(50)->assertCreated();
});

test('a line discount cannot be used to get around the cashier cap', function () {
    signIn('Cashier');
    $product = makeProduct();

    sell($product, 1, ['items' => [['product_id' => $product->id, 'quantity' => 1, 'price' => 100, 'discount' => 60]], 'total_amount' => 40, 'paid_amount' => 40])
        ->assertJsonValidationErrors('discount_value');
});

test('percentage discount is stored in taka together with its rate and printed correctly', function () {
    signIn();
    $product = makeProduct(['selling_price' => 200]);

    sell($product, 1, ['discount_type' => 'percentage', 'discount_value' => 10, 'tax_percentage' => 5, 'total_amount' => 189, 'paid_amount' => 189])->assertCreated();

    $order = lastOrder();
    expect((float) $order->discount_amount)->toBe(20.0)->and((float) $order->discount_rate)->toBe(10.0)->and((float) $order->tax_amount)->toBe(9.0);
    foreach (['orders.receipt', 'orders.invoice', 'orders.show'] as $page) {
        $this->get(route($page, $order))->assertOk()->assertSee('20.00')->assertSee('10%');
    }
});

test('split payment records every method and only cash reaches the drawer', function () {
    signIn();
    $product = makeProduct();

    sell($product, 5, ['payment_type' => 'split', 'paid_amount' => 500, 'payments' => [
        ['method' => 'cash', 'amount' => 200], ['method' => 'bkash', 'amount' => 250], ['method' => 'card', 'amount' => 50],
    ]])->assertCreated();

    expect(lastOrder()->payment_type)->toBe('split')
        ->and(lastOrder()->payments()->count())->toBe(3)
        ->and((float) CashTransaction::sum('amount'))->toBe(500.0)
        ->and(drawerCash())->toBe(1200.0);
});

test('change is given from cash and never counted as income', function () {
    signIn();

    sell(makeProduct(), 1, ['paid_amount' => 500])->assertCreated()->assertJson(['change_amount' => 400, 'due_amount' => 0]);

    expect((float) lastOrder()->paid_amount)->toBe(100.0)->and(drawerCash())->toBe(1100.0);
});

test('card cannot be charged more than the bill', function () {
    signIn();

    sell(makeProduct(), 1, ['payment_type' => 'card', 'paid_amount' => 150])->assertJsonValidationErrors('payments');
});

test('submitting the same sale twice saves it once', function () {
    signIn();
    $product = makeProduct();
    $token = ['client_token' => (string) Str::uuid()];

    $first = sell($product, 1, $token)->assertCreated()->json('order_id');
    $second = sell($product, 1, $token)->assertCreated()->json('order_id');

    expect($second)->toBe($first)->and(Order::count())->toBe(1)->and((float) $product->fresh()->stock_quantity)->toBe(9.0);
});

test('a cash sale needs an open drawer but a card sale does not', function () {
    signIn('Cashier', register: false);
    $product = makeProduct();

    sell($product)->assertJsonValidationErrors('cash_register');
    sell($product, 1, ['payment_type' => 'card'])->assertCreated();
});

test('the same product on two lines cannot exceed stock', function () {
    signIn();
    $product = makeProduct(['stock_quantity' => 3]);
    $line = ['product_id' => $product->id, 'quantity' => 2, 'price' => 100];

    sell($product, 1, ['items' => [$line, $line], 'total_amount' => 400, 'paid_amount' => 400])->assertJsonValidationErrors('items');
});

test('invoice numbers are sequential and every sale explains the stock', function () {
    signIn();
    $product = makeProduct();
    sell($product);
    $one = lastOrder()->invoice_no;
    sell($product, 2);
    $two = lastOrder()->invoice_no;

    expect((int) substr($two, -4))->toBe((int) substr($one, -4) + 1);
    $last = StockMovement::where('product_id', $product->id)->latest('id')->first();
    expect($last->type)->toBe('sale')->and((float) $last->quantity)->toBe(-2.0)->and((float) $last->balance_after)->toBe(7.0);
});

test('the POS page has valid javascript and does not reveal cost prices', function () {
    signIn('Cashier');
    makeProduct(['cost_price' => 61.37, 'name' => 'Evil </script><b>name']);

    $html = $this->get(route('pos.index'))->assertOk()->assertDontSee('61.37')->assertDontSee('cost_price')->getContent();

    exec('node --version', $out, $missing);
    if ($missing) {
        $this->markTestSkipped('node is not installed');
    }
    preg_match_all('#<script(?![^>]*src=)(?![^>]*json)[^>]*>(.*?)</script>#s', $html, $scripts);
    expect($scripts[1])->not->toBeEmpty();
    foreach ($scripts[1] as $script) {
        $file = tempnam(sys_get_temp_dir(), 'js').'.js';
        file_put_contents($file, $script);
        exec('node --check '.escapeshellarg($file).' 2>&1', $output, $code);
        unlink($file);
        expect($code)->toBe(0, implode("\n", $output));
    }
});
