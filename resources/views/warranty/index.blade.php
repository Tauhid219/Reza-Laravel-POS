@extends('layouts.admin')

@section('title', 'Warranty & RMA Claims Desk')
@section('page-title', 'Warranty & RMA Claims Management')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item active">Warranty Desk</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('warranty.lookup') }}" class="btn btn-outline-primary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-search"></i>
      <span>"Look It Up" (Serial Search)</span>
    </a>
    <a href="{{ route('warranty.create') }}" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-plus-circle"></i>
      <span>New Warranty Claim</span>
    </a>
  </div>
@endsection

@section('content')
<div class="row row-cards mb-4">
  <!-- Metric 1: Total Claims -->
  <div class="col-6 col-sm-4 col-lg-2">
    <div class="card p-3 text-center shadow-sm">
      <div class="text-muted small fw-semibold text-uppercase">Total Claims</div>
      <div class="h2 m-0 font-weight-bold text-dark mt-1">{{ $metrics['total'] }}</div>
    </div>
  </div>

  <!-- Metric 2: In Store Pending Dispatch -->
  <div class="col-6 col-sm-4 col-lg-2">
    <div class="card p-3 text-center shadow-sm border-left border-warning" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">In Store</div>
      <div class="h2 m-0 font-weight-bold text-warning mt-1">{{ $metrics['in_store'] }}</div>
    </div>
  </div>

  <!-- Metric 3: With Suppliers / Vendors -->
  <div class="col-6 col-sm-4 col-lg-3">
    <div class="card p-3 text-center shadow-sm border-left border-primary" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">With Suppliers / Service</div>
      <div class="h2 m-0 font-weight-bold text-primary mt-1">{{ $metrics['with_suppliers'] }}</div>
    </div>
  </div>

  <!-- Metric 4: Ready for Delivery -->
  <div class="col-6 col-sm-4 col-lg-2">
    <div class="card p-3 text-center shadow-sm border-left border-teal" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Ready for Pickup</div>
      <div class="h2 m-0 font-weight-bold text-teal mt-1">{{ $metrics['ready_for_pickup'] }}</div>
    </div>
  </div>

  <!-- Metric 5: Overdue (>14 Days) -->
  <div class="col-6 col-sm-4 col-lg-3">
    <div class="card p-3 text-center shadow-sm border-left border-danger" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Overdue (>14 Days)</div>
      <div class="h2 m-0 font-weight-bold text-danger mt-1">
        {{ $metrics['overdue'] }}
        @if($metrics['overdue'] > 0)
          <span class="badge bg-danger text-white ms-1 small" style="font-size: 11px;">Action Req.</span>
        @endif
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-2 d-flex flex-wrap align-items-center justify-content-between">
        <!-- Sub-module Tabs -->
        <ul class="nav nav-pills card-header-pills">
          <li class="nav-item">
            <a class="nav-link {{ !request('status') && !request()->is('*/suppliers*') ? 'active' : '' }}" href="{{ route('warranty.index') }}">
              <i class="fe fe-list me-1"></i> All Claims
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ request('status') === 'received_in_store' ? 'active' : '' }}" href="{{ route('warranty.index', ['status' => 'received_in_store']) }}">
              <i class="fe fe-box me-1"></i> Store Claims (Pending)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ route('warranty.suppliers') }}">
              <i class="fe fe-truck me-1"></i> With Suppliers
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link {{ request('status') === 'ready_for_delivery' ? 'active' : '' }}" href="{{ route('warranty.index', ['status' => 'ready_for_delivery']) }}">
              <i class="fe fe-check-circle me-1"></i> Ready for Pickup
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link text-danger {{ request('status') === 'overdue' ? 'active' : '' }}" href="{{ route('warranty.index', ['status' => 'overdue']) }}">
              <i class="fe fe-alert-triangle me-1"></i> Overdue (>14 Days)
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body">
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('warranty.index') }}" class="row g-2 mb-3 pb-3 border-bottom align-items-end">
          <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted">Search Claim</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Claim #, Serial, Customer Name or Phone..." value="{{ request('search') }}">
            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Status</label>
            <select name="status" class="form-select">
              <option value="">All Statuses</option>
              <option value="received_in_store" {{ request('status') === 'received_in_store' ? 'selected' : '' }}>In Store (Pending Dispatch)</option>
              <option value="sent_to_supplier" {{ request('status') === 'sent_to_supplier' ? 'selected' : '' }}>With Supplier / Service Center</option>
              <option value="ready_for_delivery" {{ request('status') === 'ready_for_delivery' ? 'selected' : '' }}>Ready for Customer Pickup</option>
              <option value="delivered_to_customer" {{ request('status') === 'delivered_to_customer' ? 'selected' : '' }}>Delivered to Customer (Closed)</option>
              <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Claim Rejected</option>
              <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue (>14 Days)</option>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Supplier / Importer</label>
            <select name="supplier_id" class="form-select">
              <option value="">All Suppliers</option>
              @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                  {{ $supplier->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fe fe-filter me-1"></i> Filter
            </button>
            @if(request()->anyFilled(['search', 'status', 'supplier_id']))
              <a href="{{ route('warranty.index') }}" class="btn btn-outline-secondary" title="Clear Filters">
                <i class="fe fe-x"></i>
              </a>
            @endif
          </div>
        </form>

        <!-- Claims Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Claim # & Date</th>
                <th>Product & Serial No</th>
                <th>Customer Info</th>
                <th>Status</th>
                <th>Supplier / Challan</th>
                <th class="text-center">Days Open</th>
                <th class="text-end" style="width: 140px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($claims as $claim)
                <tr class="{{ $claim->isOverdue() ? 'table-warning' : '' }}">
                  <td>
                    <a href="{{ route('warranty.show', $claim) }}" class="fw-bold text-primary font-monospace">
                      {{ $claim->claim_no }}
                    </a>
                    <div class="small text-muted">
                      <i class="fe fe-clock me-1"></i> {{ $claim->created_at->format('d M, Y h:i A') }}
                    </div>
                  </td>

                  <td>
                    <div class="fw-semibold text-dark">{{ $claim->product->name }}</div>
                    <div class="small mt-1">
                      <span class="badge bg-purple text-white"><i class="fe fe-cpu me-1"></i> SN:</span>
                      <code class="fw-bold text-dark">{{ $claim->serial_number }}</code>
                    </div>
                    @if($claim->new_serial_number)
                      <div class="small mt-1 text-success">
                        <i class="fe fe-repeat me-1"></i> Replacement SN: <code>{{ $claim->new_serial_number }}</code>
                      </div>
                    @endif
                  </td>

                  <td>
                    <div class="fw-bold text-dark">{{ $claim->customer_name }}</div>
                    <div class="small text-muted"><i class="fe fe-phone me-1"></i>{{ $claim->customer_phone }}</div>
                  </td>

                  <td>
                    <span class="badge {{ $claim->status_badge_class }}">
                      {{ $claim->status_label }}
                    </span>
                    @if($claim->resolution_type)
                      <div class="small text-muted mt-1 text-capitalize">
                        <i class="fe fe-check me-1"></i> Resolution: <strong>{{ $claim->resolution_type }}</strong>
                      </div>
                    @endif
                  </td>

                  <td>
                    @if($claim->supplier)
                      <div class="fw-semibold text-dark">{{ $claim->supplier->name }}</div>
                      @if($claim->supplier_challan_no)
                        <small class="text-muted d-block">Challan: <code>{{ $claim->supplier_challan_no }}</code></small>
                      @endif
                    @else
                      <span class="text-muted small">Not Dispatched</span>
                    @endif
                  </td>

                  <td class="text-center">
                    @if($claim->isOverdue())
                      <span class="badge bg-danger text-white" title="Exceeded 14 days standard RMA turnaround">
                        <i class="fe fe-alert-circle me-1"></i> {{ $claim->days_open }} Days
                      </span>
                    @else
                      <span class="badge bg-light text-dark border">
                        {{ $claim->days_open }} Days
                      </span>
                    @endif
                  </td>

                  <td class="text-end">
                    <a href="{{ route('warranty.slip', $claim) }}" target="_blank" class="btn btn-sm btn-outline-secondary me-1" title="Print 80mm Claim Slip">
                      <i class="fe fe-printer"></i>
                    </a>
                    <a href="{{ route('warranty.show', $claim) }}" class="btn btn-sm btn-primary" title="View Details & Manage">
                      <i class="fe fe-eye"></i>
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center py-5 text-muted">
                    <i class="fe fe-shield fs-1 text-secondary d-block mb-2"></i>
                    No warranty claims found matching your filter criteria.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-3">
          {{ $claims->links() }}
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

