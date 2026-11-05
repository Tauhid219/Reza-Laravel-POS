@extends('layouts.admin')

@section('title', 'Claim Details: ' . $claim->claim_no)
@section('page-title', 'Claim Details: ' . $claim->claim_no)

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('warranty.index') }}">Warranty Desk</a></li>
  <li class="breadcrumb-item active">{{ $claim->claim_no }}</li>
@endsection

@section('page-actions')
  <div class="d-flex gap-2">
    <a href="{{ route('warranty.index') }}" class="btn btn-outline-secondary">
      <i class="fe fe-arrow-left me-1"></i> Claims List
    </a>
    <a href="{{ route('warranty.slip', $claim) }}" target="_blank" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
      <i class="fe fe-printer"></i>
      <span>Print 80mm Claim Slip</span>
    </a>
  </div>
@endsection

@section('content')
<div class="row">

  <!-- Left Column: Claim Details & Progress (8 cols) -->
  <div class="col-lg-8">

    <!-- Lifecycle Status Stepper Banner -->
    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div>
            <h3 class="fw-bold text-dark m-0">{{ $claim->claim_no }}</h3>
            <span class="text-muted small">Registered on {{ $claim->created_at->format('d M, Y h:i A') }} by {{ $claim->receiver?->name ?? 'Staff' }}</span>
          </div>
          <div>
            <span class="badge fs-6 px-3 py-2 {{ $claim->status_badge_class }}">
              {{ $claim->status_label }}
            </span>
          </div>
        </div>

        <!-- Stepper Visual -->
        <div class="row text-center steps-container">
          <!-- Step 1: Intake -->
          <div class="col-3 position-relative">
            <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center text-white bg-success mb-2" style="width: 36px; height: 36px;">
              <i class="fe fe-check"></i>
            </div>
            <div class="fw-bold small text-dark">Intake in Store</div>
            <small class="text-muted d-block">{{ $claim->created_at->format('d/m/Y') }}</small>
          </div>

          <!-- Step 2: Sent to Vendor -->
          @php $step2Done = in_array($claim->status, ['sent_to_supplier', 'received_from_supplier', 'ready_for_delivery', 'delivered_to_customer']); @endphp
          <div class="col-3 position-relative">
            <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center text-white {{ $step2Done ? 'bg-success' : 'bg-secondary' }} mb-2" style="width: 36px; height: 36px;">
              <i class="fe {{ $step2Done ? 'fe-check' : 'fe-truck' }}"></i>
            </div>
            <div class="fw-bold small {{ $step2Done ? 'text-dark' : 'text-muted' }}">With Supplier</div>
            <small class="text-muted d-block">{{ $claim->sent_to_supplier_at ? $claim->sent_to_supplier_at->format('d/m/Y') : 'Pending' }}</small>
          </div>

          <!-- Step 3: Service Done / Ready -->
          @php $step3Done = in_array($claim->status, ['received_from_supplier', 'ready_for_delivery', 'delivered_to_customer']); @endphp
          <div class="col-3 position-relative">
            <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center text-white {{ $step3Done ? 'bg-success' : 'bg-secondary' }} mb-2" style="width: 36px; height: 36px;">
              <i class="fe {{ $step3Done ? 'fe-check' : 'fe-box' }}"></i>
            </div>
            <div class="fw-bold small {{ $step3Done ? 'text-dark' : 'text-muted' }}">Ready for Pickup</div>
            <small class="text-muted d-block">{{ $claim->received_from_supplier_at ? $claim->received_from_supplier_at->format('d/m/Y') : 'Pending' }}</small>
          </div>

          <!-- Step 4: Handover / Delivered -->
          @php $step4Done = ($claim->status === 'delivered_to_customer'); @endphp
          <div class="col-3 position-relative">
            <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center text-white {{ $step4Done ? 'bg-success' : 'bg-secondary' }} mb-2" style="width: 36px; height: 36px;">
              <i class="fe {{ $step4Done ? 'fe-check' : 'fe-user-check' }}"></i>
            </div>
            <div class="fw-bold small {{ $step4Done ? 'text-dark' : 'text-muted' }}">Delivered</div>
            <small class="text-muted d-block">{{ $claim->delivered_at ? $claim->delivered_at->format('d/m/Y') : 'Pending' }}</small>
          </div>
        </div>

      </div>
    </div>

    <!-- Hardware & Claim Specification Card -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fw-bold"><i class="fe fe-cpu me-2 text-primary"></i> Hardware & Fault Details</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-sm-6">
            <div class="text-muted small">Product Item</div>
            <div class="fw-bold text-dark fs-5">{{ $claim->product->name }}</div>
            <div class="small text-muted">Code: <code>{{ $claim->product->code }}</code> | Category: {{ $claim->product->category?->name ?? 'General' }}</div>
          </div>

          <div class="col-sm-6">
            <div class="text-muted small">Serial Number / IMEI</div>
            <div class="d-flex align-items-center gap-2 mt-1">
              <span class="badge bg-purple text-white fs-6 px-2 py-1"><i class="fe fe-cpu me-1"></i> {{ $claim->serial_number }}</span>
            </div>
            @if($claim->productSerial?->warranty_expires_at)
              <div class="small text-muted mt-1">
                Warranty Expiry: <strong>{{ $claim->productSerial->warranty_expires_at->format('d M, Y') }}</strong>
                ({{ $claim->productSerial->daysRemainingWarranty() >= 0 ? $claim->productSerial->daysRemainingWarranty() . ' days left' : 'Expired' }})
              </div>
            @endif
          </div>

          <div class="col-12 border-top pt-3">
            <div class="text-muted small fw-semibold">Reported Defect / Issue:</div>
            <div class="p-3 bg-light rounded text-dark mt-1 border">
              {{ $claim->problem_description }}
            </div>
          </div>

          <div class="col-sm-6">
            <div class="text-muted small fw-semibold">Physical Condition:</div>
            <div class="text-dark">{{ $claim->physical_condition ?? 'Standard condition / No notes' }}</div>
          </div>

          <div class="col-sm-6">
            <div class="text-muted small fw-semibold">Accessories Retained:</div>
            <div class="text-dark">{{ $claim->accessories_included ?? 'Device only' }}</div>
          </div>

          @if($claim->resolution_type)
            <div class="col-12 border-top pt-3">
              <div class="p-3 bg-teal-lt rounded border border-teal">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <h6 class="m-0 fw-bold text-teal text-uppercase"><i class="fe fe-check-circle me-1"></i> Resolution: {{ $claim->resolution_type }}</h6>
                  <span class="small text-muted">Resolved on {{ $claim->received_from_supplier_at?->format('d M, Y') }}</span>
                </div>
                @if($claim->new_serial_number)
                  <div class="mt-2">
                    <span class="fw-semibold text-dark">Replacement Serial Number:</span>
                    <span class="badge bg-success text-white fs-6 font-monospace px-2 py-1 ms-1">{{ $claim->new_serial_number }}</span>
                  </div>
                @endif
                @if($claim->resolution_notes)
                  <p class="small text-dark mb-0 mt-2"><strong>Notes:</strong> {{ $claim->resolution_notes }}</p>
                @endif
              </div>
            </div>
          @endif

          @if($claim->notes)
            <div class="col-12 border-top pt-3">
              <div class="text-muted small fw-semibold">Internal Remarks / History:</div>
              <pre class="bg-light p-2 rounded small text-secondary mt-1 mb-0 border" style="white-space: pre-wrap;">{{ $claim->notes }}</pre>
            </div>
          @endif
        </div>
      </div>
    </div>

  </div>

  <!-- Right Column: Status Actions & Contact Info (4 cols) -->
  <div class="col-lg-4">

    <!-- Action Card -->
    <div class="card shadow-sm mb-4 border-top border-primary" style="border-top-width: 4px !important;">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fw-bold text-primary"><i class="fe fe-activity me-1"></i> Claim Action Desk</h5>
      </div>
      <div class="card-body">

        @if($claim->status === 'received_in_store')
          <div class="alert alert-warning py-2 mb-3 small">
            <i class="fe fe-box me-1"></i> <strong>Item In Store:</strong> Awaiting vendor dispatch or in-house inspection.
          </div>

          <!-- Dispatch to Supplier Modal Trigger -->
          <button type="button" class="btn btn-primary w-100 py-2 fw-semibold mb-2" data-toggle="modal" data-target="#dispatchModal">
            <i class="fe fe-truck me-1"></i> Dispatch to Supplier / Service
          </button>

          <!-- Direct Handover Trigger (In case store fixed it directly) -->
          <button type="button" class="btn btn-outline-success w-100 py-2 small" data-toggle="modal" data-target="#receiveModal">
            <i class="fe fe-check-circle me-1"></i> Mark Resolved in Store
          </button>

        @elseif($claim->status === 'sent_to_supplier')
          <div class="alert alert-info py-2 mb-3 small">
            <i class="fe fe-truck me-1"></i> <strong>With Supplier:</strong> {{ $claim->supplier?->name ?? 'Distributor' }}<br>
            Sent on: {{ $claim->sent_to_supplier_at?->format('d M, Y') }}<br>
            @if($claim->supplier_challan_no)
              Challan / Ref: <code>{{ $claim->supplier_challan_no }}</code>
            @endif
          </div>

          <!-- Receive Unit from Supplier Modal Trigger -->
          <button type="button" class="btn btn-success w-100 py-2 fw-semibold shadow-sm" data-toggle="modal" data-target="#receiveModal">
            <i class="fe fe-inbox me-1"></i> Receive from Supplier (Done)
          </button>

        @elseif($claim->status === 'ready_for_delivery')
          <div class="alert alert-success py-2 mb-3 small">
            <i class="fe fe-check-circle me-1"></i> <strong>Ready for Customer Pickup:</strong> Unit is ready in store.
          </div>

          <!-- Deliver to Customer Trigger -->
          <form action="{{ route('warranty.deliver', $claim) }}" method="POST" onsubmit="return confirm('Confirm handover of device to customer? This will close the RMA claim ticket.');">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-semibold">Handover / Release Note:</label>
              <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Verified working with customer, power cord returned">
            </div>
            <button type="submit" class="btn btn-success w-100 py-2 fw-bold shadow-sm">
              <i class="fe fe-user-check me-1"></i> Complete Handover to Customer
            </button>
          </form>

        @elseif($claim->status === 'delivered_to_customer')
          <div class="alert alert-success py-3 text-center mb-0">
            <i class="fe fe-check-circle fs-2 d-block mb-1 text-success"></i>
            <h6 class="fw-bold mb-1">Claim Ticket Closed</h6>
            <div class="small text-muted">Delivered to customer on {{ $claim->delivered_at?->format('d M, Y h:i A') }}</div>
            <div class="small text-muted">Handed over by: {{ $claim->deliverer?->name ?? 'Staff' }}</div>
          </div>
        @endif

      </div>
    </div>

    <!-- Customer Card -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fw-bold"><i class="fe fe-user me-2 text-primary"></i> Customer Details</h5>
      </div>
      <div class="card-body">
        <h5 class="fw-bold text-dark mb-1">{{ $claim->customer_name }}</h5>
        <div class="text-primary fw-semibold mb-2"><i class="fe fe-phone me-1"></i> {{ $claim->customer_phone }}</div>
        @if($claim->customer)
          <div class="small text-muted mb-1"><strong>Company:</strong> {{ $claim->customer->company_name ?? 'Individual' }}</div>
          @if($claim->customer->address)
            <div class="small text-muted"><strong>Address:</strong> {{ $claim->customer->address }}</div>
          @endif
        @endif
        @if($claim->order)
          <div class="border-top pt-2 mt-2 small">
            <span class="text-muted">Sale Invoice:</span>
            <a href="{{ route('orders.show', $claim->order) }}" class="fw-bold text-primary font-monospace ms-1">{{ $claim->order->invoice_no }}</a>
          </div>
        @endif
      </div>
    </div>

    <!-- Distributor / Supplier Card -->
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fw-bold"><i class="fe fe-truck me-2 text-primary"></i> Supplier Service Info</h5>
      </div>
      <div class="card-body">
        @if($claim->supplier)
          <h5 class="fw-bold text-dark mb-1">{{ $claim->supplier->name }}</h5>
          <div class="small text-muted mb-1"><i class="fe fe-phone me-1"></i> {{ $claim->supplier->phone }}</div>
          @if($claim->supplier->address)
            <div class="small text-muted">{{ $claim->supplier->address }}</div>
          @endif
          @if($claim->supplier_challan_no)
            <div class="mt-2 small p-2 bg-light rounded border">
              <strong>Challan / Ref No:</strong> <code>{{ $claim->supplier_challan_no }}</code>
            </div>
          @endif
        @else
          <p class="text-muted small mb-0">No supplier assigned yet.</p>
        @endif
      </div>
    </div>

  </div>

