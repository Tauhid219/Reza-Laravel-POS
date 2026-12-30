<!-- ======= Tabler Horizontal Navigation ======= -->
<div class="header collapse d-lg-flex p-0" id="headerMenuCollapse">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg order-lg-first">
        <ul class="nav nav-tabs border-0 flex-column flex-lg-row">

          <!-- Dashboard -->
          <li class="nav-item">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
              <i class="fe fe-home mr-1"></i> Dashboard
            </a>
          </li>

          @canany(['pos.access'])
          <!-- POS Terminal -->
          <li class="nav-item">
            <a href="{{ url('/pos') }}" class="nav-link {{ request()->is('pos*') ? 'active' : '' }}">
              <i class="fe fe-shopping-cart mr-1"></i> POS Counter
            </a>
          </li>
          @endcanany

          @canany(['order.view'])
          <!-- Sales & Orders -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('orders*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-file-text mr-1"></i> Sales & Orders
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/orders') }}" class="dropdown-item {{ request()->is('orders') && !request()->is('orders/due*') ? 'active' : '' }}">
                <i class="fe fe-list mr-2 text-muted"></i> All Sales History
              </a>
              <a href="{{ url('/orders/due') }}" class="dropdown-item {{ request()->is('orders/due*') ? 'active' : '' }}">
                <i class="fe fe-alert-circle mr-2 text-danger"></i> Due & Credit Orders
              </a>
            </div>
          </li>
          @endcanany

          @canany(['product.view', 'stock.adjust'])
          <!-- Products & Inventory -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('products*') || request()->is('categories*') || request()->is('units*') || request()->is('brands*') || request()->is('inventory*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-box mr-1"></i> Inventory
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/products') }}" class="dropdown-item {{ request()->is('products') ? 'active' : '' }}">
                <i class="fe fe-grid mr-2 text-muted"></i> Products Catalog
              </a>
              @can('product.create')
              <a href="{{ url('/products/create') }}" class="dropdown-item {{ request()->is('products/create') ? 'active' : '' }}">
                <i class="fe fe-plus-circle mr-2 text-muted"></i> Add New Product
              </a>
              @endcan
              <div class="dropdown-divider"></div>
              @can('stock.adjust')
              <a href="{{ route('stock_audit.index') }}" class="dropdown-item {{ request()->is('inventory/audit*') ? 'active' : '' }}">
                <i class="fe fe-clipboard mr-2 text-primary"></i> Physical Stock Audit
              </a>
              @endcan
              @can('report.stock')
              <a href="{{ route('inventory.dead_capital') }}" class="dropdown-item {{ request()->is('inventory/dead-capital*') ? 'active' : '' }}">
                <i class="fe fe-dollar-sign mr-2 text-danger"></i> Dead Capital Analyzer
              </a>
              @endcan
              @can('product.edit')
              <a href="{{ route('inventory.bulk_price') }}" class="dropdown-item {{ request()->is('inventory/bulk-price*') ? 'active' : '' }}">
                <i class="fe fe-trending-up mr-2 text-success"></i> Bulk Price Modifier
              </a>
              @endcan
              <div class="dropdown-divider"></div>
              @can('report.stock')
              <a href="{{ route('inventory.movements') }}" class="dropdown-item {{ request()->is('inventory/movements*') ? 'active' : '' }}">
                <i class="fe fe-repeat mr-2 text-muted"></i> Stock Movements
              </a>
              @endcan
              @can('brand.manage')
              <a href="{{ route('brands.index') }}" class="dropdown-item {{ request()->is('brands*') ? 'active' : '' }}">
                <i class="fe fe-award mr-2 text-muted"></i> Brands
              </a>
              @endcan
              @can('category.manage')
              <a href="{{ url('/categories') }}" class="dropdown-item {{ request()->is('categories*') ? 'active' : '' }}">
                <i class="fe fe-folder mr-2 text-muted"></i> Categories
              </a>
              @endcan
              @can('unit.manage')
              <a href="{{ url('/units') }}" class="dropdown-item {{ request()->is('units*') ? 'active' : '' }}">
                <i class="fe fe-tag mr-2 text-muted"></i> Units of Measure
              </a>
              @endcan
              <div class="dropdown-divider"></div>
              <a href="{{ url('/products/barcodes') }}" class="dropdown-item {{ request()->is('products/barcodes*') ? 'active' : '' }}">
                <i class="fe fe-printer mr-2 text-muted"></i> Barcode Generator
              </a>
            </div>
          </li>
          @endcanany

          @canany(['purchase.view', 'supplier.manage'])
          <!-- Procurement -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('purchases*') || request()->is('suppliers*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-truck mr-1"></i> Procurement
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              @can('purchase.view')
              <a href="{{ url('/purchases') }}" class="dropdown-item {{ request()->is('purchases') ? 'active' : '' }}">
                <i class="fe fe-inbox mr-2 text-muted"></i> Stock Inflow (Purchases)
              </a>
              @endcan
              @can('purchase.create')
              <a href="{{ url('/purchases/create') }}" class="dropdown-item {{ request()->is('purchases/create') ? 'active' : '' }}">
                <i class="fe fe-plus-square mr-2 text-muted"></i> New Purchase Order
              </a>
              @endcan
              <div class="dropdown-divider"></div>
              @can('supplier.manage')
              <a href="{{ url('/suppliers') }}" class="dropdown-item {{ request()->is('suppliers*') ? 'active' : '' }}">
                <i class="fe fe-briefcase mr-2 text-muted"></i> Suppliers Directory
              </a>
              @endcan
            </div>
          </li>
          @endcanany

          @canany(['cash_register.access'])
          <!-- Cash Register Drawer -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('cash-register*', 'expenses*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-dollar-sign mr-1"></i> Cash Drawer
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/cash-register') }}" class="dropdown-item {{ request()->is('cash-register') && !request()->is('cash-register/history*') ? 'active' : '' }}">
                <i class="fe fe-check-square mr-2 text-muted"></i> Active Shift & Audit
              </a>
              @can('cash_register.view_history')
              <a href="{{ url('/cash-register/history') }}" class="dropdown-item {{ request()->is('cash-register/history*') ? 'active' : '' }}">
                <i class="fe fe-clock mr-2 text-muted"></i> Shift History Logs
              </a>
              @endcan
              @can('expense.view')
              <a href="{{ route('expenses.index') }}" class="dropdown-item {{ request()->is('expenses*') ? 'active' : '' }}">
                <i class="fe fe-credit-card mr-2 text-muted"></i> Expenses
              </a>
              @endcan
            </div>
          </li>
          @endcanany

          @canany(['customer.view'])
          <!-- Customers & Due Ledger -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('customers*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-users mr-1"></i> Customers
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/customers') }}" class="dropdown-item {{ request()->is('customers') && !request()->is('customers/ledger*') ? 'active' : '' }}">
                <i class="fe fe-user-check mr-2 text-muted"></i> Customer Directory
              </a>
              @can('customer.ledger')
              <a href="{{ url('/customers/ledger') }}" class="dropdown-item {{ request()->is('customers/ledger*') ? 'active' : '' }}">
                <i class="fe fe-book-open mr-2 text-warning"></i> Due Ledger & Collection
              </a>
              @endcan
            </div>
          </li>
          @endcanany

          @canany(['warranty.manage'])
          <!-- Warranty & RMA Desk -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('warranty*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-shield mr-1"></i> Warranty & RMA
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ route('warranty.index') }}" class="dropdown-item {{ request()->is('warranty') && !request()->is('warranty/lookup*') && !request()->is('warranty/suppliers*') && !request()->is('warranty/create') ? 'active' : '' }}">
                <i class="fe fe-layers mr-2 text-muted"></i> Store Claims Desk
              </a>
              <a href="{{ route('warranty.lookup') }}" class="dropdown-item {{ request()->is('warranty/lookup*') ? 'active' : '' }}">
                <i class="fe fe-search mr-2 text-primary"></i> "Look It Up" (Serial Search)
              </a>
              <a href="{{ route('warranty.create') }}" class="dropdown-item {{ request()->is('warranty/create') ? 'active' : '' }}">
                <i class="fe fe-plus-circle mr-2 text-success"></i> New Warranty Claim
              </a>
              <div class="dropdown-divider"></div>
              <a href="{{ route('warranty.suppliers') }}" class="dropdown-item {{ request()->is('warranty/suppliers*') ? 'active' : '' }}">
                <i class="fe fe-truck mr-2 text-info"></i> With Suppliers / Service
              </a>
            </div>
          </li>
          @endcanany

          @canany(['report.sales', 'report.stock', 'report.profit_loss'])
          <!-- Reports & Analytics -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('reports*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-bar-chart-2 mr-1"></i> Reports
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              @can('report.sales')
              <a href="{{ url('/reports/sales') }}" class="dropdown-item {{ request()->is('reports/sales') ? 'active' : '' }}">
                <i class="fe fe-trending-up mr-2 text-muted"></i> Sales Analytics
              </a>
              @endcan
              @can('report.profit_loss')
              <a href="{{ url('/reports/profit-loss') }}" class="dropdown-item {{ request()->is('reports/profit-loss') ? 'active' : '' }}">
                <i class="fe fe-pie-chart mr-2 text-muted"></i> Profit & Loss (COGS)
              </a>
              @endcan
              @can('report.stock')
              <a href="{{ url('/reports/stock') }}" class="dropdown-item {{ request()->is('reports/stock') ? 'active' : '' }}">
                <i class="fe fe-package mr-2 text-muted"></i> Stock Valuation & Alerts
              </a>
              @endcan
              @can('customer.ledger')
              <a href="{{ url('/reports/customer-due') }}" class="dropdown-item {{ request()->is('reports/customer-due') ? 'active' : '' }}">
                <i class="fe fe-credit-card mr-2 text-muted"></i> Customer Due Receivables
              </a>
              @endcan
            </div>
          </li>
          @endcanany

          <!-- Settings & Staff -->
          @can('setting.manage')
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('settings*') || request()->is('users*') || request()->is('roles*', 'accounting*', 'activity*', 'backups*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-sliders mr-1"></i> Settings
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/settings') }}" class="dropdown-item {{ request()->is('settings') ? 'active' : '' }}">
                <i class="fe fe-settings mr-2 text-muted"></i> Store Profile & POS Settings
              </a>
              <a href="{{ url('/users') }}" class="dropdown-item {{ request()->is('users*') ? 'active' : '' }}">
                <i class="fe fe-user-plus mr-2 text-muted"></i> Staff & User Management
              </a>
              <a href="{{ url('/roles') }}" class="dropdown-item {{ request()->is('roles*') ? 'active' : '' }}">
                <i class="fe fe-shield mr-2 text-muted"></i> Roles & Permissions
              </a>
              <div class="dropdown-divider"></div>
              @can('accounting.close')
              <a href="{{ route('accounting.index') }}" class="dropdown-item {{ request()->is('accounting*') ? 'active' : '' }}">
                <i class="fe fe-lock mr-2 text-muted"></i> Month Closing & Tally
              </a>
              @endcan
              @can('activity.view')
              <a href="{{ route('activity.index') }}" class="dropdown-item {{ request()->is('activity*') ? 'active' : '' }}">
                <i class="fe fe-activity mr-2 text-muted"></i> Activity Log
              </a>
              @endcan
              @can('backup.manage')
              <a href="{{ route('backups.index') }}" class="dropdown-item {{ request()->is('backups*') ? 'active' : '' }}">
                <i class="fe fe-database mr-2 text-muted"></i> Backups
              </a>
              @endcan
            </div>
          </li>
          @endcan

        </ul>
      </div>
    </div>
  </div>
</div>

