<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->user = User::where('email', 'admin@gmail.com')->first() ?? User::factory()->create();
    openDrawer($this->user);
    $this->unit = Unit::first() ?? Unit::create(['name' => 'Piece', 'short_name' => 'pc']);
    $this->category = Category::first() ?? Category::create(['name' => 'Laptops', 'slug' => 'laptops']);
    $this->supplier = Supplier::first() ?? Supplier::create([
        'name' => 'Global Brand Pvt Ltd',
        'phone' => '01711223344',
        'status' => true,
    ]);
});

test('can create a product with serial tracking and warranty period', function () {
    $code = 'LP-' . rand(10000, 99999);
    $response = $this->actingAs($this->user)->post(route('products.store'), [
        'name' => 'Asus Vivobook 15 Core i5',
        'code' => $code,
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'cost_price' => 60000.00,
        'selling_price' => 68000.00,
        'stock_quantity' => 0,
        'alert_quantity' => 2,
        'is_serial_tracked' => '1',
        'warranty_months' => 24,
        'status' => '1',
    ]);

    $response->assertRedirect(route('products.index'));

    $this->assertDatabaseHas('products', [
        'name' => 'Asus Vivobook 15 Core i5',
        'code' => $code,
        'is_serial_tracked' => true,
        'warranty_months' => 24,
    ]);
});

test('inward purchase creates product serial records with in_stock status', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Dell Latitude 3520',
        'code' => 'DELL-' . rand(1000, 9999),
        'cost_price' => 50000.00,
        'selling_price' => 58000.00,
        'stock_quantity' => 0,
        'alert_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 12,
        'status' => true,
    ]);

    $sn1 = 'SN-DELL-' . rand(1000, 9999);
    $sn2 = 'SN-DELL-' . rand(1000, 9999);

    $response = $this->actingAs($this->user)->post(route('purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => now()->toDateString(),
        'paid_amount' => 100000.00,
        'items' => [
            [
                'product_id' => $product->id,
                'cost_price' => 50000.00,
                'quantity' => 2,
                'serials' => "{$sn1}\n{$sn2}",
            ],
        ],
    ]);

    $response->assertRedirect();

    // Verify stock incremented to 2
    expect($product->fresh()->stock_quantity)->toEqual(2);

    // Verify ProductSerial records created in_stock
    $this->assertDatabaseHas('product_serials', [
        'product_id' => $product->id,
        'serial_number' => $sn1,
        'status' => 'in_stock',
        'warranty_months' => 12,
    ]);

    $this->assertDatabaseHas('product_serials', [
        'product_id' => $product->id,
        'serial_number' => $sn2,
        'status' => 'in_stock',
        'warranty_months' => 12,
    ]);
});

test('inward purchase rejects when serial count does not match quantity', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'HP ProBook 450 G9',
        'code' => 'HP-' . rand(1000, 9999),
        'cost_price' => 70000.00,
        'selling_price' => 78000.00,
        'stock_quantity' => 0,
        'alert_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 24,
        'status' => true,
    ]);

    // Quantity is 2, but only 1 serial is entered
    $response = $this->actingAs($this->user)->post(route('purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => now()->toDateString(),
        'paid_amount' => 140000.00,
        'items' => [
            [
                'product_id' => $product->id,
                'cost_price' => 70000.00,
                'quantity' => 2,
                'serials' => 'HP-SINGLE-SN',
            ],
        ],
    ]);

    $response->assertSessionHasErrors('items');
    expect($product->fresh()->stock_quantity)->toEqual(0);
});

test('can retrieve in-stock serial numbers via JSON API', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Lenovo ThinkPad E14',
        'code' => 'THINK-' . rand(1000, 9999),
        'cost_price' => 65000.00,
        'selling_price' => 74000.00,
        'stock_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 36,
        'status' => true,
    ]);

    $sn = 'TP-' . rand(100000, 999999);
    ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'in_stock',
        'warranty_months' => 36,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('products.serials', $product));

    $response->assertOk()
        ->assertJsonPath('product_id', $product->id)
        ->assertJsonPath('is_serial_tracked', true)
        ->assertJsonPath('warranty_months', 36)
        ->assertJsonCount(1, 'serials')
        ->assertJsonPath('serials.0.serial_number', $sn);
});

