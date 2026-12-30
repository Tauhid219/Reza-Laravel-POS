<?php

use App\Models\CashRegister;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\PeriodClosing;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\StockAudit;
use App\Models\Supplier;
use App\Services\ProfitService;
use App\Services\StatementService;

function buy(Supplier $supplier, Product $product, float $quantity, float $cost, float $paid, array $extra = [])
{
    return test()->post(route('purchases.store'), $extra + [
        'supplier_id' => $supplier->id, 'purchase_date' => today()->toDateString(), 'paid_amount' => $paid,
        'items' => [['product_id' => $product->id, 'quantity' => $quantity, 'cost_price' => $cost]],
    ]);
}

function makeSupplier(): Supplier
{
    return Supplier::create(['name' => 'Global Brand', 'phone' => '0171'.random_int(1000000, 9999999), 'status' => true]);
}

test('due collection settles the oldest invoice first and lands in the drawer', function () {
    signIn();
    $customer = makeCustomer();
    $product = makeProduct();
    $credit = ['customer_id' => $customer->id, 'paid_amount' => 0, 'payment_type' => 'credit'];
    sell($product, 1, $credit)->assertCreated();
    sell($product, 2, $credit)->assertCreated();

    $this->post(route('customers.collect_due', $customer), ['amount' => 150, 'payment_method' => 'cash'])->assertSessionHas('success');

    [$first, $second] = Order::orderBy('id')->get();
    expect($first->payment_status)->toBe('paid')
        ->and((float) $second->due_amount)->toBe(150.0)->and($second->payment_status)->toBe('partial')
        ->and((float) $customer->fresh()->total_due)->toBe(150.0)
        ->and(drawerCash())->toBe(1150.0);
    $this->post(route('customers.collect_due', $customer), ['amount' => 151, 'payment_method' => 'cash'])->assertSessionHasErrors('amount');
});

test('statements end at the real balance after sales, collections, returns and cancellations', function () {
    signIn();
    $customer = makeCustomer(['total_due' => 70]); // carried over from the old khata
    $product = makeProduct(['stock_quantity' => 50]);
    $credit = ['customer_id' => $customer->id, 'paid_amount' => 50, 'payment_type' => 'credit'];
    sell($product, 3, $credit);
    $this->post(route('orders.return.store', lastOrder()), ['items' => [lastOrder()->items[0]->id => ['quantity' => 1, 'restock' => 1]], 'refund_method' => 'cash', 'reason' => 'x']);
    sell($product, 2, $credit);
    $this->post(route('customers.collect_due', $customer), ['amount' => 100, 'payment_method' => 'bkash']);
    $this->post(route('orders.void', lastOrder()), ['reason' => 'x'])->assertSessionHas('success');

    $customer->refresh();
    $rows = app(StatementService::class)->forCustomer($customer);
    expect($rows->first()['type'])->toBe('Opening balance')->and($rows->first()['balance'])->toBe(70.0)
        ->and($rows->last()['balance'])->toBe((float) $customer->total_due)
        ->and((float) $customer->total_due)->toBe(120.0); // 70 + 300 - 50 - 100 returned - 100 collected
    $this->get(route('customers.statement', $customer))->assertOk()->assertSee('120.00');
});

test('supplier is paid oldest bill first, only from the drawer when asked', function () {
    signIn();
    $supplier = makeSupplier();
    $product = makeProduct(['stock_quantity' => 0]);
    buy($supplier, $product, 2, 50, 0)->assertSessionHas('success');
    buy($supplier, $product, 4, 50, 100, ['payment_method' => 'bank'])->assertSessionHas('success');
    expect(drawerCash())->toBe(1000.0)->and((float) $product->fresh()->stock_quantity)->toBe(6.0);

    $this->post(route('suppliers.pay', $supplier), ['amount' => 150, 'payment_method' => 'cash', 'from_drawer' => 1])->assertSessionHas('success');

    [$a, $b] = Purchase::orderBy('id')->get();
    expect($a->payment_status)->toBe('paid')->and((float) $b->due_amount)->toBe(50.0)->and(drawerCash())->toBe(850.0);
    $this->post(route('suppliers.pay', $supplier), ['amount' => 51, 'payment_method' => 'cash'])->assertSessionHasErrors('amount');
    $rows = app(StatementService::class)->forSupplier($supplier);
    expect($rows->last()['balance'])->toBe(50.0);
});

