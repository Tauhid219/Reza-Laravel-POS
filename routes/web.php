<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HistoryController;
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

    // Categories, Units, Brands
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit'])->middleware('permission:category.manage');
    Route::resource('units', UnitController::class)->except(['create', 'show', 'edit'])->middleware('permission:unit.manage');
    Route::resource('brands', BrandController::class)->except(['create', 'show', 'edit'])->middleware('permission:brand.manage');

    // Products & Barcodes
    Route::get('/products/{product}/serials', [ProductController::class, 'getSerials'])->middleware('permission:pos.access|product.view')->name('products.serials');
    Route::get('/products/barcodes', [ProductController::class, 'printBarcode'])->middleware('permission:product.view')->name('products.barcode');
    Route::resource('products', ProductController::class)->except('show')
        ->middlewareFor('index', 'permission:product.view')
        ->middlewareFor(['create', 'store'], 'permission:product.create')
        ->middlewareFor(['edit', 'update'], 'permission:product.edit')
        ->middlewareFor('destroy', 'permission:product.delete');

    // Stock control
    Route::middleware('permission:stock.adjust')->group(function () {
        Route::get('/inventory/audit', [StockAuditController::class, 'index'])->name('stock_audit.index');
        Route::get('/inventory/audit/create', [StockAuditController::class, 'create'])->name('stock_audit.create');
        Route::post('/inventory/audit', [StockAuditController::class, 'store'])->name('stock_audit.store');
        Route::get('/inventory/audit/{audit}', [StockAuditController::class, 'show'])->name('stock_audit.show');
        Route::get('/inventory/audit/{audit}/count', [StockAuditController::class, 'edit'])->name('stock_audit.count');
        Route::put('/inventory/audit/{audit}', [StockAuditController::class, 'update'])->name('stock_audit.update');
        Route::post('/inventory/audit/{audit}/reconcile', [StockAuditController::class, 'reconcile'])->name('stock_audit.reconcile');
    });
    Route::middleware('permission:report.stock')->group(function () {
        Route::get('/inventory/movements', [HistoryController::class, 'stock'])->name('inventory.movements');
        Route::get('/inventory/dead-capital', [InventoryAnalysisController::class, 'deadCapital'])->name('inventory.dead_capital');
    });
    Route::middleware('permission:product.edit')->group(function () {
        Route::get('/inventory/bulk-price', [InventoryAnalysisController::class, 'bulkPriceIndex'])->name('inventory.bulk_price');
        Route::post('/inventory/bulk-price/preview', [InventoryAnalysisController::class, 'bulkPricePreview'])->name('inventory.bulk_price.preview');
        Route::post('/inventory/bulk-price', [InventoryAnalysisController::class, 'bulkPriceUpdate'])->name('inventory.bulk_price.update');
    });

    // Suppliers & Purchases
    Route::middleware('permission:supplier.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except(['create', 'show', 'edit']);
        Route::get('/suppliers/{supplier}/statement', [SupplierController::class, 'statement'])->name('suppliers.statement');
    });
    Route::post('/suppliers/{supplier}/pay', [SupplierController::class, 'pay'])->middleware('permission:supplier.payment')->name('suppliers.pay');
    Route::middleware('permission:purchase.return')->group(function () {
        Route::get('/purchases/{purchase}/return', [PurchaseController::class, 'createReturn'])->name('purchases.return');
        Route::post('/purchases/{purchase}/return', [PurchaseController::class, 'storeReturn'])->name('purchases.return.store');
    });
    Route::resource('purchases', PurchaseController::class)->except(['edit', 'update', 'destroy'])
        ->middlewareFor(['index', 'show'], 'permission:purchase.view')
        ->middlewareFor(['create', 'store'], 'permission:purchase.create');

    // Customers & Due Ledger
    Route::get('/customers/ledger', [CustomerController::class, 'ledger'])->middleware('permission:customer.ledger')->name('customers.ledger');
    Route::get('/customers/{customer}/statement', [CustomerController::class, 'statement'])->middleware('permission:customer.ledger')->name('customers.statement');
    Route::post('/customers/{customer}/collect-due', [CustomerController::class, 'collectDue'])->middleware('permission:order.due_payment')->name('customers.collect_due');
    Route::resource('customers', CustomerController::class)->except(['create', 'show', 'edit'])
        ->middlewareFor('index', 'permission:customer.view')
        ->middlewareFor('store', 'permission:customer.create')
        ->middlewareFor('update', 'permission:customer.edit')
        ->middlewareFor('destroy', 'permission:customer.delete');

    // Cash Register & Shifts
    Route::get('/cash-register', [CashRegisterController::class, 'index'])->middleware('permission:cash_register.access')->name('cash_register.index');
    Route::post('/cash-register/open', [CashRegisterController::class, 'open'])->middleware('permission:cash_register.open')->name('cash_register.open');
    Route::post('/cash-register/movement', [CashRegisterController::class, 'movement'])->middleware('permission:cash_register.access')->name('cash_register.movement');
    Route::post('/cash-register/{cashRegister}/close', [CashRegisterController::class, 'close'])->middleware('permission:cash_register.close')->name('cash_register.close');
    Route::get('/cash-register/history', [CashRegisterController::class, 'history'])->middleware('permission:cash_register.view_history')->name('cash_register.history');

    // Expenses
    Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('permission:expense.view')->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('permission:expense.create')->name('expenses.store');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:expense.delete')->name('expenses.destroy');

    // POS Terminal
    Route::middleware('permission:pos.access')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/search', [PosController::class, 'search'])->name('pos.search');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->middleware('permission:order.create')->name('pos.checkout');
    });

    // Sales & Orders
    Route::middleware('permission:order.view')->group(function () {
        Route::get('/orders/due', [OrderController::class, 'dueOrders'])->name('orders.due');
        Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt'])->name('orders.receipt');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::resource('orders', OrderController::class)->only(['index', 'show']);
    });
    Route::middleware('permission:order.return')->group(function () {
        Route::get('/orders/{order}/return', [OrderController::class, 'createReturn'])->name('orders.return');
        Route::post('/orders/{order}/return', [OrderController::class, 'storeReturn'])->name('orders.return.store');
    });
    Route::post('/orders/{order}/void', [OrderController::class, 'void'])->middleware('permission:order.delete')->name('orders.void');

    // Warranty & RMA Desk
    Route::middleware('permission:warranty.manage')->group(function () {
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
    });

    // Reports & Analytics
    Route::get('/reports/sales', [ReportController::class, 'sales'])->middleware('permission:report.sales')->name('reports.sales');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->middleware('permission:report.profit_loss')->name('reports.profit_loss');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->middleware('permission:report.stock')->name('reports.stock');
    Route::get('/reports/customer-due', [ReportController::class, 'customerDue'])->middleware('permission:customer.ledger')->name('reports.customer_due');

    // Month-end closing & accountant export
    Route::middleware('permission:accounting.close')->group(function () {
        Route::get('/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/accounting/close', [AccountingController::class, 'close'])->name('accounting.close');
        Route::post('/accounting/{closing}/reopen', [AccountingController::class, 'reopen'])->name('accounting.reopen');
    });
    Route::get('/accounting/tally', [AccountingController::class, 'tally'])->middleware('permission:accounting.export')->name('accounting.tally');

    // System administration
    Route::get('/activity', [HistoryController::class, 'activity'])->middleware('permission:activity.view')->name('activity.index');
    Route::middleware('permission:backup.manage')->group(function () {
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/backups/{name}', [BackupController::class, 'download'])->name('backups.download');
    });
    Route::group(['middleware' => ['role:Admin']], function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::resource('users', UserController::class)->except('show');
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    });
});

require __DIR__.'/auth.php';
