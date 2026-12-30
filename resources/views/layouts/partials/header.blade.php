<!-- ======= Tabler Header ======= -->
<div class="header py-4">
  <div class="container">
    <div class="d-flex">
      <a class="header-brand d-flex align-items-center" href="{{ route('dashboard') }}">
        <img src="{{ asset('assets/img/logo.png') }}" class="header-brand-img mr-2" alt="Logo" style="height: 34px;">
        <span class="font-weight-bold text-dark h4 mb-0 d-none d-sm-inline">{{ \App\Models\Setting::get('company_name', 'Reza POS') }}</span>
      </a>

      <div class="d-flex order-lg-2 ml-auto align-items-center">
        <!-- POS Terminal Quick Launch -->
        <div class="nav-item mr-3">
          <a href="{{ url('/pos') }}" class="btn btn-sm btn-primary d-flex align-items-center">
            <i class="fe fe-shopping-cart mr-1"></i>
            <span class="font-weight-bold">POS Terminal</span>
          </a>
        </div>

        <!-- Cash Register Status Badge -->
        @php
          $activeRegister = \App\Models\CashRegister::where('user_id', auth()->id())->where('status', 'open')->first();
        @endphp
        <div class="nav-item d-none d-md-flex mr-3">
          @if ($activeRegister)
            <a href="{{ route('cash_register.index') }}" class="badge badge-success p-2 d-flex align-items-center text-white" title="Active Shift Open">
              <i class="fe fe-check-circle mr-1"></i> Register Open
            </a>
          @else
            <a href="{{ route('cash_register.index') }}" class="badge badge-warning p-2 d-flex align-items-center text-dark" title="Cash Register Closed">
              <i class="fe fe-alert-triangle mr-1"></i> Open Register
            </a>
          @endif
        </div>

        <!-- Notifications Dropdown -->
        <div class="dropdown d-none d-md-flex mr-2">
          <a class="nav-link icon" data-toggle="dropdown" href="javascript:void(0)" aria-expanded="false">
            <i class="fe fe-bell"></i>
            @php
              $lowStockCount = \App\Models\Product::active()->lowStock()->count();
            @endphp
            @if ($lowStockCount > 0)
              <span class="nav-unread"></span>
            @endif
          </a>
          <div class="dropdown-menu dropdown-menu-right dropdown-menu-arrow" style="min-width: 280px;">
            <div class="dropdown-header font-weight-bold py-2 border-bottom">System Alerts</div>
            @if ($lowStockCount > 0)
              <a href="{{ url('/reports/stock') }}" class="dropdown-item d-flex align-items-center py-2">
                <span class="avatar avatar-sm mr-3 bg-warning-lt text-warning"><i class="fe fe-alert-triangle"></i></span>
                <div>
                  <div class="font-weight-bold text-warning">{{ $lowStockCount }} Items Low in Stock</div>
                  <div class="small text-muted">Stock level is at or below threshold</div>
                </div>
              </a>
            @else
              <div class="dropdown-item text-center text-muted py-3">
                <i class="fe fe-check-circle text-success mr-1"></i> Inventory levels healthy
              </div>
            @endif
            <div class="dropdown-divider"></div>
            <a href="{{ url('/reports/stock') }}" class="dropdown-item text-center text-primary font-weight-bold">View Stock Alerts</a>
          </div>
        </div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
          <a href="javascript:void(0)" class="nav-link pr-0 leading-none d-flex align-items-center" data-toggle="dropdown">
            <span class="avatar avatar-blue font-weight-bold text-uppercase">
              {{ substr(Auth::user()->name ?? 'U', 0, 2) }}
            </span>
            <span class="ml-2 d-none d-lg-block text-left">
              <span class="text-default font-weight-bold d-block">{{ Auth::user()->name ?? 'User' }}</span>
              <small class="text-muted d-block text-capitalize">{{ Auth::user()->roles->pluck('name')->first() ?? 'Staff' }}</small>
            </span>
            <i class="fe fe-chevron-down ml-2 text-muted"></i>
          </a>
          <div class="dropdown-menu dropdown-menu-right dropdown-menu-arrow">
            <a class="dropdown-item" href="{{ route('profile.edit') }}">
              <i class="dropdown-icon fe fe-user mr-2 text-muted"></i> My Profile
            </a>
            @can('setting.manage')
            <a class="dropdown-item" href="{{ route('settings.index') }}">
              <i class="dropdown-icon fe fe-settings mr-2 text-muted"></i> Store Settings
            </a>
            @endcan
            <a class="dropdown-item" href="{{ route('cash_register.index') }}">
              <i class="dropdown-icon fe fe-inbox mr-2 text-muted"></i> My Shift Register
            </a>
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="dropdown-item text-danger">
                <i class="dropdown-icon fe fe-log-out mr-2 text-danger"></i> Sign out
              </button>
            </form>
          </div>
        </div>

      </div>

      <!-- Mobile Nav Toggler -->
      <a href="javascript:void(0)" class="header-toggler d-lg-none ml-3 ml-lg-0" data-toggle="collapse" data-target="#headerMenuCollapse">
        <span class="header-toggler-icon"></span>
      </a>

    </div>
  </div>
</div>
