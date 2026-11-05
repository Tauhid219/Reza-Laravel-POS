<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->user = User::where('email', 'admin@gmail.com')->first() ?? User::factory()->create();
    $this->unit = Unit::first() ?? Unit::create(['name' => 'Piece', 'short_name' => 'pc']);
    $this->category = Category::first() ?? Category::create(['name' => 'Components', 'slug' => 'components']);
});

test('dead capital analyzer identifies products with zero sales in specified window', function () {
    // 1. Stagnant Product with zero sales
    $stagnantProduct = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Intel Arc A770 16GB GPU',
        'code' => 'ARC-' . rand(1000, 9999),
        'cost_price' => 35000.00,
        'selling_price' => 41000.00,
        'stock_quantity' => 4,
        'status' => true,
    ]);

    // 2. Active Product with recent sale today
    $activeProduct = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'AMD Ryzen 5 5600G Processor',
        'code' => 'RYZ-' . rand(1000, 9999),
        'cost_price' => 12000.00,
        'selling_price' => 14000.00,
        'stock_quantity' => 10,
        'status' => true,
    ]);

    $customer = Customer::create([
        'name' => 'Walk-in Customer',
        'phone' => '01700000000',
        'is_walk_in' => true,
    ]);

    $order = Order::create([
        'invoice_no' => 'INV-TEST-' . rand(1000, 9999),
        'customer_id' => $customer->id,
        'user_id' => $this->user->id,
        'subtotal' => 14000.00,
        'total_amount' => 14000.00,
        'paid_amount' => 14000.00,
        'payment_status' => 'paid',
        'order_date' => now(),
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $activeProduct->id,
        'product_name' => $activeProduct->name,
        'unit_cost' => 12000.00,
        'unit_price' => 14000.00,
        'quantity' => 1,
        'subtotal' => 14000.00,
    ]);

    $response = $this->actingAs($this->user)->get(route('inventory.dead_capital', ['days' => 60]));

    $response->assertOk();
    $response->assertSee('Dead Capital Analyzer');
    $response->assertSee($stagnantProduct->name);
    // Locked capital should be 4 * 35000 = 140,000
    $response->assertSee('140,000.00');
    // Active product should NOT appear in dead capital list
    $response->assertDontSee($activeProduct->name);
});

test('can create a stock audit session and initialize audit items', function () {
    $product1 = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Corsair Vengeance 8GB DDR4',
        'code' => 'RAM-' . rand(1000, 9999),
        'cost_price' => 2200.00,
        'selling_price' => 2800.00,
        'stock_quantity' => 15,
        'status' => true,
    ]);

    $response = $this->actingAs($this->user)->post(route('stock_audit.store'), [
        'category_id' => $this->category->id,
        'notes' => 'Weekly RAM department physical audit',
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('stock_audits', [
        'category_id' => $this->category->id,
        'user_id' => $this->user->id,
        'status' => 'draft',
    ]);

    $audit = StockAudit::where('category_id', $this->category->id)->latest()->first();

    $this->assertDatabaseHas('stock_audit_items', [
        'stock_audit_id' => $audit->id,
        'product_id' => $product1->id,
        'system_quantity' => 15.00,
    ]);
});

test('can update physical counts and compute variances in audit sheet', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'SanDisk 128GB Flash Drive',
        'code' => 'USB-' . rand(1000, 9999),
        'cost_price' => 800.00,
        'selling_price' => 1100.00,
        'stock_quantity' => 20,
        'status' => true,
    ]);

    $audit = StockAudit::create([
        'audit_no' => 'AUD-' . rand(1000, 9999),
        'user_id' => $this->user->id,
        'status' => 'draft',
    ]);

    $item = StockAuditItem::create([
        'stock_audit_id' => $audit->id,
        'product_id' => $product->id,
        'system_quantity' => 20,
        'physical_quantity' => 20,
        'variance_quantity' => 0,
        'unit_cost' => 800.00,
        'variance_cost' => 0,
    ]);

    // Storekeeper counts 18 (-2 shortage)
    $response = $this->actingAs($this->user)->put(route('stock_audit.update', $audit), [
        'items' => [
            [
                'id' => $item->id,
                'physical_quantity' => 18,
                'reason' => 'theft_shrinkage',
                'notes' => 'Packaging found empty behind shelf',
            ],
        ],
    ]);

    $response->assertRedirect(route('stock_audit.count', $audit));

    $item->refresh();
    expect((float) $item->physical_quantity)->toEqual(18.00);
    expect((float) $item->variance_quantity)->toEqual(-2.00);
    expect((float) $item->variance_cost)->toEqual(-1600.00);
    expect($item->reason)->toBe('theft_shrinkage');

    $audit->refresh();
    expect($audit->shortage_count)->toEqual(1);
    expect((float) $audit->total_variance_cost)->toEqual(-1600.00);
});

