@extends('layouts.admin')

@section('title', 'Audit Voucher: ' . $audit->audit_no)
@section('page-title', 'Stock Audit Adjustment Voucher')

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
    <button type="button" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm" onclick="window.print()">
      <i class="fe fe-printer"></i>
      <span>Print Voucher</span>
    </button>
  </div>
@endsection

@push('styles')
<style>
  @media print {
    body {
      background: transparent;
      padding: 0;
    }
    .header, .footer, .btn, .breadcrumb, .page-header, .navbar {
      display: none !important;
    }
    .card {
      border: none !important;
      box-shadow: none !important;
    }
    @page {
      size: A4 portrait;
      margin: 10mm 15mm;
    }
  }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-11">

    <!-- Voucher Sheet Card -->
    <div class="card shadow-sm p-4">
      <div class="card-body">

        <!-- Top Header -->
        <div class="row pb-4 mb-4 border-bottom align-items-center">
          <div class="col-sm-7">
            <h3 class="fw-bold text-primary mb-1">
              {{ \App\Models\Setting::get('company_name', 'REZA POS & SUPER STORE') }}
            </h3>
            <div class="text-muted small">{{ \App\Models\Setting::get('company_address', 'Dhanmondi, Dhaka, Bangladesh') }}</div>
            <div class="text-muted small">Hotline: {{ \App\Models\Setting::get('company_phone', '+880 1700-000000') }}</div>
          </div>
          <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
            <h4 class="fw-bold text-dark mb-1">STOCK ADJUSTMENT VOUCHER</h4>
            <div class="fw-bold font-monospace fs-5 text-primary">{{ $audit->audit_no }}</div>
            <div class="small text-muted">Audited On: {{ $audit->created_at->format('d M, Y') }}</div>
            <div class="mt-1">
              <span class="badge {{ $audit->status_badge_class }} fs-6">
                Status: {{ strtoupper($audit->status) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Meta Details -->
        <div class="row mb-4">
          <div class="col-sm-6">
            <table class="table table-sm table-borderless mb-0">
              <tr>
                <td class="text-muted fw-semibold" style="width: 35%;">Scope:</td>
                <td class="fw-bold text-dark">{{ $audit->category?->name ?? 'Entire Store Inventory' }}</td>
              </tr>
              <tr>
                <td class="text-muted fw-semibold">Auditor:</td>
                <td class="fw-bold text-dark">{{ $audit->user?->name ?? 'Staff' }}</td>
              </tr>
              @if($audit->notes)
              <tr>
                <td class="text-muted fw-semibold">Audit Notes:</td>
                <td class="text-secondary small">{{ $audit->notes }}</td>
              </tr>
              @endif
            </table>
          </div>
          <div class="col-sm-6">
            <table class="table table-sm table-borderless mb-0">
              <tr>
                <td class="text-muted fw-semibold" style="width: 40%;">Reconciled Date:</td>
                <td class="fw-bold text-dark">{{ $audit->reconciled_at ? $audit->reconciled_at->format('d M, Y h:i A') : 'Not yet reconciled' }}</td>
              </tr>
              <tr>
                <td class="text-muted fw-semibold">Reconciled By:</td>
                <td class="fw-bold text-dark">{{ $audit->reconciler?->name ?? 'N/A' }}</td>
              </tr>
            </table>
          </div>
        </div>

        <!-- Summary KPI Row -->
        <div class="row text-center mb-4 p-3 bg-light rounded border g-2">
          <div class="col-sm-3 col-6">
            <div class="text-muted small">Items Counted</div>
            <div class="fw-bold fs-5 text-dark">{{ $audit->total_items_audited }}</div>
          </div>
          <div class="col-sm-2 col-6">
            <div class="text-muted small">Surplus Items</div>
            <div class="fw-bold fs-5 text-success">+{{ $audit->surplus_count }}</div>
          </div>
          <div class="col-sm-2 col-6">
            <div class="text-muted small">Shortage Items</div>
            <div class="fw-bold fs-5 text-danger">-{{ $audit->shortage_count }}</div>
          </div>
          <div class="col-sm-2 col-6">
            <div class="text-muted small">Matched Items</div>
            <div class="fw-bold fs-5 text-secondary">{{ $audit->matched_count }}</div>
          </div>
          <div class="col-sm-3 col-12">
            <div class="text-muted small">Net Financial Variance</div>
            <div class="fw-bold fs-5 {{ $audit->total_variance_cost < 0 ? 'text-danger' : ($audit->total_variance_cost > 0 ? 'text-success' : 'text-dark') }}">
              {{ $audit->total_variance_cost < 0 ? '-৳' . number_format(abs($audit->total_variance_cost), 2) : '+৳' . number_format($audit->total_variance_cost, 2) }}
            </div>
          </div>
        </div>

        <!-- Discrepancy Breakdown Table -->
        <h5 class="fw-bold text-dark mb-3"><i class="fe fe-list me-1"></i> Audited Items & Inventory Adjustments</h5>
        <div class="table-responsive mb-4">
          <table class="table table-bordered table-sm align-middle">
            <thead class="table-light small">
              <tr>
                <th style="width: 40px;" class="text-center">#</th>
                <th>Product Description</th>
                <th class="text-center" style="width: 100px;">System Qty</th>
                <th class="text-center" style="width: 100px;">Counted Qty</th>
                <th class="text-center" style="width: 100px;">Variance</th>
                <th class="text-end" style="width: 110px;">Unit Cost</th>
                <th class="text-end" style="width: 120px;">Total Impact</th>
                <th style="width: 180px;">Reason & Note</th>
              </tr>
            </thead>
            <tbody>
              @foreach($audit->items as $index => $item)
                @php $variance = (float) $item->variance_quantity; @endphp
                <tr class="{{ $variance != 0 ? ($variance > 0 ? 'table-success-subtle' : 'table-danger-subtle') : '' }}">
                  <td class="text-center text-muted">{{ $index + 1 }}</td>
                  <td>
                    <div class="fw-bold text-dark">{{ $item->product->name }}</div>
                    <small class="text-muted font-monospace">Code: {{ $item->product->code }}</small>
                  </td>
                  <td class="text-center">{{ (int) $item->system_quantity }}</td>
                  <td class="text-center fw-bold">{{ (int) $item->physical_quantity }}</td>
                  <td class="text-center fw-bold {{ $variance > 0 ? 'text-success' : ($variance < 0 ? 'text-danger' : 'text-muted') }}">
                    {{ $variance > 0 ? "+{$variance}" : $variance }}
                  </td>
                  <td class="text-end">৳{{ number_format($item->unit_cost, 2) }}</td>
                  <td class="text-end fw-bold {{ $item->variance_cost < 0 ? 'text-danger' : ($item->variance_cost > 0 ? 'text-success' : 'text-muted') }}">
                    {{ $item->variance_cost < 0 ? '-৳' . number_format(abs($item->variance_cost), 2) : '+৳' . number_format($item->variance_cost, 2) }}
                  </td>
                  <td>
                    @if($variance != 0)
                      <span class="badge bg-light text-dark border">{{ $item->reason_label }}</span>
                      @if($item->notes)
                        <small class="text-muted d-block mt-1">{{ $item->notes }}</small>
                      @endif
                    @else
                      <span class="text-muted small">Matched</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <!-- Signatures Block -->
        <div class="row pt-5 mt-4">
          <div class="col-sm-4 text-center">
            <div class="border-top pt-2 fw-semibold small">
              Auditor / Storekeeper
            </div>
          </div>
          <div class="col-sm-4 text-center offset-sm-4">
            <div class="border-top pt-2 fw-semibold small">
              Store Manager / Authorized Sign
            </div>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>
@endsection

