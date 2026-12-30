@extends('layouts.admin')

@section('title', 'Products Catalog')
@section('page-title', 'Products Catalog')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/products') }}">Inventory</a></li>
  <li class="breadcrumb-item active">Products</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('products.barcode') }}" class="btn btn-outline-secondary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-printer"></i>
      <span>Print Barcodes</span>
    </a>
    <a href="{{ route('products.create') }}" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-plus-circle"></i>
      <span>Add Product</span>
    </a>
  </div>
@endsection

@section('content')
<div class="row">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('products.index') }}" class="row g-2 pt-1 pb-3 mb-2 border-bottom align-items-end">
          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Search Product</label>
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
              <input type="text" name="search" class="form-control" placeholder="Search by name or barcode..." value="{{ request('search') }}">
            </div>
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-semibold text-muted">Category</label>
            <select name="category_id" class="form-select">
              <option value="">All Categories</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                  {{ $category->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted">Tracking Type</label>
            <select name="is_serial_tracked" class="form-select">
              <option value="">All Products</option>
              <option value="1" {{ request('is_serial_tracked') === '1' ? 'selected' : '' }}>Serial / IMEI Tracked</option>
              <option value="0" {{ request('is_serial_tracked') === '0' ? 'selected' : '' }}>Standard (No SN)</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted">Brand</label>
            <select name="brand_id" class="form-select">
              <option value="">All Brands</option>
              @foreach($brands as $brand)<option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>@endforeach
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label small fw-semibold text-muted">Stock Status</label>
            <select name="stock_status" class="form-select">
              <option value="">All Stock Levels</option>
              <option value="in" {{ request('stock_status') === 'in' ? 'selected' : '' }}>In Stock (>0)</option>
              <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>Low Stock (≤ Alert Qty)</option>
              <option value="out" {{ request('stock_status') === 'out' ? 'selected' : '' }}>Out of Stock (0)</option>
            </select>
          </div>

          <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary w-100">
              <i class="fe fe-filter me-1"></i> Filter
            </button>
            @if(request()->anyFilled(['search', 'category_id', 'brand_id', 'is_serial_tracked', 'stock_status']))
              <a href="{{ route('products.index') }}" class="btn btn-outline-secondary" title="Clear Filters">
                <i class="fe fe-x"></i>
              </a>
            @endif
          </div>
        </form>

        <!-- Product Table -->
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" style="width: 50px;">Image</th>
                <th scope="col">Product & Code</th>
                <th scope="col">Category & Tracking</th>
                <th scope="col" class="text-end">Cost Price</th>
                <th scope="col" class="text-end">Selling Price</th>
                <th scope="col" class="text-center">Stock</th>
                <th scope="col" class="text-center">Status</th>
                <th scope="col" class="text-end" style="width: 140px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($products as $product)
                <tr>
                  <td>
                    @if($product->image)
                      <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;">
                    @else
                      <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                        <i class="fe fe-image fs-5"></i>
                      </div>
                    @endif
                  </td>

                  <td>
                    <div class="fw-bold text-dark">{{ $product->name }}</div>
                    <div class="small text-muted d-flex align-items-center gap-1 mt-1">
                      <i class="fe fe-maximize-2"></i>
                      <code>{{ $product->code }}</code>
                    </div>
                  </td>

                  <td>
                    <div class="d-flex flex-column gap-1">
                      <span class="badge bg-light text-dark border w-fit">
                        {{ $product->category->name ?? 'Uncategorized' }}
                      </span>
                      @if($product->is_serial_tracked)
                        <div class="d-flex align-items-center gap-1">
                          <span class="badge bg-purple text-white">
                            <i class="fe fe-cpu me-1"></i> SN Tracked
                          </span>
                          @if($product->warranty_months > 0)
                            <span class="badge bg-info-lt" title="Customer Warranty">
                              {{ $product->warranty_months }}M Warranty
                            </span>
                          @endif
                          <button type="button" class="btn btn-xs btn-outline-info py-0 px-1" onclick="viewProductSerials({{ $product->id }}, '{{ addslashes($product->name) }}')" title="View in-stock serial numbers">
                            <i class="fe fe-list me-1"></i> {{ $product->in_stock_serials_count ?? $product->availableSerials()->count() }} in stock
                          </button>
                        </div>
                      @endif
                    </div>
                  </td>

                  <td class="text-end text-muted">
                    ৳{{ number_format($product->cost_price, 2) }}
                  </td>

                  <td class="text-end fw-bold text-success">
                    ৳{{ number_format($product->selling_price, 2) }}
                  </td>

                  <td class="text-center">
                    @if($product->stock_quantity <= 0)
                      <span class="badge bg-danger">Out of Stock</span>
                    @elseif($product->isLowStock())
                      <span class="badge bg-warning text-dark border border-warning">
                        {{ $product->stock_quantity }} {{ $product->unit->short_name ?? 'pcs' }} (Low)
                      </span>
                    @else
                      <span class="badge bg-success-lt text-success border border-success-lt">
                        {{ $product->stock_quantity }} {{ $product->unit->short_name ?? 'pcs' }}
                      </span>
                    @endif
                  </td>

                  <td class="text-center">
                    @if($product->status)
                      <span class="badge bg-success">Active</span>
                    @else
                      <span class="badge bg-secondary">Inactive</span>
                    @endif
                  </td>

                  <td class="text-end">
                    <a href="{{ route('products.barcode', ['product' => $product->id]) }}" class="btn btn-sm btn-outline-secondary me-1" title="Print Barcode">
                      <i class="fe fe-printer"></i>
                    </a>
                    <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary me-1" title="Edit">
                      <i class="fe fe-edit"></i>
                    </a>
                    <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                        <i class="fe fe-trash-2"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="fe fe-box fs-1 d-block mb-2 text-secondary"></i>
                    No products found matching your filter criteria.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="mt-3">
          {{ $products->links() }}
        </div>

      </div>
    </div>
  </div>
</div>

<!-- Modal: View In-Stock Serials -->
<div class="modal fade" id="serialsModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fe fe-cpu me-2 text-primary"></i>
          <span id="serialsModalTitle">Product Serials</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="serialsLoading" class="text-center py-4">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="text-muted small mt-2">Loading serial numbers...</p>
        </div>
        <div id="serialsContent" style="display: none;">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge bg-success-lt text-success" id="serialsCountBadge">0 Serials In Stock</span>
            <span class="badge bg-info-lt" id="serialsWarrantyBadge">12M Warranty</span>
          </div>
          <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
            <table class="table table-sm table-striped">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Serial / IMEI Number</th>
                  <th>Received Date</th>
                </tr>
              </thead>
              <tbody id="serialsTableBody">
              </tbody>
            </table>
          </div>
        </div>
        <div id="serialsEmpty" style="display: none;" class="text-center py-4 text-muted">
          <i class="fe fe-alert-circle fs-2 text-warning d-block mb-2"></i>
          No in-stock serial numbers registered for this product.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function viewProductSerials(productId, productName) {
    document.getElementById('serialsModalTitle').innerText = productName;
    document.getElementById('serialsLoading').style.display = 'block';
    document.getElementById('serialsContent').style.display = 'none';
    document.getElementById('serialsEmpty').style.display = 'none';

    // Show modal using jQuery or Bootstrap 5 modal
    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
      new bootstrap.Modal(document.getElementById('serialsModal')).show();
    } else if (typeof $ !== 'undefined') {
      $('#serialsModal').modal('show');
    }

    fetch(`/products/${productId}/serials`)
      .then(res => res.json())
      .then(data => {
        document.getElementById('serialsLoading').style.display = 'none';
        const serials = data.serials || [];

        if (serials.length === 0) {
          document.getElementById('serialsEmpty').style.display = 'block';
          return;
        }

        document.getElementById('serialsCountBadge').innerText = `${serials.length} Serials In Stock`;
        document.getElementById('serialsWarrantyBadge').innerText = `${data.warranty_months}M Warranty`;

        const tbody = document.getElementById('serialsTableBody');
        tbody.innerHTML = '';
        serials.forEach((sn, idx) => {
          const tr = document.createElement('tr');
          const date = sn.created_at ? new Date(sn.created_at).toLocaleDateString() : 'N/A';
          tr.innerHTML = `
            <td>${idx + 1}</td>
            <td><code class="fw-bold text-dark">${sn.serial_number}</code></td>
            <td class="small text-muted">${date}</td>
          `;
          tbody.appendChild(tr);
        });

        document.getElementById('serialsContent').style.display = 'block';
      })
      .catch(err => {
        document.getElementById('serialsLoading').style.display = 'none';
        document.getElementById('serialsEmpty').style.display = 'block';
        document.getElementById('serialsEmpty').innerHTML = `<span class="text-danger">Failed to load serials.</span>`;
      });
  }
</script>
@endpush
