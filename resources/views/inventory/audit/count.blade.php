@extends('layouts.admin')

@section('title', 'Counting Worksheet: ' . $audit->audit_no)
@section('page-title', 'Stock Count Worksheet: ' . $audit->audit_no)

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('stock_audit.index') }}">Stock Audits</a></li>
  <li class="breadcrumb-item active">{{ $audit->audit_no }}</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('stock_audit.index') }}" class="btn btn-outline-secondary">
      <i class="fe fe-arrow-left me-1"></i> Audits List
    </a>
  </div>
@endsection

@section('content')
<form action="{{ route('stock_audit.update', $audit) }}" method="POST" id="countForm">
  @csrf
  @method('PUT')

  <!-- Audit Control Header Card -->
  <div class="card shadow-sm mb-3 sticky-top" style="top: 75px; z-index: 100;">
    <div class="card-body p-3">
      <div class="row align-items-center">
        <!-- Scope Details -->
        <div class="col-md-4">
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark fs-6 font-monospace">{{ $audit->audit_no }}</span>
            <span class="badge bg-light text-dark border">{{ $audit->category?->name ?? 'Full Catalog' }}</span>
          </div>
          <small class="text-muted d-block mt-1">Started on {{ $audit->created_at->format('d M, Y h:i A') }} by {{ $audit->user?->name }}</small>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="col-md-5 my-2 my-md-0">
          <div class="d-flex gap-2">
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
              <input type="text" id="filterInput" class="form-control" placeholder="Search product or code..." oninput="filterItems()">
            </div>
            <button type="button" class="btn btn-outline-danger text-nowrap" id="diffToggleBtn" onclick="toggleDifferencesOnly()">
              <i class="fe fe-eye me-1"></i> Show Me Differences
            </button>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="col-md-3 text-end d-flex gap-2 justify-content-end">
          <button type="submit" class="btn btn-outline-primary" title="Save counts without updating live stock">
            <i class="fe fe-save me-1"></i> Save Draft
          </button>
          <button type="button" class="btn btn-success fw-bold" onclick="submitReconciliation()">
            <i class="fe fe-check-circle me-1"></i> Reconcile Stock
          </button>
        </div>
      </div>

      <!-- Live Counters Bar -->
      <div class="row text-center mt-3 pt-2 border-top">
        <div class="col-3">
          <small class="text-muted">Total Items:</small>
          <div class="fw-bold fs-6" id="totalCountDisplay">{{ $audit->items->count() }}</div>
        </div>
        <div class="col-3">
          <small class="text-muted">Surpluses (+):</small>
          <div class="fw-bold fs-6 text-success" id="surplusCountDisplay">+0 Items</div>
        </div>
        <div class="col-3">
          <small class="text-muted">Shortages (-):</small>
          <div class="fw-bold fs-6 text-danger" id="shortageCountDisplay">-0 Items</div>
        </div>
        <div class="col-3">
          <small class="text-muted">Cost Impact:</small>
          <div class="fw-bold fs-6 text-primary" id="costImpactDisplay">৳0.00</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Items Worksheet Table -->
  <div class="card shadow-sm mb-4">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="worksheetTable">
          <thead class="table-light">
            <tr>
              <th style="width: 40px;">#</th>
              <th style="min-width: 250px;">Product Item & Code</th>
              <th class="text-center" style="width: 120px;">System Stock</th>
              <th class="text-center" style="width: 140px;">Physical Count <span class="text-danger">*</span></th>
              <th class="text-center" style="width: 120px;">Variance</th>
              <th style="width: 200px;">Variance Reason</th>
              <th style="min-width: 150px;">Item Notes</th>
            </tr>
          </thead>
          <tbody>
            @foreach($audit->items as $index => $item)
              @php
                $systemQty = (float) $item->system_quantity;
                $physicalQty = (float) $item->physical_quantity;
                $variance = $physicalQty - $systemQty;
              @endphp
              <tr class="audit-row" data-name="{{ strtolower($item->product->name) }}" data-code="{{ strtolower($item->product->code) }}" data-variance="{{ $variance }}">
                <td class="text-muted">{{ $index + 1 }}</td>

                <td>
                  <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                  <div class="fw-bold text-dark">{{ $item->product->name }}</div>
                  <small class="text-muted font-monospace">Code: {{ $item->product->code }}</small>
                  @if($item->product->is_serial_tracked)
                    <span class="badge bg-purple text-white ms-1" style="font-size: 9px;">SN Tracked</span>
                  @endif
                </td>

                <td class="text-center">
                  <span class="badge bg-light text-dark fs-6 px-2 py-1 border system-qty-badge">
                    {{ (int) $item->system_quantity }} {{ $item->product->unit?->short_name ?? 'pcs' }}
                  </span>
                  <input type="hidden" class="system-qty-val" value="{{ $item->system_quantity }}">
                  <input type="hidden" class="unit-cost-val" value="{{ $item->unit_cost }}">
                </td>

                <td class="text-center">
                  <input type="number" step="0.01" min="0" name="items[{{ $index }}][physical_quantity]" 
                         class="form-control form-control-sm text-center fw-bold fs-6 physical-input" 
                         value="{{ (int) $item->physical_quantity }}" 
                         oninput="onCountChange(this)" required>
                </td>

                <td class="text-center variance-cell">
                  @if($variance > 0)
                    <span class="badge bg-success-lt text-success fw-bold fs-6 variance-badge">+{{ $variance }}</span>
                  @elseif($variance < 0)
                    <span class="badge bg-danger-lt text-danger fw-bold fs-6 variance-badge">{{ $variance }}</span>
                  @else
                    <span class="badge bg-light text-muted border variance-badge">0</span>
                  @endif
                </td>

                <td>
                  <select name="items[{{ $index }}][reason]" class="form-select form-select-sm reason-select" style="{{ $variance == 0 ? 'opacity: 0.6;' : '' }}">
                    <option value="counting_error" {{ $item->reason === 'counting_error' ? 'selected' : '' }}>Counting Error</option>
                    <option value="damaged" {{ $item->reason === 'damaged' ? 'selected' : '' }}>Damaged / Broken</option>
                    <option value="theft_shrinkage" {{ $item->reason === 'theft_shrinkage' ? 'selected' : '' }}>Theft / Shrinkage</option>
                    <option value="supplier_variance" {{ $item->reason === 'supplier_variance' ? 'selected' : '' }}>Supplier Variance</option>
                    <option value="expired" {{ $item->reason === 'expired' ? 'selected' : '' }}>Expired / Obsolete</option>
                    <option value="other" {{ $item->reason === 'other' ? 'selected' : '' }}>Other Reason</option>
                  </select>
                </td>

                <td>
                  <input type="text" name="items[{{ $index }}][notes]" class="form-control form-control-sm" placeholder="Optional remark..." value="{{ $item->notes }}">
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</form>

