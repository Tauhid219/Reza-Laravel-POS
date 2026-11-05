<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarrantyClaim;

beforeEach(function () {
    $this->user = User::where('email', 'admin@gmail.com')->first() ?? User::factory()->create();
    $this->unit = Unit::first() ?? Unit::create(['name' => 'Piece', 'short_name' => 'pc']);
    $this->category = Category::first() ?? Category::create(['name' => 'Hardware', 'slug' => 'hardware']);
    $this->supplier = Supplier::first() ?? Supplier::create([
        'name' => 'Smart Technologies BD Ltd',
        'phone' => '01711002233',
        'status' => true,
    ]);
});

test('authenticated user can view warranty claims index with metrics', function () {
    $response = $this->actingAs($this->user)->get(route('warranty.index'));

    $response->assertOk();
    $response->assertSee('Warranty & RMA Claims Management');
    $response->assertSee('Total Claims');
    $response->assertSee('Look It Up');
});

test('look it up verifies valid warranty status and days remaining for in-warranty serial', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Gigabyte B760M Motherboard',
        'code' => 'MB-' . rand(1000, 9999),
        'cost_price' => 14000.00,
        'selling_price' => 16500.00,
        'stock_quantity' => 0,
        'is_serial_tracked' => true,
        'warranty_months' => 36,
        'status' => true,
    ]);

    $sn = 'SN-MB-' . rand(100000, 999999);
    $serial = ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'sold',
        'sold_at' => now()->subMonths(6),
        'warranty_months' => 36,
        'warranty_expires_at' => now()->addMonths(30),
    ]);

    $response = $this->actingAs($this->user)->get(route('warranty.lookup', ['query' => $sn]));

    $response->assertOk();
    $response->assertSee($sn);
    $response->assertSee('Under Active Warranty');
    $response->assertSee('Initiate Warranty Claim');
});

test('look it up surfaces expired status for out-of-warranty hardware', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Corsair 650W PSU',
        'code' => 'PSU-' . rand(1000, 9999),
        'cost_price' => 5000.00,
        'selling_price' => 6200.00,
        'stock_quantity' => 0,
        'is_serial_tracked' => true,
        'warranty_months' => 12,
        'status' => true,
    ]);

    $sn = 'SN-PSU-' . rand(100000, 999999);
    $serial = ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'sold',
        'sold_at' => now()->subMonths(14),
        'warranty_months' => 12,
        'warranty_expires_at' => now()->subMonths(2),
    ]);

    $response = $this->actingAs($this->user)->get(route('warranty.lookup', ['query' => $sn]));

    $response->assertOk();
    $response->assertSee($sn);
    $response->assertSee('Warranty Expired');
});

test('can create a warranty intake claim and transition serial status to rma', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'ViewSonic 24-inch IPS Monitor',
        'code' => 'MON-' . rand(1000, 9999),
        'cost_price' => 13000.00,
        'selling_price' => 15500.00,
        'stock_quantity' => 0,
        'is_serial_tracked' => true,
        'warranty_months' => 36,
        'status' => true,
    ]);

    $sn = 'SN-MON-' . rand(100000, 999999);
    $serial = ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'sold',
        'warranty_months' => 36,
        'warranty_expires_at' => now()->addMonths(24),
    ]);

    $response = $this->actingAs($this->user)->post(route('warranty.store'), [
        'product_id' => $product->id,
        'serial_number' => $sn,
        'customer_name' => 'Rakibul Islam',
        'customer_phone' => '01911223344',
        'problem_description' => 'Vertical green line appearing on screen after 15 mins use.',
        'physical_condition' => 'Clean condition, original stand attached, seal intact',
        'accessories_included' => 'Power adapter and HDMI cable',
        'supplier_id' => $this->supplier->id,
    ]);

    $response->assertRedirect();

    // Verify claim record created
    $this->assertDatabaseHas('warranty_claims', [
        'product_id' => $product->id,
        'serial_number' => $sn,
        'customer_name' => 'Rakibul Islam',
        'customer_phone' => '01911223344',
        'status' => 'received_in_store',
        'received_by' => $this->user->id,
    ]);

    // Verify serial status transitioned to rma
    expect($serial->fresh()->status)->toBe('rma');
});

test('can dispatch claim to supplier with vendor challan number', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Zotac RTX 3060 Twin Edge',
        'code' => 'GPU-' . rand(1000, 9999),
        'cost_price' => 32000.00,
        'selling_price' => 36000.00,
        'stock_quantity' => 0,
        'status' => true,
    ]);

    $claim = WarrantyClaim::create([
        'claim_no' => 'RMA-TEST-' . rand(1000, 9999),
        'product_id' => $product->id,
        'serial_number' => 'GPU-SN-' . rand(10000, 99999),
        'customer_name' => 'Fahad Hossain',
        'customer_phone' => '01722334455',
        'problem_description' => 'Artifacts on 3D gaming and black screen crash',
        'status' => 'received_in_store',
        'received_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->post(route('warranty.send_to_supplier', $claim), [
        'supplier_id' => $this->supplier->id,
        'supplier_challan_no' => 'CH-SMART-9842',
        'notes' => 'Dispatched via Smart Tech service courier pickup',
    ]);

    $response->assertRedirect(route('warranty.show', $claim));

    $claim->refresh();
    expect($claim->status)->toBe('sent_to_supplier');
    expect($claim->supplier_id)->toEqual($this->supplier->id);
    expect($claim->supplier_challan_no)->toBe('CH-SMART-9842');
    expect($claim->sent_to_supplier_at)->not->toBeNull();
});