</div>

<!-- Modal 1: Dispatch to Supplier -->
<div class="modal fade" id="dispatchModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form action="{{ route('warranty.send_to_supplier', $claim) }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="fe fe-truck me-2 text-primary"></i> Dispatch Claim to Supplier</h5>
          <button type="button" class="btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="supplier_id" class="form-label fw-semibold">Supplier / Service Center <span class="text-danger">*</span></label>
            <select name="supplier_id" id="supplier_id" class="form-select" required>
              <option value="">Select Supplier</option>
              @foreach($suppliers as $s)
                <option value="{{ $s->id }}" {{ $claim->supplier_id == $s->id ? 'selected' : '' }}>
                  {{ $s->name }} ({{ $s->company_name ?? 'Vendor' }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label for="supplier_challan_no" class="form-label fw-semibold">Vendor Delivery Challan / Gate Pass #</label>
            <input type="text" name="supplier_challan_no" id="supplier_challan_no" class="form-control" placeholder="e.g. CH-2026-987" value="{{ $claim->supplier_challan_no }}">
          </div>
          <div class="mb-3">
            <label for="dispatch_notes" class="form-label fw-semibold">Dispatch Notes</label>
            <textarea name="notes" id="dispatch_notes" class="form-control" rows="2" placeholder="e.g. Sent via courier / Delivery person Tanvir"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Confirm Dispatch</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal 2: Receive from Supplier -->
<div class="modal fade" id="receiveModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form action="{{ route('warranty.receive_from_supplier', $claim) }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title"><i class="fe fe-check-circle me-2 text-success"></i> Receive Serviced Unit</h5>
          <button type="button" class="btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="resolution_type" class="form-label fw-semibold">Service Resolution <span class="text-danger">*</span></label>
            <select name="resolution_type" id="resolution_type" class="form-select" onchange="toggleNewSerialInput(this.value)" required>
              <option value="repaired">Repaired (Same Serial Working)</option>
              <option value="replaced">Replaced (New Serial Number)</option>
              <option value="refunded">Refunded / Credit Note</option>
              <option value="rejected">Rejected by Vendor (Warranty Void)</option>
            </select>
          </div>
          <div class="mb-3" id="newSerialContainer" style="display: none;">
            <label for="new_serial_number" class="form-label fw-semibold">New Replacement Serial Number <span class="text-danger">*</span></label>
            <input type="text" name="new_serial_number" id="new_serial_number" class="form-control font-monospace" placeholder="Scan or type new serial number...">
          </div>
          <div class="mb-3">
            <label for="resolution_notes" class="form-label fw-semibold">Service Center Findings / Remarks</label>
            <textarea name="resolution_notes" id="resolution_notes" class="form-control" rows="2" placeholder="e.g. Motherboard BIOS chip replaced, stress tested ok"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Update to Ready for Pickup</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function toggleNewSerialInput(val) {
    const container = document.getElementById('newSerialContainer');
    const input = document.getElementById('new_serial_number');
    if (val === 'replaced') {
      container.style.display = 'block';
      input.required = true;
    } else {
      container.style.display = 'none';
      input.required = false;
    }
  }
</script>
@endpush

