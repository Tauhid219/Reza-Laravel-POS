<?php

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Unit;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Services\BackupService;
use Database\Seeders\ShopSetupSeeder;
use Illuminate\Support\Facades\Route;

/** Every page without a record in its address. */
function plainPages(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => in_array('GET', $r->methods()) && ! str_contains($r->uri(), '{') && in_array('auth', $r->gatherMiddleware()) && $r->getName())
        ->map->getName()->reject(fn ($n) => preg_match('/verification|password|tally/', $n))->values()->all();
}

test('every page opens for the administrator', function () {
    signIn();
    sell(makeProduct(), 1);
    foreach (plainPages() as $page) {
        $this->get(route($page))->assertOk();
    }
});

test('each role only reaches its own pages', function (string $role, array $allowed) {
    signIn($role);
    $open = array_values(array_filter(plainPages(), fn ($page) => $this->get(route($page))->status() === 200));

    expect($open)->toEqualCanonicalizing($allowed);
})->with([
    'cashier' => ['Cashier', ['dashboard', 'profile.edit', 'customers.index', 'cash_register.index', 'pos.index', 'pos.search', 'orders.due', 'orders.index',
        'warranty.index', 'warranty.lookup', 'warranty.create', 'warranty.suppliers']],
    'manager' => ['Manager', ['dashboard', 'profile.edit', 'customers.index', 'cash_register.index', 'pos.index', 'pos.search', 'orders.due', 'orders.index',
        'warranty.index', 'warranty.lookup', 'warranty.create', 'warranty.suppliers', 'categories.index', 'units.index', 'brands.index', 'products.barcode',
        'products.index', 'products.create', 'stock_audit.index', 'stock_audit.create', 'inventory.movements', 'inventory.dead_capital', 'inventory.bulk_price',
        'suppliers.index', 'purchases.index', 'purchases.create', 'customers.ledger', 'cash_register.history', 'expenses.index',
        'reports.sales', 'reports.profit_loss', 'reports.stock', 'reports.customer_due']],
]);

test('a cashier cannot change things by posting directly', function () {
    $product = makeProduct();
    $customer = makeCustomer();
    signIn('Cashier');

    $this->delete(route('products.destroy', $product))->assertForbidden();
    $this->post(route('inventory.bulk_price.update'), [])->assertForbidden();
    $this->post(route('purchases.store'), [])->assertForbidden();
    $this->post(route('customers.collect_due', $customer), ['amount' => 1, 'payment_method' => 'cash'])->assertForbidden();
    $this->put(route('customers.update', $customer), [])->assertForbidden();
    $this->post(route('settings.update'), [])->assertForbidden();
    $this->post(route('backups.store'))->assertForbidden();

    $this->postJson(route('customers.store'), ['name' => 'Friend', 'can_buy_on_due' => 1, 'credit_limit' => 99999])->assertCreated();
    expect(Customer::where('name', 'Friend')->first()->can_buy_on_due)->toBeFalse();
});

test('inactive staff cannot sign in and are signed out at once', function () {
    $user = User::factory()->role('Cashier')->create(['status' => false]);
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($user)->get(route('pos.index'))->assertRedirect(route('login'));
});

test('the last active administrator cannot be switched off', function () {
    $admin = signIn();
    User::role('Admin')->whereKeyNot($admin->id)->update(['status' => false]);

    $this->put(route('users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role' => 'Admin', 'status' => 'inactive']);

    expect($admin->fresh()->status)->toBeTrue();
});

test('changes to products are written to the activity log', function () {
    $user = signIn();
    $product = makeProduct();
    $product->update(['selling_price' => 120]);

    $log = ActivityLog::where('subject_type', $product->getMorphClass())->where('subject_id', $product->id)->latest('id')->first();
    expect($log->user_id)->toBe($user->id)->and(json_encode($log->toArray()))->toContain('120');
});

test('brands can be managed and filter products', function () {
    signIn();
    $this->post(route('brands.store'), ['name' => 'Walton'])->assertSessionHas('success');
    $brand = Brand::first();
    makeProduct(['name' => 'Walton Fridge', 'brand_id' => $brand->id]);
    makeProduct(['name' => 'Other Fan']);

    $this->get(route('products.index', ['brand_id' => $brand->id]))->assertSee('Walton Fridge')->assertDontSee('Other Fan');
});

test('reports download as spreadsheets that cannot run formulas', function () {
    signIn();
    makeProduct(['name' => '=1+1']);
    $csv = $this->get(route('reports.stock', ['export' => 'csv']))->assertOk()->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")->toContain("'=1+1");
    foreach (['reports.sales', 'reports.customer_due', 'expenses.index'] as $report) {
        $this->get(route($report, ['export' => 'csv']))->assertOk();
    }
});

test('a serial can have only one open warranty claim', function () {
    signIn();
    $product = makeProduct(['is_serial_tracked' => true]);
    ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'W-1', 'status' => 'sold']);
    $claim = ['product_id' => $product->id, 'serial_number' => 'W-1', 'customer_name' => 'A', 'customer_phone' => '1', 'problem_description' => 'Dead'];

    $this->post(route('warranty.store'), $claim)->assertSessionHas('success');
    $this->post(route('warranty.store'), $claim)->assertSessionHasErrors('serial_number');
    expect(WarrantyClaim::count())->toBe(1);
});

test('backup saves a complete compressed dump and guards its download', function () {
    if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
        $this->markTestSkipped('Backups need MySQL / MariaDB.');
    }
    $dir = sys_get_temp_dir().'/pos-backup-test-'.uniqid();
    config(['backup.path' => $dir, 'backup.keep' => 2]);
    signIn();

    $name = app(BackupService::class)->create();
    expect(implode('', gzfile("$dir/$name")))->toContain('CREATE TABLE `orders`')->toContain('Dump completed');
    $this->get(route('backups.download', $name))->assertOk()->assertDownload($name);
    $this->get('/backups/..%2F..%2F.env')->assertNotFound();

    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
});

test('a new shop without sample data can sell on day one', function () {
    $this->seed(ShopSetupSeeder::class);
    signIn();
    $customer = Customer::where('is_walk_in', true)->sole();

    sell(makeProduct(['unit_id' => Unit::firstOrFail()->id]), 1, ['customer_id' => $customer->id])->assertCreated();
    expect(Product::count())->toBe(1);
});
