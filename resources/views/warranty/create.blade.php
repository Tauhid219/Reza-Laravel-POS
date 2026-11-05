@extends('layouts.admin')

@section('title', 'New Warranty Intake Claim')
@section('page-title', 'Create Warranty / RMA Claim')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
  <li class="breadcrumb-item"><a href="{{ route('warranty.index') }}">Warranty Desk</a></li>
  <li class="breadcrumb-item active">New Intake Claim</li>
@endsection

@section('content')
<div class="row justify-content-center">
  <div class="col-lg-10">
    <div class="card shadow-sm">
      <div class="card-header border-bottom py-3">
        <h4 class="card-title fw-bold m-0 text-primary">
          <i class="fe fe-shield me-2"></i> Hardware Warranty Intake Form
        </h4>
      </div>

      <div class="card-body">
        <form action="{{ route('warranty.store') }}" method="POST">
          @csrf

          @if(!empty($prefill['order_id']))
            <input type="hidden" name="order_id" value="{{ $prefill['order_id'] }}">
          @endif
          @if(!empty($prefill['customer_id']))
            <input type="hidden" name="customer_id" value="{{ $prefill['customer_id'] }}">
          @endif

          <!-- Row 1: Hardware Details -->
          <div class="row g-3 mb-4">
            <div class="col-12">
              <h6 class="text-uppercase text-muted fw-bold border-bottom pb-2 mb-3">1. Hardware & Serial Information</h6>
            </div>

            <!-- Product Selection -->
            <div class="col-md-6">
              <label for="product_id" class="form-label fw-semibold">Product Item <span class="text-danger">*</span></label>
              <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                <option value="">Select Hardware Product</option>
                @foreach($products as $prod)
                  <option value="{{ $prod->id }}" {{ old('product_id', $prefill['product_id']) == $prod->id ? 'selected' : '' }}>
                    {{ $prod->name }} (Code: {{ $prod->code }}) {{ $prod->warranty_months > 0 ? "— [{$prod->warranty_months}M Warranty]" : '' }}
                  </option>
                @endforeach
              </select>
              @error('product_id')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <!-- Serial / IMEI Number -->
            <div class="col-md-6">
              <label for="serial_number" class="form-label fw-semibold">Serial Number / IMEI <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="fe fe-cpu"></i></span>
                <input type="text" name="serial_number" id="serial_number" class="form-control font-monospace @error('serial_number') is-invalid @enderror" value="{{ old('serial_number', $prefill['serial_number']) }}" placeholder="Scan or type serial number..." required>
              </div>
              @error('serial_number')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>
          </div>

          <!-- Row 2: Customer Details -->
          <div class="row g-3 mb-4">
            <div class="col-12">
              <h6 class="text-uppercase text-muted fw-bold border-bottom pb-2 mb-3">2. Customer Contact Information</h6>
            </div>

            <div class="col-md-6">
              <label for="customer_name" class="form-label fw-semibold">Customer Name <span class="text-danger">*</span></label>
              <input type="text" name="customer_name" id="customer_name" class="form-control @error('customer_name') is-invalid @enderror" value="{{ old('customer_name', $prefill['customer_name']) }}" placeholder="Full customer or company name" required>
              @error('customer_name')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div class="col-md-6">
              <label for="customer_phone" class="form-label fw-semibold">Customer Phone / Mobile <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="fe fe-phone"></i></span>
                <input type="text" name="customer_phone" id="customer_phone" class="form-control @error('customer_phone') is-invalid @enderror" value="{{ old('customer_phone', $prefill['customer_phone']) }}" placeholder="e.g. 01700112233" required>
              </div>
              @error('customer_phone')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>
          </div>

          <!-- Row 3: Fault & Inspection Details -->
          <div class="row g-3 mb-4">
            <div class="col-12">
              <h6 class="text-uppercase text-muted fw-bold border-bottom pb-2 mb-3">3. Defect Description & Intake Condition</h6>
            </div>

            <!-- Problem Description -->
            <div class="col-12">
              <label for="problem_description" class="form-label fw-semibold">Reported Problem / Defect <span class="text-danger">*</span></label>
              <textarea name="problem_description" id="problem_description" class="form-control @error('problem_description') is-invalid @enderror" rows="3" placeholder="Describe the issue reported by the customer (e.g. No display on boot, fan making rattling noise, USB ports not working)..." required>{{ old('problem_description') }}</textarea>
              @error('problem_description')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <!-- Physical Condition -->
            <div class="col-md-6">
              <label for="physical_condition" class="form-label fw-semibold">Physical Condition of Device</label>
              <input type="text" name="physical_condition" id="physical_condition" class="form-control" value="{{ old('physical_condition') }}" placeholder="e.g. Minor scratches on bezel, seal intact, no liquid spill">
              <small class="text-muted">Protects store against pre-existing cosmetic damage claims.</small>
            </div>

            <!-- Accessories Included -->
            <div class="col-md-6">
              <label for="accessories_included" class="form-label fw-semibold">Accessories Received with Device</label>
              <input type="text" name="accessories_included" id="accessories_included" class="form-control" value="{{ old('accessories_included') }}" placeholder="e.g. Original Box, Power Brick, HDMI cable, SATA cord">
              <small class="text-muted">Itemize all cables/accessories retained for service dispatch.</small>
            </div>

            <!-- Supplier Assignment -->
            <div class="col-md-6 mt-3">
              <label for="supplier_id" class="form-label fw-semibold">Distributor / Vendor Service Center</label>
              <select name="supplier_id" id="supplier_id" class="form-select">
                <option value="">Select Vendor (Optional - Can assign later)</option>
                @foreach($suppliers as $supplier)
                  <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                    {{ $supplier->name }} ({{ $supplier->company_name ?? 'Importer/Vendor' }})
                  </option>
                @endforeach
              </select>
              <small class="text-muted">Distributor handling RMA service (e.g. Smart, UCC, Global Brand).</small>
            </div>

            <!-- Internal Notes -->
            <div class="col-md-6 mt-3">
              <label for="notes" class="form-label fw-semibold">Internal Service Notes</label>
              <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes') }}" placeholder="Optional internal remark or priority flag...">
            </div>
          </div>

          <!-- Submit Buttons -->
          <div class="d-flex justify-content-end gap-2 border-top pt-3">
            <a href="{{ route('warranty.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">
              <i class="fe fe-check-circle me-1"></i> Confirm Intake & Print Claim Slip
            </button>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>
@endsection