test('pos live search returns product when searching by unique serial number', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Acer Swift Go 14',
        'code' => 'ACER-' . rand(1000, 9999),
        'cost_price' => 55000.00,
        'selling_price' => 62000.00,
        'stock_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 12,
        'status' => true,
    ]);

    $sn = 'SWIFT-' . rand(10000, 99999);
    ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'in_stock',
        'warranty_months' => 12,
    ]);

    $response = $this->actingAs($this->user)->getJson(route('pos.search', ['query' => $sn]));

    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $product->id)
        ->assertJsonPath('0.matched_serial', $sn);
});

test('pos checkout sells serial-tracked product and marks serial as sold with warranty date', function () {
    $customer = Customer::create([
        'name' => 'Mahmudul Hasan',
        'phone' => '01899887766',
        'can_buy_on_due' => false,
        'total_due' => 0,
    ]);

    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Gigabyte RTX 4060 GPU',
        'code' => 'GPU-' . rand(1000, 9999),
        'cost_price' => 38000.00,
        'selling_price' => 44000.00,
        'stock_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 36,
        'status' => true,
    ]);

    $sn = 'SN-GPU-' . rand(100000, 999999);
    $serialRecord = ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'in_stock',
        'warranty_months' => 36,
    ]);

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), [
        'customer_id' => $customer->id,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 44000.00,
                'serial_number' => $sn,
            ],
        ],
        'subtotal' => 44000.00,
        'total_amount' => 44000.00,
        'paid_amount' => 44000.00,
        'payment_type' => 'cash',
        'payments' => [
            ['method' => 'cash', 'amount' => 44000.00],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true);

    // Verify product stock decremented
    expect($product->fresh()->stock_quantity)->toEqual(0);

    // Verify serial status is sold with warranty calculation
    $serialRecord->refresh();
    expect($serialRecord->status)->toBe('sold');
    expect($serialRecord->order_id)->not->toBeNull();
    expect($serialRecord->order_item_id)->not->toBeNull();
    expect($serialRecord->warranty_expires_at)->not->toBeNull();

    // Verify order item has the serial recorded
    $this->assertDatabaseHas('order_items', [
        'product_id' => $product->id,
        'serial_number' => $sn,
        'product_serial_id' => $serialRecord->id,
    ]);
});

test('pos checkout rejects sale if serial number is missing for serial-tracked product', function () {
    $customer = Customer::create([
        'name' => 'Fahim Shakil',
        'phone' => '01811223344',
        'can_buy_on_due' => false,
        'total_due' => 0,
    ]);

    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Apple MacBook Air M2',
        'code' => 'MAC-' . rand(1000, 9999),
        'cost_price' => 115000.00,
        'selling_price' => 128000.00,
        'stock_quantity' => 5,
        'is_serial_tracked' => true,
        'warranty_months' => 12,
        'status' => true,
    ]);

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), [
        'customer_id' => $customer->id,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 128000.00,
                // Missing serial_number
            ],
        ],
        'subtotal' => 128000.00,
        'total_amount' => 128000.00,
        'paid_amount' => 128000.00,
        'payment_type' => 'cash',
        'payments' => [
            ['method' => 'cash', 'amount' => 128000.00],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('items');
});

test('pos checkout rejects already sold serial number', function () {
    $customer = Customer::create([
        'name' => 'Robin Hood',
        'phone' => '01799881122',
        'can_buy_on_due' => false,
        'total_due' => 0,
    ]);

    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Samsung 980 Pro 1TB NVMe',
        'code' => 'SSD-' . rand(1000, 9999),
        'cost_price' => 12000.00,
        'selling_price' => 14500.00,
        'stock_quantity' => 1,
        'is_serial_tracked' => true,
        'warranty_months' => 60,
        'status' => true,
    ]);

    $sn = 'SSD-SOLD-' . rand(10000, 99999);
    ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'sold', // already sold!
        'warranty_months' => 60,
    ]);

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), [
        'customer_id' => $customer->id,
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => 14500.00,
                'serial_number' => $sn,
            ],
        ],
        'subtotal' => 14500.00,
        'total_amount' => 14500.00,
        'paid_amount' => 14500.00,
        'payment_type' => 'cash',
        'payments' => [
            ['method' => 'cash', 'amount' => 14500.00],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('items');
});
