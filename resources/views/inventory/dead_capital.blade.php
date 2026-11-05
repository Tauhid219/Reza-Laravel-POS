@extends('layouts.admin')

@section('title', 'Dead Capital Analyzer - "Money Sitting on a Shelf"')
@section('page-title', 'Dead Capital Analyzer ("Money Sitting on a Shelf")')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ url('/products') }}">Inventory</a></li>
  <li class="breadcrumb-item active">Dead Capital Analyzer</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('inventory.bulk_price') }}" class="btn btn-outline-primary d-flex align-items-center gap-1">
      <i class="fe fe-trending-up"></i>
      <span>Bulk Price Modifier</span>
    </a>
    <button type="button" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm" onclick="window.print()">
      <i class="fe fe-printer"></i>
      <span>Print Report</span>
    </button>
  </div>
@endsection

@section('content')
<!-- KPI Metric Cards -->
<div class="row row-cards mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-danger" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Total Dead Capital (Cost)</div>
      <div class="h2 m-0 font-weight-bold text-danger mt-1">৳{{ number_format($metrics['total_dead_capital'], 2) }}</div>
      <small class="text-muted mt-1 d-block"><i class="fe fe-alert-circle text-danger me-1"></i> Locked inventory funds</small>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-primary" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Potential Retail Value</div>
      <div class="h2 m-0 font-weight-bold text-primary mt-1">৳{{ number_format($metrics['potential_retail'], 2) }}</div>
      <small class="text-muted mt-1 d-block">Expected sales recovery</small>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-warning" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Stagnant SKUs</div>
      <div class="h2 m-0 font-weight-bold text-dark mt-1">{{ $metrics['stagnant_sku_count'] }} Items</div>
      <small class="text-muted mt-1 d-block">Zero sales in {{ $days }} days</small>
    </div>
  </div>

  <div class="col-sm-6 col-lg-3">
    <div class="card p-3 shadow-sm border-left border-secondary" style="border-left-width: 4px !important;">
      <div class="text-muted small fw-semibold text-uppercase">Units on Shelf</div>
      <div class="h2 m-0 font-weight-bold text-secondary mt-1">{{ (int) $metrics['total_stagnant_units'] }} Pcs</div>
      <small class="text-muted mt-1 d-block">Physical unsold stock</small>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between">
        <div>
          <h4 class="card-title m-0 fw-bold text-dark">
            <i class="fe fe-dollar-sign text-danger me-1"></i> Slow-Moving & Idle Inventory
          </h4>
          <small class="text-muted">Showing products with positive stock that have generated <strong>zero sales</strong> in the selected threshold.</small>
        </div>

        <!-- Quick Days Threshold Selector -->
        <div class="d-flex gap-1 mt-2 mt-sm-0">
          <span class="text-muted small me-2 align-self-center fw-semibold">Stagnant Window:</span>
          @foreach([30, 60, 90, 120, 180] as $d)
            <a href="{{ route('inventory.dead_capital', ['days' => $d, 'category_id' => request('category_id')]) }}" 
               class="btn btn-sm {{ $days == $d ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}">
              {{ $d }} Days
            </a>
          @endforeach
        </div>
      </div>

      <div class="card-body">
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('inventory.dead_capital') }}" class="row g-2 mb-3 pb-3 border-bottom align-items-end">
          <input type="hidden" name="days" value="{{ $days }}">

          <div class="col-md-5">
            <label class="form-label small fw-semibold text-muted">Category Filter</label>
            <select name="category_id" class="form-select">
              <option value="">All Categories</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                  {{ $category->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fe fe-filter me-1"></i> Filter Category
            </button>
            @if(request()->filled('category_id'))
              <a href="{{ route('inventory.dead_capital', ['days' => $days]) }}" class="btn btn-outline-secondary" title="Clear Filter">
                <i class="fe fe-x"></i>
              </a>
            @endif
          </div>
        </form>

        <!-- Stagnant Products Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Product & Code</th>
                <th>Category</th>
                <th class="text-center">Stock on Hand</th>
                <th class="text-end">Cost Price</th>
                <th class="text-end">Locked Capital</th>
                <th class="text-end">Retail Realization</th>
                <th class="text-center">Stagnant Period</th>
                <th class="text-end" style="width: 120px;">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($paginatedItems as $prod)
                <tr>
                  <td>
                    <div class="fw-bold text-dark">{{ $prod->name }}</div>
                    <small class="text-muted font-monospace">Code: {{ $prod->code }}</small>
                    @if($prod->is_serial_tracked)
                      <span class="badge bg-purple text-white ms-1" style="font-size: 10px;">SN Tracked</span>
                    @endif
                  </td>

                  <td>
                    <span class="badge bg-light text-dark border">
                      {{ $prod->category?->name ?? 'Uncategorized' }}
                    </span>
                  </td>

                  <td class="text-center fw-bold fs-6">
                    {{ (int) $prod->stock_quantity }} {{ $prod->unit?->short_name ?? 'pcs' }}
                  </td>

                  <td class="text-end text-muted">
                    ৳{{ number_format($prod->cost_price, 2) }}
                  </td>

                  <td class="text-end fw-bold text-danger fs-6">
                    ৳{{ number_format($prod->locked_capital, 2) }}
                  </td>

                  <td class="text-end text-success fw-semibold">
                    ৳{{ number_format($prod->potential_revenue, 2) }}
                  </td>

                  <td class="text-center">
                    <span class="badge {{ $prod->days_stagnant > 90 ? 'bg-danger text-white' : 'bg-warning text-dark' }}">
                      {{ $prod->days_stagnant }} Days Stagnant
                    </span>
                    <small class="text-muted d-block mt-1">
                      {{ $prod->last_sold_at ? 'Last sold: ' . $prod->last_sold_at->format('d M, Y') : 'Never sold since addition' }}
                    </small>
                  </td>

                  <td class="text-end">
                    <a href="{{ route('products.edit', $prod) }}" class="btn btn-sm btn-outline-primary" title="Edit Selling Price for Clearance">
                      <i class="fe fe-tag me-1"></i> Discount
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="fe fe-check-circle fs-1 text-success d-block mb-2"></i>
                    Excellent! No dead capital products found with zero sales in the past {{ $days }} days.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-3">
          {{ $paginatedItems->links() }}
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

