<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->user = User::where('email', 'admin@gmail.com')->first() ?? User::factory()->create();
    openDrawer($this->user);
    $this->unit = Unit::first() ?? Unit::create(['name' => 'Piece', 'short_name' => 'pc']);
    $this->category = Category::first() ?? Category::create(['name' => 'Electronics', 'slug' => 'electronics']);

    $this->product = Product::create([
        'category_id' => $this->category->id,
        'unit_id' => $this->unit->id,
        'name' => 'Kingston 16GB DDR4 RAM',
        'code' => 'RAM-'.rand(1000, 9999),
        'cost_price' => 3000.00,
        'selling_price' => 3800.00,
        'stock_quantity' => 20,
        'status' => true,
    ]);
});

test('can create customer with company, bin, nid, credit permission and limit', function () {
    $response = $this->actingAs($this->user)->post(route('customers.store'), [
        'name' => 'Tanvir Ahmed',
        'company_name' => 'Tanvir Computing Ltd',
        'phone' => '01700112233',
        'email' => 'tanvir@computing.com',
        'bin_vat_no' => '009876543-0101',
        'nid_no' => '1991234567890',
        'address' => 'IDB Bhaban, 3rd Floor, Dhaka',
        'can_buy_on_due' => '1',
        'credit_limit' => 50000.00,
    ]);

    $response->assertRedirect(route('customers.index'));

    $this->assertDatabaseHas('customers', [
        'name' => 'Tanvir Ahmed',
        'company_name' => 'Tanvir Computing Ltd',
        'phone' => '01700112233',
        'bin_vat_no' => '009876543-0101',
        'can_buy_on_due' => true,
        'credit_limit' => 50000.00,
    ]);
});

test('pos checkout rejects credit sale for walk-in customer', function () {
    $walkInCustomer = Customer::firstOrCreate(
        ['is_walk_in' => true],
        ['name' => 'Walk-in Customer', 'phone' => '00000000000', 'total_due' => 0]
    );

    $payload = [
        'customer_id' => $walkInCustomer->id,
        'items' => [
            [
                'product_id' => $this->product->id,
                'quantity' => 1,
                'price' => 3800.00,
                'discount' => 0,
            ]
        ],
        'subtotal' => 3800.00,
        'total_amount' => 3800.00,
        'paid_amount' => 1000.00, // 2800 due
        'payment_type' => 'credit',
    ];

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), $payload);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['customer_id']);
});

test('pos checkout rejects credit sale when customer does not have can_buy_on_due permission', function () {
    $blockedCustomer = Customer::create([
        'name' => 'No Credit Customer',
        'phone' => '01655443322',
        'total_due' => 0.00,
        'can_buy_on_due' => false, // Due blocked
        'credit_limit' => 0.00,
        'is_walk_in' => false,
    ]);

    $payload = [
        'customer_id' => $blockedCustomer->id,
        'items' => [
            [
                'product_id' => $this->product->id,
                'quantity' => 1,
                'price' => 3800.00,
                'discount' => 0,
            ]
        ],
        'subtotal' => 3800.00,
        'total_amount' => 3800.00,
        'paid_amount' => 0.00, // Full due
        'payment_type' => 'credit',
    ];

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), $payload);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['customer_id']);
});

test('pos checkout rejects credit sale when credit limit is exceeded', function () {
    $limitedCustomer = Customer::create([
        'name' => 'Limited Credit Customer',
        'phone' => '01988776655',
        'total_due' => 4000.00, // already owes 4000
        'can_buy_on_due' => true,
        'credit_limit' => 5000.00, // Limit is 5000, only 1000 remaining
        'is_walk_in' => false,
    ]);

    $payload = [
        'customer_id' => $limitedCustomer->id,
        'items' => [
            [
                'product_id' => $this->product->id,
                'quantity' => 1,
                'price' => 3800.00,
                'discount' => 0,
            ]
        ],
        'subtotal' => 3800.00,
        'total_amount' => 3800.00,
        'paid_amount' => 1800.00, // 2000 due, but only 1000 available
        'payment_type' => 'credit',
    ];

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), $payload);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['paid_amount']);
});

test('pos checkout succeeds with credit sale within credit limit and saves corporate attention metadata', function () {
    $approvedCustomer = Customer::create([
        'name' => 'VIP Corporate Customer',
        'company_name' => 'Apex Systems International',
        'phone' => '01755667788',
        'bin_vat_no' => '001239876-0101',
        'total_due' => 1000.00,
        'can_buy_on_due' => true,
        'credit_limit' => 20000.00,
        'is_walk_in' => false,
    ]);

    $payload = [
        'customer_id' => $approvedCustomer->id,
        'items' => [
            [
                'product_id' => $this->product->id,
                'quantity' => 2,
                'price' => 3800.00,
                'discount' => 0,
            ]
        ],
        'subtotal' => 7600.00,
        'total_amount' => 7600.00,
        'paid_amount' => 3600.00, // 4000 due
        'payment_type' => 'credit',
        'attention_to' => 'Head of Procurement',
        'customer_bin' => '001239876-0101',
        'note' => 'Approved 30-day corporate credit term',
    ];

    $response = $this->actingAs($this->user)->postJson(route('pos.checkout'), $payload);

    $response->assertStatus(201);
    $response->assertJson(['success' => true]);

    $orderId = $response->json('order_id');
    $order = Order::find($orderId);

    expect($order)->not->toBeNull();
    expect($order->attention_to)->toEqual('Head of Procurement');
    expect($order->customer_bin)->toEqual('001239876-0101');
    expect((float) $order->due_amount)->toEqual(4000.00);

    // Verify customer total_due incremented: 1000 + 4000 = 5000
    $approvedCustomer->refresh();
    expect((float) $approvedCustomer->total_due)->toEqual(5000.00);

    // Verify invoice displays corporate info
    $invoiceResponse = $this->actingAs($this->user)->get(route('orders.invoice', $order));
    $invoiceResponse->assertStatus(200);
    $invoiceResponse->assertSee('Head of Procurement');
    $invoiceResponse->assertSee('Apex Systems International');
    $invoiceResponse->assertSee('001239876-0101');
});

