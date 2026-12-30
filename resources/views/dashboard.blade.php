@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'POS Dashboard')

@section('breadcrumb')
  <span>Store Analytics & Operations</span>
@endsection

@section('page-actions')
  <a href="{{ url('/pos') }}" class="btn btn-primary d-flex align-items-center">
    <i class="fe fe-shopping-cart mr-2"></i>
    <span>Open POS Terminal</span>
  </a>
@endsection

@section('content')
<div class="row row-cards">

  <!-- KPI Stat 1: Today's Sales -->
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-blue mr-3 text-white">
          <i class="fe fe-shopping-bag"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold">৳{{ number_format($todaySales, 2) }}</h4>
          <small class="text-muted">{{ $todayOrdersCount }} Orders Completed Today</small>
        </div>
      </div>
    </div>
  </div>

  @can('report.sales')
  <!-- KPI Stat 2: Monthly Sales -->
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-green mr-3 text-white">
          <i class="fe fe-trending-up"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold">৳{{ number_format($monthlyRevenue, 2) }}</h4>
          <small class="text-muted">This Month ({{ date('M Y') }})</small>
        </div>
      </div>
    </div>
  </div>
  @endcan

  @can('customer.ledger')
  <!-- KPI Stat 3: Customer Outstanding Due -->
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-red mr-3 text-white">
          <i class="fe fe-alert-circle"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold text-danger">৳{{ number_format($totalCustomerDue, 2) }}</h4>
          <small class="text-muted">{{ $dueInvoicesCount }} Pending Due Invoices</small>
        </div>
      </div>
    </div>
  </div>
  @endcan

  <!-- KPI Stat 4: Inventory Count -->
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-purple mr-3 text-white">
          <i class="fe fe-box"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold">{{ $totalProductsCount }} Items</h4>
          <small class="text-muted">{{ $totalCustomersCount }} Registered Customers</small>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Quick Actions Banner -->
<div class="card mb-4 border-0 shadow-sm">
  <div class="card-body py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between">
      <div class="font-weight-bold text-muted mr-3 mb-2 mb-md-0">
        <i class="fe fe-zap text-warning mr-1"></i> Quick Shortcuts:
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ url('/pos') }}" class="btn btn-outline-primary btn-sm mr-2 mb-1">
          <i class="fe fe-shopping-cart mr-1"></i> New Sale (POS)
        </a>
        @can('product.create')
        <a href="{{ url('/products/create') }}" class="btn btn-outline-secondary btn-sm mr-2 mb-1">
          <i class="fe fe-plus-circle mr-1"></i> Add Product
        </a>
        @endcan
        @can('purchase.create')
        <a href="{{ url('/purchases/create') }}" class="btn btn-outline-success btn-sm mr-2 mb-1">
          <i class="fe fe-truck mr-1"></i> New Stock Inflow
        </a>
        @endcan
        <a href="{{ url('/customers') }}" class="btn btn-outline-info btn-sm mr-2 mb-1">
          <i class="fe fe-users mr-1"></i> Customers
        </a>
        <a href="{{ url('/cash-register') }}" class="btn btn-outline-warning btn-sm mr-2 mb-1">
          <i class="fe fe-inbox mr-1"></i> Cash Drawer Shift
        </a>
        @can('report.sales')
        <a href="{{ url('/reports/sales') }}" class="btn btn-outline-dark btn-sm mb-1">
          <i class="fe fe-bar-chart-2 mr-1"></i> Reports
        </a>
        @endcan
      </div>
    </div>
  </div>
</div>

