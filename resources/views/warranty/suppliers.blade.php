@extends('layouts.admin')

@section('title', 'Warranty Items With Suppliers')
@section('page-title', 'Dispatched Warranty Items (With Suppliers)')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('warranty.index') }}">Warranty Desk</a></li>
  <li class="breadcrumb-item active">With Suppliers</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('warranty.index') }}" class="btn btn-outline-secondary">
      <i class="fe fe-arrow-left me-1"></i> Store Claims Desk
    </a>
    <a href="{{ route('warranty.lookup') }}" class="btn btn-outline-primary">
      <i class="fe fe-search me-1"></i> Look It Up
    </a>
  </div>
@endsection

@section('content')
<div class="row">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-2 d-flex flex-wrap align-items-center justify-content-between">
        <ul class="nav nav-pills card-header-pills">
          <li class="nav-item">
            <a class="nav-link" href="{{ route('warranty.index') }}">
              <i class="fe fe-list me-1"></i> All Claims
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ route('warranty.index', ['status' => 'received_in_store']) }}">
              <i class="fe fe-box me-1"></i> Store Claims (Pending)
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="{{ route('warranty.suppliers') }}">
              <i class="fe fe-truck me-1"></i> With Suppliers ({{ $claims->total() }})
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="{{ route('warranty.index', ['status' => 'ready_for_delivery']) }}">
              <i class="fe fe-check-circle me-1"></i> Ready for Pickup
            </a>
          </li>
        </ul>
      </div>

      <div class="card-body">
        <!-- Filter Form -->
        <form method="GET" action="{{ route('warranty.suppliers') }}" class="row g-2 mb-3 pb-3 border-bottom align-items-end">
          <div class="col-md-5">
            <label class="form-label small fw-semibold text-muted">Search Dispatched Item</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Claim #, Serial No, or Challan Ref..." value="{{ request('search') }}">
            </div>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-semibold text-muted">Supplier / Vendor</label>
            <select name="supplier_id" class="form-select">
              <option value="">All Suppliers</option>
              @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                  {{ $supplier->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fe fe-filter me-1"></i> Filter
            </button>
            @if(request()->anyFilled(['search', 'supplier_id']))
              <a href="{{ route('warranty.suppliers') }}" class="btn btn-outline-secondary" title="Clear Filters">
                <i class="fe fe-x"></i>
              </a>
            @endif
          </div>
        </form>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Claim #</th>
                <th>Product & Serial</th>
                <th>Supplier / Distributor</th>
                <th>Challan / Ref No</th>
                <th>Sent Date</th>
                <th class="text-center">Days with Vendor</th>
                <th class="text-end" style="width: 140px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($claims as $claim)
                @php $daysSent = $claim->sent_to_supplier_at ? (int) $claim->sent_to_supplier_at->diffInDays(now()) : 0; @endphp
                <tr class="{{ $daysSent > 10 ? 'table-warning' : '' }}">
                  <td>
                    <a href="{{ route('warranty.show', $claim) }}" class="fw-bold text-primary font-monospace">
                      {{ $claim->claim_no }}
                    </a>
                    <div class="small text-muted">{{ $claim->customer_name }}</div>
                  </td>

                  <td>
                    <div class="fw-semibold text-dark">{{ $claim->product->name }}</div>
                    <div class="small mt-1">
                      <span class="badge bg-purple text-white"><i class="fe fe-cpu me-1"></i> SN:</span>
                      <code>{{ $claim->serial_number }}</code>
                    </div>
                  </td>

                  <td>
                    <div class="fw-bold text-dark">{{ $claim->supplier?->name ?? 'Unassigned' }}</div>
                    @if($claim->supplier?->phone)
                      <small class="text-muted"><i class="fe fe-phone me-1"></i>{{ $claim->supplier->phone }}</small>
                    @endif
                  </td>

                  <td>
                    @if($claim->supplier_challan_no)
                      <span class="badge bg-light text-dark border font-monospace">{{ $claim->supplier_challan_no }}</span>
                    @else
                      <span class="text-muted small">None</span>
                    @endif
                  </td>

                  <td>
                    <div class="small text-dark fw-semibold">
                      {{ $claim->sent_to_supplier_at ? $claim->sent_to_supplier_at->format('d M, Y') : 'N/A' }}
                    </div>
                    <small class="text-muted">{{ $claim->sent_to_supplier_at ? $claim->sent_to_supplier_at->format('h:i A') : '' }}</small>
                  </td>

                  <td class="text-center">
                    @if($daysSent > 10)
                      <span class="badge bg-danger text-white">
                        <i class="fe fe-alert-triangle me-1"></i> {{ $daysSent }} Days
                      </span>
                    @else
                      <span class="badge bg-info-lt">
                        {{ $daysSent }} Days
                      </span>
                    @endif
                  </td>

                  <td class="text-end">
                    <a href="{{ route('warranty.show', $claim) }}" class="btn btn-sm btn-primary">
                      <i class="fe fe-inbox me-1"></i> Receive Unit
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center py-5 text-muted">
                    <i class="fe fe-truck fs-1 text-secondary d-block mb-2"></i>
                    No items currently dispatched to suppliers.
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

