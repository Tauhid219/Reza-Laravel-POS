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

          <!-- POS Terminal -->
          <li class="nav-item">
            <a href="{{ url('/pos') }}" class="nav-link {{ request()->is('pos*') ? 'active' : '' }}">
              <i class="fe fe-shopping-cart mr-1"></i> POS Counter
            </a>
          </li>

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

          <!-- Products & Inventory -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('products*') || request()->is('categories*') || request()->is('units*') || request()->is('inventory*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-box mr-1"></i> Inventory
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/products') }}" class="dropdown-item {{ request()->is('products') ? 'active' : '' }}">
                <i class="fe fe-grid mr-2 text-muted"></i> Products Catalog
              </a>
              <a href="{{ url('/products/create') }}" class="dropdown-item {{ request()->is('products/create') ? 'active' : '' }}">
                <i class="fe fe-plus-circle mr-2 text-muted"></i> Add New Product
              </a>
              <div class="dropdown-divider"></div>
              <a href="{{ route('stock_audit.index') }}" class="dropdown-item {{ request()->is('inventory/audit*') ? 'active' : '' }}">
                <i class="fe fe-clipboard mr-2 text-primary"></i> Physical Stock Audit
              </a>
              <a href="{{ route('inventory.dead_capital') }}" class="dropdown-item {{ request()->is('inventory/dead-capital*') ? 'active' : '' }}">
                <i class="fe fe-dollar-sign mr-2 text-danger"></i> Dead Capital Analyzer
              </a>
              <a href="{{ route('inventory.bulk_price') }}" class="dropdown-item {{ request()->is('inventory/bulk-price*') ? 'active' : '' }}">
                <i class="fe fe-trending-up mr-2 text-success"></i> Bulk Price Modifier
              </a>
              <div class="dropdown-divider"></div>
              <a href="{{ url('/categories') }}" class="dropdown-item {{ request()->is('categories*') ? 'active' : '' }}">
                <i class="fe fe-folder mr-2 text-muted"></i> Categories
              </a>
              <a href="{{ url('/units') }}" class="dropdown-item {{ request()->is('units*') ? 'active' : '' }}">
                <i class="fe fe-tag mr-2 text-muted"></i> Units of Measure
              </a>
              <div class="dropdown-divider"></div>
              <a href="{{ url('/products/barcodes') }}" class="dropdown-item {{ request()->is('products/barcodes*') ? 'active' : '' }}">
                <i class="fe fe-printer mr-2 text-muted"></i> Barcode Generator
              </a>
            </div>
          </li>

          <!-- Procurement -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('purchases*') || request()->is('suppliers*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-truck mr-1"></i> Procurement
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/purchases') }}" class="dropdown-item {{ request()->is('purchases') ? 'active' : '' }}">
                <i class="fe fe-inbox mr-2 text-muted"></i> Stock Inflow (Purchases)
              </a>
              <a href="{{ url('/purchases/create') }}" class="dropdown-item {{ request()->is('purchases/create') ? 'active' : '' }}">
                <i class="fe fe-plus-square mr-2 text-muted"></i> New Purchase Order
              </a>
              <div class="dropdown-divider"></div>
              <a href="{{ url('/suppliers') }}" class="dropdown-item {{ request()->is('suppliers*') ? 'active' : '' }}">
                <i class="fe fe-briefcase mr-2 text-muted"></i> Suppliers Directory
              </a>
            </div>
          </li>

          <!-- Cash Register Drawer -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('cash-register*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-dollar-sign mr-1"></i> Cash Drawer
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/cash-register') }}" class="dropdown-item {{ request()->is('cash-register') && !request()->is('cash-register/history*') ? 'active' : '' }}">
                <i class="fe fe-check-square mr-2 text-muted"></i> Active Shift & Audit
              </a>
              <a href="{{ url('/cash-register/history') }}" class="dropdown-item {{ request()->is('cash-register/history*') ? 'active' : '' }}">
                <i class="fe fe-clock mr-2 text-muted"></i> Shift History Logs
              </a>
            </div>
          </li>

          <!-- Customers & Due Ledger -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('customers*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-users mr-1"></i> Customers
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/customers') }}" class="dropdown-item {{ request()->is('customers') && !request()->is('customers/ledger*') ? 'active' : '' }}">
                <i class="fe fe-user-check mr-2 text-muted"></i> Customer Directory
              </a>
              <a href="{{ url('/customers/ledger') }}" class="dropdown-item {{ request()->is('customers/ledger*') ? 'active' : '' }}">
                <i class="fe fe-book-open mr-2 text-warning"></i> Due Ledger & Collection
              </a>
            </div>
          </li>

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

          <!-- Reports & Analytics -->
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('reports*') ? 'active' : '' }}" data-toggle="dropdown">
              <i class="fe fe-bar-chart-2 mr-1"></i> Reports
            </a>
            <div class="dropdown-menu dropdown-menu-arrow">
              <a href="{{ url('/reports/sales') }}" class="dropdown-item {{ request()->is('reports/sales') ? 'active' : '' }}">
                <i class="fe fe-trending-up mr-2 text-muted"></i> Sales Analytics
              </a>
              <a href="{{ url('/reports/profit-loss') }}" class="dropdown-item {{ request()->is('reports/profit-loss') ? 'active' : '' }}">
                <i class="fe fe-pie-chart mr-2 text-muted"></i> Profit & Loss (COGS)
              </a>
              <a href="{{ url('/reports/stock') }}" class="dropdown-item {{ request()->is('reports/stock') ? 'active' : '' }}">
                <i class="fe fe-package mr-2 text-muted"></i> Stock Valuation & Alerts
              </a>
              <a href="{{ url('/reports/customer-due') }}" class="dropdown-item {{ request()->is('reports/customer-due') ? 'active' : '' }}">
                <i class="fe fe-credit-card mr-2 text-muted"></i> Customer Due Receivables
              </a>
            </div>
          </li>

          <!-- Settings & Staff -->
          @can('setting.manage')
          <li class="nav-item dropdown">
            <a href="javascript:void(0)" class="nav-link {{ request()->is('settings*') || request()->is('users*') || request()->is('roles*') ? 'active' : '' }}" data-toggle="dropdown">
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
            </div>
          </li>
          @endcan

        </ul>
      </div>
    </div>
  </div>
</div>

