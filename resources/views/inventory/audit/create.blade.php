@extends('layouts.admin')

@section('title', 'Initiate Stock Audit')
@section('page-title', 'Initiate Physical Stock Audit')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('stock_audit.index') }}">Stock Audits</a></li>
  <li class="breadcrumb-item active">New Audit</li>
@endsection

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3">
        <h4 class="card-title fw-bold m-0 text-primary">
          <i class="fe fe-clipboard me-2"></i> Start Physical Inventory Count Session
        </h4>
      </div>

      <div class="card-body">
        <form action="{{ route('stock_audit.store') }}" method="POST">
          @csrf

          <div class="alert alert-info py-3 mb-4">
            <h6 class="fw-bold mb-1"><i class="fe fe-info me-1"></i> How Stock Audits Work:</h6>
            <p class="small mb-0">
              Initializing a stock audit creates a snapshot of your current system inventory. Your storekeeper can count physical shelf stock on the worksheet. The system will highlight surpluses (green) and shortages (red), calculate monetary variance, and let you reconcile stock with a single click.
            </p>
          </div>

          <!-- Scope: Category -->
          <div class="mb-4">
            <label for="category_id" class="form-label fw-semibold">Audit Scope (Department / Category) <span class="text-danger">*</span></label>
            <select name="category_id" id="category_id" class="form-select form-select-lg fs-6">
              <option value="">Full Store Audit (All {{ $totalProductsCount }} Products)</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->products_count }} Products)</option>
              @endforeach
            </select>
            <small class="text-muted">Tip: For regular weekly audits, select a specific category or aisle (e.g. RAM, Storage, Processors).</small>
          </div>

          <!-- Notes -->
          <div class="mb-4">
            <label for="notes" class="form-label fw-semibold">Audit Notes / Session Purpose</label>
            <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="e.g. End of Month October 2026 physical audit / Rack A & B count..."></textarea>
          </div>

          <div class="d-flex justify-content-end gap-2 border-top pt-3">
            <a href="{{ route('stock_audit.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
              <i class="fe fe-play me-1"></i> Initialize Count Worksheet
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

