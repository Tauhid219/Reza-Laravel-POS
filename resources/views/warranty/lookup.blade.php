@extends('layouts.admin')

@section('title', '"Look It Up" - Warranty & Serial Verification')
@section('page-title', '"Look It Up" Warranty Search')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('warranty.index') }}">Warranty Desk</a></li>
  <li class="breadcrumb-item active">Look It Up</li>
@endsection

@section('page-actions')
  <a href="{{ route('warranty.index') }}" class="btn btn-outline-secondary">
    <i class="fe fe-arrow-left me-1"></i> Back to Claims Desk
  </a>
@endsection

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-10">

    <!-- Search Hero Card -->
    <div class="card shadow-sm mb-4">
      <div class="card-body p-4 text-center">
        <h3 class="fw-bold text-dark mb-1"><i class="fe fe-search text-primary me-2"></i> Serial & Warranty Verification</h3>
        <p class="text-muted small mb-3">Instant look up by Hardware Serial / IMEI Number, Invoice Number (INV-XXXX), or Customer Phone</p>

        <form method="GET" action="{{ route('warranty.lookup') }}" class="row justify-content-center">
          <div class="col-md-8">
            <div class="input-group input-group-lg shadow-sm">
              <span class="input-group-text bg-white"><i class="fe fe-maximize-2"></i></span>
              <input type="text" name="query" class="form-control" placeholder="Scan or enter Serial / IMEI, Invoice #, or Mobile..." value="{{ $term }}" autofocus autocomplete="off" required>
              <button type="submit" class="btn btn-primary px-4 fw-bold">
                <i class="fe fe-search me-1"></i> Look It Up
              </button>
            </div>
            <div class="small text-muted mt-2 d-flex justify-content-center gap-3">
              <span><i class="fe fe-check me-1 text-success"></i> Realtime warranty status</span>
              <span><i class="fe fe-check me-1 text-success"></i> Invoice & sale details</span>
              <span><i class="fe fe-check me-1 text-success"></i> 1-Click claim intake</span>
            </div>
          </div>
        </form>
      </div>
    </div>

    @if(!empty($term))
      <!-- Search Results Section -->
      @if($results->isEmpty())
        <div class="card shadow-sm text-center py-5">
          <div class="card-body">
            <i class="fe fe-alert-octagon fs-1 text-warning d-block mb-2"></i>
            <h4 class="fw-bold text-dark mb-1">No Matching Hardware Record Found</h4>
            <p class="text-muted mb-3">No sold serial number, invoice, or registered item was found matching: <code>{{ $term }}</code></p>
            <div class="d-flex justify-content-center gap-2">
              <a href="{{ route('warranty.create', ['serial_number' => $term]) }}" class="btn btn-primary">
                <i class="fe fe-plus-circle me-1"></i> Create Manual RMA Claim
              </a>
              <a href="{{ route('warranty.lookup') }}" class="btn btn-outline-secondary">
                Clear Search
              </a>
            </div>
          </div>
        </div>
      @else
        <div class="mb-3 d-flex justify-content-between align-items-center">
          <h5 class="fw-bold text-dark mb-0">Found {{ $results->count() }} Matching Item(s)</h5>
          <span class="badge bg-light text-dark border">Query: {{ $term }}</span>
        </div>

        @foreach($results as $item)
          <div class="card shadow-sm mb-3 border-left {{ $item['is_under_warranty'] ? 'border-success' : 'border-danger' }}" style="border-left-width: 5px !important;">
            <div class="card-body p-4">
              <div class="row align-items-center">
                <!-- Product Details -->
                <div class="col-md-5">
                  <span class="badge bg-purple text-white mb-2">
                    <i class="fe fe-cpu me-1"></i> Serial: {{ $item['serial_number'] }}
                  </span>
                  <h4 class="fw-bold text-dark mb-1">{{ $item['product']?->name ?? 'Unknown Product' }}</h4>
                  <div class="small text-muted mb-2">
                    Code: <code>{{ $item['product']?->code ?? 'N/A' }}</code> | Category: {{ $item['product']?->category?->name ?? 'General' }}
                  </div>

                  <div class="p-2 rounded bg-light border small">
                    <div class="text-dark"><strong>Customer:</strong> {{ $item['customer_name'] }}</div>
                    <div class="text-muted"><strong>Phone:</strong> {{ $item['customer_phone'] }}</div>
                    @if($item['order'])
                      <div class="text-muted"><strong>Invoice:</strong> <a href="{{ route('orders.show', $item['order']) }}" class="text-primary font-monospace">{{ $item['order']->invoice_no }}</a></div>
                    @endif
                  </div>
                </div>

                <!-- Warranty Details & Countdown Badge -->
                <div class="col-md-4 text-center my-3 my-md-0 border-start border-end">
                  @if($item['is_under_warranty'])
                    <div class="badge bg-success-lt text-success p-2 px-3 fs-6 rounded-pill mb-2">
                      <i class="fe fe-shield text-success me-1"></i> Under Active Warranty
                    </div>
                    <h3 class="fw-bold text-success m-0">{{ $item['days_remaining'] }} Days Remaining</h3>
                  @else
                    <div class="badge bg-danger-lt text-danger p-2 px-3 fs-6 rounded-pill mb-2">
                      <i class="fe fe-x-circle text-danger me-1"></i> Warranty Expired
                    </div>
                    <h3 class="fw-bold text-danger m-0">Expired {{ abs($item['days_remaining']) }} Days Ago</h3>
                  @endif

                  <div class="small text-muted mt-2">
                    Sold Date: <strong>{{ $item['sale_date'] ? Carbon\Carbon::parse($item['sale_date'])->format('d M, Y') : 'N/A' }}</strong><br>
                    Warranty Valid Till: <strong>{{ $item['warranty_expires_at'] ? Carbon\Carbon::parse($item['warranty_expires_at'])->format('d M, Y') : 'No warranty' }}</strong>
                    ({{ $item['warranty_months'] }} Months)
                  </div>
                </div>

                <!-- Actions & Claim Button -->
                <div class="col-md-3 text-md-end text-center">
                  @php
                    $createParams = [
                      'serial_number' => $item['serial_number'],
                      'product_id' => $item['product']?->id,
                      'order_id' => $item['order']?->id,
                      'customer_id' => $item['customer']?->id,
                      'customer_name' => $item['customer_name'],
                      'customer_phone' => $item['customer_phone'],
                    ];
                  @endphp

                  <a href="{{ route('warranty.create', $createParams) }}" class="btn btn-primary w-100 py-2 fw-bold shadow-sm mb-2">
                    <i class="fe fe-shield me-1"></i> Initiate Warranty Claim
                  </a>

                  @if($item['order'])
                    <a href="{{ route('orders.invoice', $item['order']) }}" target="_blank" class="btn btn-outline-secondary btn-sm w-100 mb-1">
                      <i class="fe fe-file-text me-1"></i> View Original Invoice
                    </a>
                  @endif

                  @if($item['previous_claims']->isNotEmpty())
                    <button type="button" class="btn btn-outline-info btn-sm w-100" data-toggle="collapse" data-target="#claimHistory-{{ $loop->index }}">
                      <i class="fe fe-clock me-1"></i> Previous Claims ({{ $item['previous_claims']->count() }})
                    </button>
                  @endif
                </div>
              </div>

              <!-- Previous Claims Collapsible Section -->
              @if($item['previous_claims']->isNotEmpty())
                <div class="collapse mt-3 border-top pt-3" id="claimHistory-{{ $loop->index }}">
                  <h6 class="fw-bold text-dark small mb-2"><i class="fe fe-history me-1"></i> RMA Claims History for this Serial:</h6>
                  <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                      <thead class="table-light small">
                        <tr>
                          <th>Claim #</th>
                          <th>Received Date</th>
                          <th>Problem Description</th>
                          <th>Resolution</th>
                          <th>Status</th>
                        </tr>
                      </thead>
                      <tbody class="small">
                        @foreach($item['previous_claims'] as $prevClaim)
                          <tr>
                            <td><a href="{{ route('warranty.show', $prevClaim) }}" class="fw-bold text-primary">{{ $prevClaim->claim_no }}</a></td>
                            <td>{{ $prevClaim->created_at->format('d M, Y') }}</td>
                            <td>{{ Str::limit($prevClaim->problem_description, 60) }}</td>
                            <td>{{ $prevClaim->resolution_type ? ucfirst($prevClaim->resolution_type) : 'Pending' }}</td>
                            <td><span class="badge {{ $prevClaim->status_badge_class }}">{{ $prevClaim->status_label }}</span></td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                </div>
              @endif
            </div>
          </div>
        @endforeach
      @endif
    @endif

  </div>
</div>
@endsection