test('reconciling stock audit updates actual product stock quantities', function () {
    $productSurplus = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Logitech G102 Mouse',
        'code' => 'MOU-' . rand(1000, 9999),
        'cost_price' => 1400.00,
        'selling_price' => 1900.00,
        'stock_quantity' => 5, // system has 5
        'status' => true,
    ]);

    $productShortage = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Fantech Mechanical Keyboard',
        'code' => 'KBD-' . rand(1000, 9999),
        'cost_price' => 2500.00,
        'selling_price' => 3200.00,
        'stock_quantity' => 10, // system has 10
        'status' => true,
    ]);

    $audit = StockAudit::create([
        'audit_no' => 'AUD-' . rand(1000, 9999),
        'user_id' => $this->user->id,
        'status' => 'draft',
    ]);

    StockAuditItem::create([
        'stock_audit_id' => $audit->id,
        'product_id' => $productSurplus->id,
        'system_quantity' => 5,
        'physical_quantity' => 7, // +2 surplus
        'variance_quantity' => 2,
        'unit_cost' => 1400.00,
        'variance_cost' => 2800.00,
    ]);

    StockAuditItem::create([
        'stock_audit_id' => $audit->id,
        'product_id' => $productShortage->id,
        'system_quantity' => 10,
        'physical_quantity' => 8, // -2 shortage
        'variance_quantity' => -2,
        'unit_cost' => 2500.00,
        'variance_cost' => -5000.00,
    ]);

    $response = $this->actingAs($this->user)->post(route('stock_audit.reconcile', $audit));

    $response->assertRedirect(route('stock_audit.show', $audit));

    // Verify audit is marked reconciled
    $audit->refresh();
    expect($audit->status)->toBe('reconciled');
    expect($audit->reconciled_at)->not->toBeNull();
    expect($audit->reconciled_by)->toEqual($this->user->id);

    // Verify product stock was overwritten to match physical counts
    expect((float) $productSurplus->fresh()->stock_quantity)->toEqual(7.00);
    expect((float) $productShortage->fresh()->stock_quantity)->toEqual(8.00);
});

test('bulk price modifier preview calculates correct percentage increase and rounding', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Seagate 2TB Barracuda HDD',
        'code' => 'HDD-' . rand(1000, 9999),
        'cost_price' => 5000.00,
        'selling_price' => 6000.00,
        'stock_quantity' => 5,
        'status' => true,
    ]);

    $response = $this->actingAs($this->user)->postJson(route('inventory.bulk_price.preview'), [
        'category_id' => $this->category->id,
        'action_type' => 'percentage_increase',
        'value' => 10,
        'rounding' => 'integer',
    ]);

    $response->assertOk()
        ->assertJsonPath('total_affected', 1)
        ->assertJsonPath('preview.0.id', $product->id)
        ->assertJsonPath('preview.0.current_price', 6000)
        ->assertJsonPath('preview.0.new_price', 6600)
        ->assertJsonPath('preview.0.difference', 600);
});

test('can execute bulk price update across entire category', function () {
    $product1 = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Thermaltake 600W Power Supply',
        'code' => 'PSU-' . rand(1000, 9999),
        'cost_price' => 4000.00,
        'selling_price' => 5000.00,
        'stock_quantity' => 8,
        'status' => true,
    ]);

    $product2 = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Deepcool AG400 CPU Cooler',
        'code' => 'CLR-' . rand(1000, 9999),
        'cost_price' => 2000.00,
        'selling_price' => 2500.00,
        'stock_quantity' => 12,
        'status' => true,
    ]);

    // Apply +5% increase
    $response = $this->actingAs($this->user)->post(route('inventory.bulk_price.update'), [
        'category_id' => $this->category->id,
        'action_type' => 'percentage_increase',
        'value' => 5,
        'rounding' => 'integer',
        'notes' => 'USD rate adjustment',
    ]);

    $response->assertRedirect(route('inventory.bulk_price'));

    // 5000 * 1.05 = 5250
    expect((float) $product1->fresh()->selling_price)->toEqual(5250.00);
    // 2500 * 1.05 = 2625
    expect((float) $product2->fresh()->selling_price)->toEqual(2625.00);
});

test('bulk price target margin sets selling price based on cost price plus margin', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Antec NX292 RGB Casing',
        'code' => 'CAS-' . rand(1000, 9999),
        'cost_price' => 3000.00,
        'selling_price' => 3300.00,
        'stock_quantity' => 6,
        'status' => true,
    ]);

    // Set target margin to 25% (Cost 3000 * 1.25 = 3750)
    $response = $this->actingAs($this->user)->post(route('inventory.bulk_price.update'), [
        'category_id' => $this->category->id,
        'action_type' => 'target_margin',
        'value' => 25,
        'rounding' => 'integer',
    ]);

    $response->assertRedirect();

    expect((float) $product->fresh()->selling_price)->toEqual(3750.00);
});

