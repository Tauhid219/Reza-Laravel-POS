<?php

use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryAnalysisController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockAuditController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarrantyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Categories
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);

    // Units
    Route::resource('units', UnitController::class)->except(['create', 'show', 'edit']);

    // Products & Barcodes
    Route::get('/products/barcodes', [ProductController::class, 'printBarcode'])->name('products.barcode');
    Route::get('/products/{product}/serials', [ProductController::class, 'getSerials'])->name('products.serials');
    Route::resource('products', ProductController::class);

    // Stock Auditing & Physical Count
    Route::get('/inventory/audit', [StockAuditController::class, 'index'])->name('stock_audit.index');
    Route::get('/inventory/audit/create', [StockAuditController::class, 'create'])->name('stock_audit.create');
    Route::post('/inventory/audit', [StockAuditController::class, 'store'])->name('stock_audit.store');
    Route::get('/inventory/audit/{audit}', [StockAuditController::class, 'show'])->name('stock_audit.show');
    Route::get('/inventory/audit/{audit}/count', [StockAuditController::class, 'edit'])->name('stock_audit.count');
    Route::put('/inventory/audit/{audit}', [StockAuditController::class, 'update'])->name('stock_audit.update');
    Route::post('/inventory/audit/{audit}/reconcile', [StockAuditController::class, 'reconcile'])->name('stock_audit.reconcile');

    // Dead Capital Analyzer ("Money Sitting on a Shelf")
    Route::get('/inventory/dead-capital', [InventoryAnalysisController::class, 'deadCapital'])->name('inventory.dead_capital');

    // Bulk Price Modifier
    Route::get('/inventory/bulk-price', [InventoryAnalysisController::class, 'bulkPriceIndex'])->name('inventory.bulk_price');
    Route::post('/inventory/bulk-price/preview', [InventoryAnalysisController::class, 'bulkPricePreview'])->name('inventory.bulk_price.preview');
    Route::post('/inventory/bulk-price', [InventoryAnalysisController::class, 'bulkPriceUpdate'])->name('inventory.bulk_price.update');

    // Suppliers
    Route::resource('suppliers', SupplierController::class)->except(['create', 'show', 'edit']);

    // Purchases & Stock Inflow
    Route::resource('purchases', PurchaseController::class)->except(['edit', 'update', 'destroy']);

    // Customers & Due Ledger
    Route::get('/customers/ledger', [CustomerController::class, 'ledger'])->name('customers.ledger');
    Route::post('/customers/{customer}/collect-due', [CustomerController::class, 'collectDue'])->name('customers.collect_due');
    Route::resource('customers', CustomerController::class)->except(['create', 'show', 'edit']);

    // Cash Register & Shifts
    Route::get('/cash-register', [CashRegisterController::class, 'index'])->name('cash_register.index');
    Route::post('/cash-register/open', [CashRegisterController::class, 'open'])->name('cash_register.open');
    Route::post('/cash-register/{cashRegister}/close', [CashRegisterController::class, 'close'])->name('cash_register.close');
    Route::get('/cash-register/history', [CashRegisterController::class, 'history'])->name('cash_register.history');

    // POS Terminal
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    // Sales & Orders Management
    Route::get('/orders/due', [OrderController::class, 'dueOrders'])->name('orders.due');
    Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::resource('orders', OrderController::class)->only(['index', 'show']);

    // Warranty & RMA Management Desk
    Route::get('/warranty', [WarrantyController::class, 'index'])->name('warranty.index');
    Route::get('/warranty/lookup', [WarrantyController::class, 'lookup'])->name('warranty.lookup');
    Route::get('/warranty/create', [WarrantyController::class, 'create'])->name('warranty.create');
    Route::post('/warranty', [WarrantyController::class, 'store'])->name('warranty.store');
    Route::get('/warranty/suppliers', [WarrantyController::class, 'suppliers'])->name('warranty.suppliers');
    Route::get('/warranty/{claim}', [WarrantyController::class, 'show'])->name('warranty.show');
    Route::get('/warranty/{claim}/slip', [WarrantyController::class, 'slip'])->name('warranty.slip');
    Route::post('/warranty/{claim}/send-to-supplier', [WarrantyController::class, 'sendToSupplier'])->name('warranty.send_to_supplier');
    Route::post('/warranty/{claim}/receive-from-supplier', [WarrantyController::class, 'receiveFromSupplier'])->name('warranty.receive_from_supplier');
    Route::post('/warranty/{claim}/deliver', [WarrantyController::class, 'deliverToCustomer'])->name('warranty.deliver');

    // Reports & Analytics
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit_loss');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/customer-due', [ReportController::class, 'customerDue'])->name('reports.customer_due');

    // System Administration & Settings (Admin Only)
    Route::group(['middleware' => ['role:Admin']], function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::resource('users', UserController::class);
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });
});

require __DIR__.'/auth.php';
