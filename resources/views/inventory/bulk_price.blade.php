@extends('layouts.admin')

@section('title', 'Bulk Price Modifier')
@section('page-title', 'Bulk Price & Profit Margin Modifier')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ url('/products') }}">Inventory</a></li>
  <li class="breadcrumb-item active">Bulk Price Modifier</li>
@endsection

@section('content')
<div class="row">
  <!-- Left Column: Controls & Rules (4 cols) -->
  <div class="col-lg-4">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fw-bold text-primary">
          <i class="fe fe-trending-up me-2"></i> Price Update Rules
        </h5>
      </div>
      <div class="card-body">
        <form id="bulkPriceForm" action="{{ route('inventory.bulk_price.update') }}" method="POST">
          @csrf

          <!-- Scope: Category -->
          <div class="mb-3">
            <label for="category_id" class="form-label fw-semibold">Target Product Category</label>
            <select name="category_id" id="category_id" class="form-select" onchange="fetchPreview()">
              <option value="">All Categories (Entire Catalog)</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->products_count }} Products)</option>
              @endforeach
            </select>
            <small class="text-muted">Choose a category or apply across all store products.</small>
          </div>

          <div class="mb-3">
            <label for="brand_id" class="form-label fw-semibold">Brand</label>
            <select name="brand_id" id="brand_id" class="form-select" onchange="fetchPreview()">
              <option value="">All Brands</option>
              @foreach($brands as $brand)
                <option value="{{ $brand->id }}">{{ $brand->name }} ({{ $brand->products_count }} Products)</option>
              @endforeach
            </select>
          </div>

          <!-- Modification Action Type -->
          <div class="mb-3">
            <label for="action_type" class="form-label fw-semibold">Adjustment Action <span class="text-danger">*</span></label>
            <select name="action_type" id="action_type" class="form-select" onchange="onActionTypeChange()" required>
              <option value="percentage_increase">Percentage Increase (+X% on Selling Price)</option>
              <option value="percentage_decrease">Percentage Discount (-X% on Selling Price)</option>
              <option value="fixed_increase">Fixed Amount Increase (+৳X flat)</option>
              <option value="fixed_decrease">Fixed Amount Decrease (-৳X flat)</option>
              <option value="target_margin">Target Profit Margin (% over Cost Price)</option>
            </select>
          </div>

          <!-- Value Input -->
          <div class="mb-3">
            <label for="value" class="form-label fw-semibold" id="valueLabel">Percentage Rate (%) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text" id="valuePrefix">%</span>
              <input type="number" step="0.01" min="0.01" name="value" id="value" class="form-control fs-5 fw-bold" value="5" oninput="fetchPreview()" required>
            </div>
            <small class="text-muted" id="valueHint">e.g. 5 for 5% price increase due to supplier price adjustments.</small>
          </div>

          <!-- Rounding Option -->
          <div class="mb-3">
            <label for="rounding" class="form-label fw-semibold">Price Rounding Rule</label>
            <select name="rounding" id="rounding" class="form-select" onchange="fetchPreview()">
              <option value="integer" selected>Round to nearest Integer (e.g. ৳150)</option>
              <option value="round_ten">Round to nearest 10 (e.g. ৳150, ৳160)</option>
              <option value="none">Exact Decimals (e.g. ৳152.50)</option>
            </select>
          </div>

          <!-- Notes -->
          <div class="mb-3">
            <label for="notes" class="form-label fw-semibold">Operation Note</label>
            <input type="text" name="notes" id="notes" class="form-control" placeholder="e.g. Import duty hike / Ramadan discount">
          </div>

          <div class="pt-2 border-top">
            <button type="button" class="btn btn-outline-primary w-100 mb-2" onclick="fetchPreview()">
              <i class="fe fe-refresh-cw me-1"></i> Refresh Preview
            </button>
            <button type="submit" id="applyBtn" class="btn btn-success w-100 py-2 fw-bold shadow-sm" onclick="return confirm('Are you sure you want to update prices for all matching products? This cannot be undone.');">
              <i class="fe fe-check-circle me-1"></i> Apply Price Updates
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column: Live Impact Preview (8 cols) -->
  <div class="col-lg-8">
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
          <h5 class="card-title m-0 fw-bold text-dark">
            <i class="fe fe-eye me-2 text-primary"></i> Live Impact Preview
          </h5>
          <small class="text-muted">Simulate proposed price changes before committing</small>
        </div>
        <span class="badge bg-primary text-white fs-6 px-3 py-1" id="affectedBadge">
          Loading...
        </span>
      </div>

      <div class="card-body p-0">
        <div id="previewLoading" class="text-center py-5">
          <div class="spinner-border text-primary" role="status"></div>
          <p class="text-muted small mt-2">Calculating proposed prices...</p>
        </div>

        <div class="table-responsive" id="previewTableContainer" style="display: none; max-height: 560px; overflow-y: auto;">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light sticky-top">
              <tr>
                <th>Product & Code</th>
                <th class="text-end">Cost</th>
                <th class="text-end">Current Price</th>
                <th class="text-end">Proposed Price</th>
                <th class="text-end">Difference</th>
                <th class="text-center">New Margin</th>
              </tr>
            </thead>
            <tbody id="previewBody">
            </tbody>
          </table>
        </div>

        <div id="previewEmpty" class="text-center py-5 text-muted" style="display: none;">
          <i class="fe fe-box fs-1 text-secondary d-block mb-2"></i>
          No products found matching the selected scope.
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let debounceTimeout = null;

  function onActionTypeChange() {
    const action = document.getElementById('action_type').value;
    const label = document.getElementById('valueLabel');
    const prefix = document.getElementById('valuePrefix');
    const hint = document.getElementById('valueHint');

    if (action === 'percentage_increase' || action === 'percentage_decrease') {
      label.innerText = 'Percentage Rate (%) *';
      prefix.innerText = '%';
      hint.innerText = 'e.g. 5 for 5% adjustment';
    } else if (action === 'fixed_increase' || action === 'fixed_decrease') {
      label.innerText = 'Flat Amount (৳) *';
      prefix.innerText = '৳';
      hint.innerText = 'e.g. 100 for ৳100 flat price adjustment';
    } else if (action === 'target_margin') {
      label.innerText = 'Target Profit Margin (%) *';
      prefix.innerText = '%';
      hint.innerText = 'e.g. 20 sets retail price to Cost + 20% margin';
    }

    fetchPreview();
  }

  function fetchPreview() {
    clearTimeout(debounceTimeout);
    debounceTimeout = setTimeout(() => {
      executePreview();
    }, 300);
  }

  async function executePreview() {
    const categoryId = document.getElementById('category_id').value;
    const actionType = document.getElementById('action_type').value;
    const value = document.getElementById('value').value;
    const rounding = document.getElementById('rounding').value;

    if (!value || parseFloat(value) <= 0) return;

    document.getElementById('previewLoading').style.display = 'block';
    document.getElementById('previewTableContainer').style.display = 'none';
    document.getElementById('previewEmpty').style.display = 'none';

    try {
      const res = await fetch('{{ route("inventory.bulk_price.preview") }}', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          category_id: categoryId ? parseInt(categoryId) : null,
          brand_id: document.getElementById('brand_id').value || null,
          action_type: actionType,
          value: parseFloat(value),
          rounding: rounding
        })
      });

      const data = await res.json();
      document.getElementById('previewLoading').style.display = 'none';

      if (!data.preview || data.preview.length === 0) {
        document.getElementById('previewEmpty').style.display = 'block';
        document.getElementById('affectedBadge').innerText = '0 Products Affected';
        document.getElementById('applyBtn').disabled = true;
        return;
      }

      document.getElementById('affectedBadge').innerText = `${data.total_affected} Products Affected`;
      document.getElementById('applyBtn').disabled = false;

      const tbody = document.getElementById('previewBody');
      tbody.innerHTML = '';

      data.preview.forEach(item => {
        const diff = item.difference;
        const diffText = diff >= 0 ? `+৳${diff.toFixed(2)}` : `-৳${Math.abs(diff).toFixed(2)}`;
        const diffBadgeClass = diff > 0 ? 'text-success fw-bold' : (diff < 0 ? 'text-danger fw-bold' : 'text-muted');

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>
            <div class="fw-bold text-dark text-truncate" style="max-width: 200px;">${item.name}</div>
            <small class="text-muted font-monospace">${item.code} | ${item.category}</small>
          </td>
          <td class="text-end text-muted">৳${item.cost_price.toFixed(2)}</td>
          <td class="text-end">৳${item.current_price.toFixed(2)}</td>
          <td class="text-end fw-bold text-primary fs-6">৳${item.new_price.toFixed(2)}</td>
          <td class="text-end ${diffBadgeClass}">${diffText}</td>
          <td class="text-center">
            <span class="badge ${item.new_margin >= 15 ? 'bg-success-lt text-success' : 'bg-warning-lt text-dark'}">
              ${item.new_margin}%
            </span>
          </td>
        `;
        tbody.appendChild(tr);
      });

      document.getElementById('previewTableContainer').style.display = 'block';

    } catch (err) {
      document.getElementById('previewLoading').style.display = 'none';
      document.getElementById('previewEmpty').style.display = 'block';
      document.getElementById('previewEmpty').innerText = 'Failed to load preview.';
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    executePreview();
  });
</script>
@endpush

