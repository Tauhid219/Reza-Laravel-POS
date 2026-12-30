<?php

use App\Models\CashRegister;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CashLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** A user with a seeded role, signed in, with an open drawer unless told otherwise. */
function signIn(string $role = 'Admin', bool $register = true): User
{
    $user = User::factory()->role($role)->create();
    test()->actingAs($user);
    if ($register) {
        openDrawer($user);
    }

    return $user;
}

function openDrawer(User $user): CashRegister
{
    return CashRegister::create(['user_id' => $user->id, 'opened_at' => now(), 'cash_in_hand' => 1000, 'status' => 'open']);
}

function makeProduct(array $attributes = []): Product
{
    static $n = 0;
    $category = Category::firstOrCreate(['slug' => 'test-goods'], ['name' => 'Test Goods', 'status' => true]);

    return Product::create($attributes + [
        'category_id' => $category->id, 'name' => 'Item '.++$n, 'code' => 'T-'.$n, 'cost_price' => 60, 'selling_price' => 100,
        'stock_quantity' => 10, 'status' => true,
    ]);
}

function makeCustomer(array $attributes = []): Customer
{
    return Customer::create($attributes + ['name' => 'Karim', 'is_walk_in' => false, 'status' => true, 'can_buy_on_due' => true, 'credit_limit' => 100000, 'total_due' => 0]);
}

function walkIn(): Customer
{
    return Customer::firstOrCreate(['is_walk_in' => true], ['name' => 'Walk-in Customer', 'status' => true, 'total_due' => 0]);
}

/** Posts a sale of one product; $extra overrides any field. */
function sell(Product $product, float $quantity = 1, array $extra = []): TestResponse
{
    $total = $product->selling_price * $quantity;

    return test()->postJson(route('pos.checkout'), $extra + [
        'customer_id' => walkIn()->id,
        'items' => [['product_id' => $product->id, 'quantity' => $quantity, 'price' => $product->selling_price]],
        'total_amount' => $total, 'paid_amount' => $total, 'payment_type' => 'cash',
    ]);
}

function lastOrder(): Order
{
    return Order::latest('id')->firstOrFail();
}

function drawerCash(): float
{
    $ledger = app(CashLedger::class);

    return $ledger->drawerSummary($ledger->requireRegister())['expected'];
}