test('goods sent back to the supplier leave stock and lower the due', function () {
    signIn();
    $supplier = makeSupplier();
    $product = makeProduct(['stock_quantity' => 0]);
    buy($supplier, $product, 5, 40, 100);
    $purchase = Purchase::first();
    $this->get(route('purchases.return', $purchase))->assertOk();

    $send = fn ($q) => $this->post(route('purchases.return.store', $purchase), ['items' => [$purchase->items[0]->id => ['quantity' => $q]], 'refund_method' => 'cash', 'into_drawer' => 1, 'reason' => 'Faulty']);
    $send(3)->assertSessionHas('success');

    expect((float) $product->fresh()->stock_quantity)->toBe(2.0)
        ->and((float) $purchase->fresh()->due_amount)->toBe(0.0)
        ->and((float) PurchaseReturn::first()->refund_amount)->toBe(20.0)
        ->and(drawerCash())->toBe(1020.0);
    $send(3)->assertSessionHasErrors('items');
    $this->get(route('purchases.show', $purchase))->assertOk()->assertSee('Returned to supplier');
});

test('net profit leaves out VAT and takes off expenses, returns and lost stock', function () {
    signIn();
    $product = makeProduct(['stock_quantity' => 20]);
    sell($product, 5, ['tax_percentage' => 10, 'total_amount' => 550, 'paid_amount' => 550])->assertCreated(); // profit 200
    $this->post(route('orders.return.store', lastOrder()), ['items' => [lastOrder()->items[0]->id => ['quantity' => 1, 'restock' => 1]], 'refund_method' => 'cash', 'reason' => 'x']); // -40
    $this->post(route('expenses.store'), ['new_category' => 'Tea', 'expense_date' => today()->toDateString(), 'amount' => 30, 'payment_method' => 'cash', 'from_drawer' => 1])->assertSessionHas('success');
    $this->post(route('stock_audit.store'), []);
    $audit = StockAudit::first();
    $line = $audit->items->firstWhere('product_id', $product->id);
    $this->post(route('stock_audit.reconcile', $audit), ['items' => [['id' => $line->id, 'physical_quantity' => 15, 'reason' => 'damaged']]])->assertSessionHas('success'); // -60

    $summary = app(ProfitService::class)->summary(now()->startOfDay(), now()->endOfDay());
    expect($summary['sales'])->toEqual(500)->and($summary['gross_profit'])->toEqual(160)
        ->and($summary['stock_adjustment'])->toEqual(-60)->and($summary['net_profit'])->toEqual(70)
        ->and($summary['vat_collected'])->toEqual(40)
        ->and(drawerCash())->toBe(1000.0 + 550 - 110 - 30);
    $this->get(route('reports.profit_loss'))->assertOk()->assertSee('70.00')->assertSee('Tea');
});

test('selling during a stock audit does not lose the sale', function () {
    signIn();
    $product = makeProduct();
    $this->post(route('stock_audit.store'), []);
    $audit = StockAudit::first();
    $line = $audit->items->firstWhere('product_id', $product->id);
    $this->put(route('stock_audit.update', $audit), ['items' => [['id' => $line->id, 'physical_quantity' => 9, 'reason' => 'damaged']]]);
    sell($product, 3)->assertCreated();

    $this->post(route('stock_audit.reconcile', $audit))->assertSessionHas('success');

    expect((float) $product->fresh()->stock_quantity)->toBe(6.0);
});

test('an expense from a closed shift cannot be deleted, others can', function () {
    signIn();
    $expense = fn () => $this->post(route('expenses.store'), ['expense_category_id' => ExpenseCategory::first()->id, 'expense_date' => today()->toDateString(), 'amount' => 25, 'payment_method' => 'cash', 'from_drawer' => 1]);
    $expense();
    $this->delete(route('expenses.destroy', Expense::first()))->assertSessionHas('success');
    expect(drawerCash())->toBe(1000.0);

    $expense();
    $this->post(route('cash_register.close', CashRegister::first()), ['total_cash_submitted' => 975]);
    expect((float) CashRegister::first()->difference)->toBe(0.0);
    $this->delete(route('expenses.destroy', Expense::first()))->assertSessionHasErrors('expense');
});

test('cash in and out change the expected drawer', function () {
    signIn('Cashier');
    $this->post(route('cash_register.movement'), ['direction' => 'in', 'amount' => 200, 'note' => 'Change'])->assertSessionHas('success');
    $this->post(route('cash_register.movement'), ['direction' => 'out', 'amount' => 700, 'note' => 'Bank deposit'])->assertSessionHas('success');
    $this->post(route('cash_register.movement'), ['direction' => 'out', 'amount' => 501, 'note' => 'Too much'])->assertSessionHas('error');

    expect(drawerCash())->toBe(500.0);
    $this->get(route('cash_register.index'))->assertOk()->assertSee('Bank deposit');
});