<!-- Separate Form for Reconcile Submit -->
<form id="reconcileForm" action="{{ route('stock_audit.reconcile', $audit) }}" method="POST" style="display: none;">
  @csrf
</form>
@endsection

@push('scripts')
<script>
  let showDifferencesOnly = false;

  function onCountChange(input) {
    const row = input.closest('tr');
    const systemQty = parseFloat(row.querySelector('.system-qty-val').value) || 0;
    const physicalQty = parseFloat(input.value) || 0;
    const unitCost = parseFloat(row.querySelector('.unit-cost-val').value) || 0;

    const variance = physicalQty - systemQty;
    row.setAttribute('data-variance', variance);

    const varianceBadge = row.querySelector('.variance-badge');
    const reasonSelect = row.querySelector('.reason-select');

    if (variance > 0) {
      varianceBadge.className = 'badge bg-success-lt text-success fw-bold fs-6 variance-badge';
      varianceBadge.innerText = `+${variance}`;
      reasonSelect.style.opacity = '1';
    } else if (variance < 0) {
      varianceBadge.className = 'badge bg-danger-lt text-danger fw-bold fs-6 variance-badge';
      varianceBadge.innerText = `${variance}`;
      reasonSelect.style.opacity = '1';
    } else {
      varianceBadge.className = 'badge bg-light text-muted border variance-badge';
      varianceBadge.innerText = '0';
      reasonSelect.style.opacity = '0.6';
    }

    recalculateLiveSummary();

    if (showDifferencesOnly && variance === 0) {
      row.style.display = 'none';
    }
  }

  function recalculateLiveSummary() {
    let surpluses = 0;
    let shortages = 0;
    let costImpact = 0;

    document.querySelectorAll('.audit-row').forEach(row => {
      const variance = parseFloat(row.getAttribute('data-variance')) || 0;
      const unitCost = parseFloat(row.querySelector('.unit-cost-val').value) || 0;

      if (variance > 0) {
        surpluses++;
      } else if (variance < 0) {
        shortages++;
      }
      costImpact += (variance * unitCost);
    });

    document.getElementById('surplusCountDisplay').innerText = `+${surpluses} Items`;
    document.getElementById('shortageCountDisplay').innerText = `-${shortages} Items`;

    const impactDisplay = document.getElementById('costImpactDisplay');
    if (costImpact < 0) {
      impactDisplay.className = 'fw-bold fs-6 text-danger';
      impactDisplay.innerText = `-৳${Math.abs(costImpact).toFixed(2)}`;
    } else if (costImpact > 0) {
      impactDisplay.className = 'fw-bold fs-6 text-success';
      impactDisplay.innerText = `+৳${costImpact.toFixed(2)}`;
    } else {
      impactDisplay.className = 'fw-bold fs-6 text-muted';
      impactDisplay.innerText = '৳0.00';
    }
  }

  function toggleDifferencesOnly() {
    showDifferencesOnly = !showDifferencesOnly;
    const btn = document.getElementById('diffToggleBtn');

    if (showDifferencesOnly) {
      btn.className = 'btn btn-danger text-nowrap fw-bold';
      btn.innerHTML = '<i class="fe fe-eye-off me-1"></i> Show All Items';
    } else {
      btn.className = 'btn btn-outline-danger text-nowrap';
      btn.innerHTML = '<i class="fe fe-eye me-1"></i> Show Me Differences';
    }

    filterItems();
  }

  function filterItems() {
    const search = document.getElementById('filterInput').value.trim().toLowerCase();

    document.querySelectorAll('.audit-row').forEach(row => {
      const name = row.getAttribute('data-name');
      const code = row.getAttribute('data-code');
      const variance = parseFloat(row.getAttribute('data-variance')) || 0;

      const matchesSearch = !search || name.includes(search) || code.includes(search);
      const matchesDiff = !showDifferencesOnly || variance !== 0;

      if (matchesSearch && matchesDiff) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }

  function submitReconciliation() {
    if (confirm('Reconciliation will overwrite current POS inventory quantities with physical counts. Confirm reconciliation?')) {
      // First submit countForm to persist counts, then reconcile
      const countForm = document.getElementById('countForm');
      // Create hidden input to indicate reconcile action
      const hiddenInput = document.createElement('input');
      hiddenInput.type = 'hidden';
      hiddenInput.name = 'do_reconcile';
      hiddenInput.value = '1';
      countForm.appendChild(hiddenInput);

      // Change action to reconcile route
      countForm.action = '{{ route("stock_audit.reconcile", $audit) }}';
      countForm.method = 'POST';
      countForm.querySelector('input[name="_method"]').value = 'POST';
      countForm.submit();
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    recalculateLiveSummary();
  });
</script>
@endpush

