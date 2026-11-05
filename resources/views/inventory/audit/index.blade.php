@extends('layouts.admin')

@section('title', 'Physical Stock Audits')
@section('page-title', 'Physical Stock Audits & Reconciliation')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ url('/products') }}">Inventory</a></li>
  <li class="breadcrumb-item active">Stock Audits</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('inventory.dead_capital') }}" class="btn btn-outline-secondary">
      <i class="fe fe-dollar-sign me-1"></i> Dead Capital
    </a>
    <a href="{{ route('stock_audit.create') }}" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-plus-circle"></i>
      <span>New Stock Audit</span>
    </a>
  </div>
@endsection

@section('content')
<!-- Metric Cards -->
<div class="row row-cards mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-primary" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Total Audits Conducted</div>
      <div class="h2 m-0 font-weight-bold text-dark mt-1">{{ $metrics['total'] }} Sessions</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-warning" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Active Draft Audits</div>
      <div class="h2 m-0 font-weight-bold text-warning mt-1">{{ $metrics['draft'] }} In Progress</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-success" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Reconciled Audits</div>
      <div class="h2 m-0 font-weight-bold text-success mt-1">{{ $metrics['reconciled'] }} Completed</div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left {{ $metrics['net_variance'] < 0 ? 'border-danger' : 'border-info' }}" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Net Reconciled Variance</div>
      <div class="h2 m-0 font-weight-bold {{ $metrics['net_variance'] < 0 ? 'text-danger' : 'text-info' }} mt-1">
        {{ $metrics['net_variance'] < 0 ? '-৳' . number_format(abs($metrics['net_variance']), 2) : '+৳' . number_format($metrics['net_variance'], 2) }}
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3 d-flex justify-content-between align-items-center">
        <h4 class="card-title m-0 fw-bold text-dark">
          <i class="fe fe-clipboard me-2 text-primary"></i> Audit Session History
        </h4>
        <a href="{{ route('stock_audit.create') }}" class="btn btn-sm btn-primary">
          <i class="fe fe-plus me-1"></i> Start New Count
        </a>
      </div>

      <div class="card-body">
        <!-- Filter Form -->
        <form method="GET" action="{{ route('stock_audit.index') }}" class="row g-2 mb-3 pb-3 border-bottom align-items-end">
          <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted">Search Audit #</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
              <input type="text" name="search" class="form-control" placeholder="AUD-YYYYMMDD-XXXX..." value="{{ request('search') }}">
            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Status</label>
            <select name="status" class="form-select">
              <option value="">All Statuses</option>
              <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (In Progress)</option>
              <option value="reconciled" {{ request('status') === 'reconciled' ? 'selected' : '' }}>Reconciled (Applied)</option>
              <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Category Scope</label>
            <select name="category_id" class="form-select">
              <option value="">All Categories</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                  {{ $category->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fe fe-filter me-1"></i> Filter
            </button>
            @if(request()->anyFilled(['search', 'status', 'category_id']))
              <a href="{{ route('stock_audit.index') }}" class="btn btn-outline-secondary" title="Clear Filters">
                <i class="fe fe-x"></i>
              </a>
            @endif
          </div>
        </form>

        <!-- Audits Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Audit # & Date</th>
                <th>Scope</th>
                <th>Auditor</th>
                <th>Status</th>
                <th class="text-center">Variances</th>
                <th class="text-end">Cost Impact</th>
                <th class="text-end" style="width: 150px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($audits as $audit)
                <tr>
                  <td>
                    <a href="{{ $audit->status === 'draft' ? route('stock_audit.count', $audit) : route('stock_audit.show', $audit) }}" class="fw-bold text-primary font-monospace">
                      {{ $audit->audit_no }}
                    </a>
                    <div class="small text-muted">{{ $audit->created_at->format('d M, Y h:i A') }}</div>
                  </td>

                  <td>
                    @if($audit->category)
                      <span class="badge bg-light text-dark border">{{ $audit->category->name }}</span>
                    @else
                      <span class="badge bg-azure-lt">Entire Store Catalog</span>
                    @endif
                    <small class="text-muted d-block mt-1">{{ $audit->total_items_audited }} Items Audited</small>
                  </td>

                  <td>
                    <div class="fw-semibold text-dark">{{ $audit->user?->name ?? 'Staff' }}</div>
                    @if($audit->reconciler)
                      <small class="text-muted d-block">Reconciled by: {{ $audit->reconciler->name }}</small>
                    @endif
                  </td>

                  <td>
                    <span class="badge {{ $audit->status_badge_class }}">
                      {{ ucfirst($audit->status) }}
                    </span>
                  </td>

                  <td class="text-center">
                    <div class="d-flex justify-content-center gap-1">
                      @if($audit->surplus_count > 0)
                        <span class="badge bg-success-lt text-success" title="Surplus Items">+{{ $audit->surplus_count }} Surplus</span>
                      @endif
                      @if($audit->shortage_count > 0)
                        <span class="badge bg-danger-lt text-danger" title="Shortage Items">-{{ $audit->shortage_count }} Short</span>
                      @endif
                      @if($audit->surplus_count == 0 && $audit->shortage_count == 0)
                        <span class="badge bg-light text-muted border">All Matched</span>
                      @endif
                    </div>
                  </td>

                  <td class="text-end fw-bold {{ $audit->total_variance_cost < 0 ? 'text-danger' : ($audit->total_variance_cost > 0 ? 'text-success' : 'text-muted') }}">
                    {{ $audit->total_variance_cost < 0 ? '-৳' . number_format(abs($audit->total_variance_cost), 2) : '+৳' . number_format($audit->total_variance_cost, 2) }}
                  </td>

                  <td class="text-end">
                    @if($audit->status === 'draft')
                      <a href="{{ route('stock_audit.count', $audit) }}" class="btn btn-sm btn-warning">
                        <i class="fe fe-edit-3 me-1"></i> Count Sheet
                      </a>
                    @else
                      <a href="{{ route('stock_audit.show', $audit) }}" class="btn btn-sm btn-outline-primary">
                        <i class="fe fe-file-text me-1"></i> Voucher
                      </a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center py-5 text-muted">
                    <i class="fe fe-clipboard fs-1 text-secondary d-block mb-2"></i>
                    No stock audits found matching your criteria. Click "New Stock Audit" to start counting inventory.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-3">
          {{ $audits->links() }}
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