test('a cashier cannot close somebody else\'s drawer', function () {
    signIn('Manager');
    $managers = CashRegister::first();
    signIn('Cashier');

    $this->post(route('cash_register.close', $managers), ['total_cash_submitted' => 0])->assertForbidden();
    expect($managers->fresh()->status)->toBe('open');
});

test('a closed month refuses every change and only the latest can be reopened', function () {
    $this->travelTo('2026-10-15 12:00');
    $user = signIn();
    $product = makeProduct(['stock_quantity' => 30]);
    sell($product, 2)->assertCreated();
    $order = lastOrder();
    $this->travelTo('2026-11-15 12:00');
    sell($product)->assertCreated();
    $this->travelTo('2026-12-05 12:00');

    $close = fn ($month) => $this->post(route('accounting.close'), ['month' => $month]);
    $close('2026-10')->assertSessionHasErrors('month'); // the October drawer is still open
    $this->post(route('cash_register.close', CashRegister::first()), ['total_cash_submitted' => 1300]);
    $close('2026-10')->assertSessionHas('success');
    $close('2026-10')->assertSessionHasErrors('month');
    $close('2026-12')->assertSessionHasErrors('month');
    $close('2026-11')->assertSessionHas('success');

    expect((float) PeriodClosing::first()->summary['sales'])->toBe(200.0);
    CashRegister::create(['user_id' => $user->id, 'opened_at' => now(), 'cash_in_hand' => 1000, 'status' => 'open']);
    $this->post(route('orders.void', $order), ['reason' => 'x'])->assertSessionHasErrors('order');
    $this->post(route('expenses.store'), ['new_category' => 'Tea', 'expense_date' => '2026-11-30', 'amount' => 5, 'payment_method' => 'cash'])->assertSessionHasErrors('expense_date');
    buy(makeSupplier(), $product, 1, 5, 0, ['purchase_date' => '2026-10-31'])->assertSessionHasErrors('purchase_date');
    sell($product)->assertCreated(); // today is open

    [$october, $november] = PeriodClosing::orderBy('period_end')->get();
    $this->post(route('accounting.reopen', $october), ['reason' => 'x'])->assertSessionHasErrors('month');
    $this->post(route('accounting.reopen', $november), ['reason' => 'Forgot a bill'])->assertSessionHas('success');
    $this->get(route('activity.index'))->assertOk()->assertSee('November 2026');
    $this->get(route('accounting.index'))->assertOk()->assertSee('October 2026');
});

test('the Tally file is valid XML in which every voucher balances', function () {
    signIn();
    $customer = makeCustomer(['name' => 'Rahim & Sons <Ltd>']);
    $product = makeProduct(['stock_quantity' => 50, 'selling_price' => 33.33]);
    sell($product, 3, ['customer_id' => $customer->id, 'tax_percentage' => 7.5, 'total_amount' => 107.49, 'paid_amount' => 57.49, 'payment_type' => 'credit', 'trade_in' => ['item_name' => 'Old', 'valuation' => 20]])->assertCreated();
    $this->post(route('orders.return.store', lastOrder()), ['items' => [lastOrder()->items[0]->id => ['quantity' => 2, 'restock' => 1]], 'refund_method' => 'cash', 'reason' => 'x'])->assertSessionHas('success');
    buy(makeSupplier(), $product, 3, 10, 12.5);
    $this->post(route('expenses.store'), ['new_category' => 'Rent & Bills', 'expense_date' => today()->toDateString(), 'amount' => 10, 'payment_method' => 'bank']);
    $this->post(route('cash_register.movement'), ['direction' => 'in', 'amount' => 5, 'note' => 'Float']);

    $content = $this->get(route('accounting.tally', ['start_date' => today()->toDateString(), 'end_date' => today()->toDateString()]))->assertOk()->getContent();
    $xml = simplexml_load_string($content);
    $ledgers = array_map('strval', $xml->xpath('//LEDGER/NAME'));
    $vouchers = $xml->xpath('//VOUCHER');
    expect(count($vouchers))->toBe(9)->and($ledgers)->toContain("Rahim & Sons <Ltd> (C-{$customer->id})", 'Rent & Bills');
    foreach ($vouchers as $voucher) {
        $sum = 0;
        foreach ($voucher->{'ALLLEDGERENTRIES.LIST'} as $line) {
            $sum += (float) $line->AMOUNT;
            expect($ledgers)->toContain((string) $line->LEDGERNAME)
                ->and((string) $line->ISDEEMEDPOSITIVE)->toBe((float) $line->AMOUNT < 0 ? 'Yes' : 'No');
        }
        expect(round($sum, 2))->toBe(0.0);
    }
});