test('can receive serviced unit from supplier with replacement serial number', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Western Digital 1TB Blue SSD',
        'code' => 'SSD-' . rand(1000, 9999),
        'cost_price' => 7000.00,
        'selling_price' => 8500.00,
        'stock_quantity' => 0,
        'is_serial_tracked' => true,
        'warranty_months' => 36,
        'status' => true,
    ]);

    $oldSn = 'WD-OLD-' . rand(10000, 99999);
    $newSn = 'WD-NEW-' . rand(10000, 99999);

    $claim = WarrantyClaim::create([
        'claim_no' => 'RMA-TEST-' . rand(1000, 9999),
        'product_id' => $product->id,
        'serial_number' => $oldSn,
        'customer_name' => 'Tariq Anam',
        'customer_phone' => '01833445566',
        'problem_description' => 'Drive not detected in BIOS / dead SSD',
        'status' => 'sent_to_supplier',
        'supplier_id' => $this->supplier->id,
        'sent_to_supplier_at' => now()->subDays(5),
        'received_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->post(route('warranty.receive_from_supplier', $claim), [
        'resolution_type' => 'replaced',
        'new_serial_number' => $newSn,
        'resolution_notes' => 'Replaced with fresh brand new unit by WD authorized service center',
    ]);

    $response->assertRedirect(route('warranty.show', $claim));

    $claim->refresh();
    expect($claim->status)->toBe('ready_for_delivery');
    expect($claim->resolution_type)->toBe('replaced');
    expect($claim->new_serial_number)->toBe($newSn);
    expect($claim->received_from_supplier_at)->not->toBeNull();

    // Verify new ProductSerial created
    $this->assertDatabaseHas('product_serials', [
        'product_id' => $product->id,
        'serial_number' => $newSn,
        'status' => 'rma',
    ]);
});

test('can deliver resolved claim to customer and close ticket', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'TP-Link Archer AX73 Router',
        'code' => 'RTR-' . rand(1000, 9999),
        'cost_price' => 8000.00,
        'selling_price' => 9500.00,
        'stock_quantity' => 0,
        'status' => true,
    ]);

    $sn = 'TP-SN-' . rand(10000, 99999);
    $serial = ProductSerial::create([
        'product_id' => $product->id,
        'serial_number' => $sn,
        'status' => 'rma',
        'warranty_months' => 24,
    ]);

    $claim = WarrantyClaim::create([
        'claim_no' => 'RMA-TEST-' . rand(1000, 9999),
        'product_id' => $product->id,
        'product_serial_id' => $serial->id,
        'serial_number' => $sn,
        'customer_name' => 'Nazmul Huda',
        'customer_phone' => '01511223344',
        'problem_description' => 'Frequent 5GHz Wi-Fi disconnections',
        'status' => 'ready_for_delivery',
        'resolution_type' => 'repaired',
        'received_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->post(route('warranty.deliver', $claim), [
        'notes' => 'Tested working with customer smartphone, hand delivered',
    ]);

    $response->assertRedirect(route('warranty.show', $claim));

    $claim->refresh();
    expect($claim->status)->toBe('delivered_to_customer');
    expect($claim->delivered_at)->not->toBeNull();
    expect($claim->delivered_by)->toEqual($this->user->id);

    // Verify serial status restored to sold
    expect($serial->fresh()->status)->toBe('sold');
});

test('can print 80mm claim slip with barcode', function () {
    $product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Logitech MX Master 3S Mouse',
        'code' => 'LOGI-' . rand(1000, 9999),
        'cost_price' => 9000.00,
        'selling_price' => 11000.00,
        'stock_quantity' => 0,
        'status' => true,
    ]);

    $claim = WarrantyClaim::create([
        'claim_no' => 'RMA-SLIP-' . rand(1000, 9999),
        'product_id' => $product->id,
        'serial_number' => 'LOGI-SN-' . rand(10000, 99999),
        'customer_name' => 'Saiful Islam',
        'customer_phone' => '01799887766',
        'problem_description' => 'Scroll wheel sensor erratic jumping',
        'status' => 'received_in_store',
        'received_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->get(route('warranty.slip', $claim));

    $response->assertOk();
    $response->assertSee($claim->claim_no);
    $response->assertSee('WARRANTY INTAKE SLIP');
    $response->assertSee('Saiful Islam');
});

test('can view items with suppliers page', function () {
    $response = $this->actingAs($this->user)->get(route('warranty.suppliers'));

    $response->assertOk();
    $response->assertSee('With Suppliers');
});