<div class="row">

  <!-- Left Side: Recent Sales (8 cols) -->
  <div class="col-lg-8">
    <div class="card shadow-sm border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold mb-0">
          <i class="fe fe-clock mr-1 text-primary"></i> Recent Transactions
        </h3>
        <a href="{{ url('/orders') }}" class="btn btn-sm btn-outline-primary">View All</a>
      </div>

      @if($recentOrders->count() > 0)
        <div class="table-responsive">
          <table class="table card-table table-vcenter table-striped text-nowrap">
            <thead>
              <tr>
                <th>Invoice #</th>
                <th>Customer</th>
                <th>Payment Method</th>
                <th>Total</th>
                <th>Status</th>
                <th class="text-right">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach($recentOrders as $order)
                <tr>
                  <td class="font-weight-bold">
                    <a href="{{ url('/orders/' . $order->id) }}" class="text-inherit">{{ $order->invoice_no }}</a>
                  </td>
                  <td>{{ $order->customer->name ?? 'Walk-in Customer' }}</td>
                  <td>
                    <span class="badge badge-default text-capitalize">{{ str_replace('_', ' ', $order->payment_type) }}</span>
                  </td>
                  <td class="font-weight-bold">৳{{ number_format($order->total_amount, 2) }}</td>
                  <td>
                    @if($order->order_status === 'cancelled')
                      <span class="badge badge-secondary">Cancelled</span>
                    @elseif($order->payment_status === 'paid')
                      <span class="badge badge-success">Paid</span>
                    @elseif($order->payment_status === 'partial')
                      <span class="badge badge-warning">Partial</span>
                    @else
                      <span class="badge badge-danger">Due</span>
                    @endif
                  </td>
                  <td class="text-right">
                    <a href="{{ url('/orders/' . $order->id . '/receipt') }}" target="_blank" class="btn btn-secondary btn-sm" title="Thermal Receipt">
                      <i class="fe fe-printer"></i>
                    </a>
                    <a href="{{ url('/orders/' . $order->id) }}" class="btn btn-primary btn-sm" title="View Order">
                      <i class="fe fe-eye"></i>
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="card-body text-center py-5 text-muted">
          <i class="fe fe-inbox display-4 d-block mb-3 text-muted"></i>
          <p class="mb-2">No transactions recorded yet.</p>
          <a href="{{ url('/pos') }}" class="btn btn-sm btn-primary">Start POS Terminal</a>
        </div>
      @endif
    </div>
  </div><!-- End Left Side -->

  <!-- Right Side: Drawer & Stock Alerts (4 cols) -->
  <div class="col-lg-4">

    <!-- Active Cash Register Card -->
    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold mb-0">
          <i class="fe fe-inbox mr-1 text-primary"></i> Shift Drawer
        </h3>
        @if($activeRegister)
          <span class="badge badge-success"><i class="fe fe-check mr-1"></i> Open</span>
        @else
          <span class="badge badge-secondary"><i class="fe fe-lock mr-1"></i> Closed</span>
        @endif
      </div>
      <div class="card-body">
        @if($activeRegister)
          <div class="d-flex justify-content-between mb-2 small text-muted">
            <span>Opened at:</span>
            <span class="font-weight-bold text-dark">{{ $activeRegister->opened_at->format('d M, h:i A') }}</span>
          </div>
          <div class="d-flex justify-content-between mb-2 small text-muted">
            <span>Opening Cash:</span>
            <span class="font-weight-bold text-dark">৳{{ number_format($activeRegister->cash_in_hand, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between mb-3 small text-muted">
            <span>Shift Sales:</span>
            <span class="font-weight-bold text-success">৳{{ number_format($activeRegister->cash_sales, 2) }}</span>
          </div>
          <a href="{{ url('/cash-register') }}" class="btn btn-sm btn-outline-danger btn-block">
            <i class="fe fe-log-out mr-1"></i> Close & Audit Shift
          </a>
        @else
          <p class="text-muted small mb-3">Open your cash drawer shift before beginning POS sales.</p>
          <a href="{{ url('/cash-register') }}" class="btn btn-sm btn-outline-primary btn-block">
            <i class="fe fe-unlock mr-1"></i> Open Cash Drawer
          </a>
        @endif
      </div>
    </div>

    <!-- Low Stock Alert Card -->
    <div class="card shadow-sm border-0">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title font-weight-bold mb-0">
          <i class="fe fe-alert-triangle mr-1 text-warning"></i> Low Stock Alerts
        </h3>
        @if($lowStockProducts->count() > 0)
          <span class="badge badge-danger">{{ $lowStockProducts->count() }} Alert</span>
        @endif
      </div>
      <div class="card-body p-0">
        @if($lowStockProducts->count() > 0)
          <div class="list-group list-group-flush">
            @foreach($lowStockProducts as $lowItem)
              <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                  <div class="font-weight-bold text-truncate" style="max-width: 160px;">{{ $lowItem->name }}</div>
                  <small class="text-muted">Code: {{ $lowItem->code }}</small>
                </div>
                <div class="text-right">
                  <span class="badge badge-danger">
                    {{ $lowItem->stock_quantity }} {{ $lowItem->unit->short_name ?? 'pcs' }}
                  </span>
                  <div class="small text-muted">Alert: {{ $lowItem->alert_quantity }}</div>
                </div>
              </div>
            @endforeach
          </div>
          <div class="p-3">
            @can('purchase.create')
            <a href="{{ url('/purchases/create') }}" class="btn btn-sm btn-outline-success btn-block">
              <i class="fe fe-plus mr-1"></i> Re-stock / New Purchase
            </a>
            @endcan
          </div>
        @else
          <div class="text-center py-4 text-muted">
            <i class="fe fe-check-circle text-success h2 d-block mb-1"></i>
            <span class="small font-weight-bold">Inventory levels are healthy!</span>
          </div>
        @endif
      </div>
    </div>

  </div><!-- End Right Side -->

</div>
@endsection
