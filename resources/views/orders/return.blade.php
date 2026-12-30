@extends('layouts.admin')

@section('title', 'Return Items')
@section('page-title', 'Return Items - '.$order->invoice_no)

@section('breadcrumb')
  <span>{{ $order->customer->name }} · sold {{ $order->order_date->format('d M Y') }}</span>
@endsection

@section('page-actions')
  <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">Back to Sale</a>
@endsection

@section('content')
@php $factor = $order->subtotal > 0 ? $order->total_amount / $order->subtotal : 0; @endphp
<form method="POST" action="{{ route('orders.return.store', $order) }}" class="card" onsubmit="return confirm('Save this return?')">
  @csrf
  <div class="table-responsive">
    <table class="table card-table table-vcenter">
      <thead><tr><th>Item</th><th class="text-right">Paid per Unit</th><th class="text-center">Can Return</th><th style="width:140px">Return Qty</th><th>Condition</th></tr></thead>
      <tbody>
        @foreach($order->items as $item)
          @php $unit = $item->quantity > 0 ? $item->subtotal / $item->quantity * $factor : 0; @endphp
          <tr>
            <td><strong>{{ $item->product_name }}</strong>@if($item->serial_number)<div class="small text-muted">SN: {{ $item->serial_number }}</div>@endif</td>
            <td class="text-right">৳{{ number_format($unit, 2) }}</td>
            <td class="text-center">{{ $item->returnableQuantity() }}</td>
            <td><input type="number" class="form-control js-qty" data-unit="{{ $unit }}" name="items[{{ $item->id }}][quantity]" min="0" max="{{ $item->returnableQuantity() }}" step="{{ $item->serial_number ? 1 : 0.01 }}" value="{{ old("items.{$item->id}.quantity", 0) }}" @disabled($item->returnableQuantity() <= 0)></td>
            <td>
              <select class="form-select" name="items[{{ $item->id }}][restock]">
                <option value="1">Good: put back in stock</option>
                <option value="0" @selected(old("items.{$item->id}.restock") === '0')>Damaged: do not restock</option>
              </select>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-4">@include('partials.payment-method', ['name' => 'refund_method', 'label' => 'Refund By'])</div>
      <div class="col-md-8">
        <label class="form-label" for="reason">Reason</label>
        <input id="reason" name="reason" class="form-control" maxlength="255" value="{{ old('reason') }}" required>
      </div>
    </div>
    <p class="text-muted mt-3 mb-0">Prices include this invoice's discount and VAT.
      @if($order->due_amount > 0) This invoice still has a due of <strong>৳{{ number_format($order->due_amount, 2) }}</strong>, which is cleared before any money is refunded.@endif</p>
  </div>
  <div class="card-footer d-flex justify-content-between align-items-center">
    <div>Return value: <strong>৳<span id="returnTotal">0.00</span></strong> &nbsp; Refund to customer: <strong class="text-danger">৳<span id="refundTotal">0.00</span></strong></div>
    <button class="btn btn-primary">Save Return</button>
  </div>
</form>
@endsection

@push('scripts')
<script>
  (function () {
    const due = {{ (float) $order->due_amount }};
    const inputs = document.querySelectorAll('.js-qty');
    function update() {
      let total = 0;
      inputs.forEach(i => total += (parseFloat(i.value) || 0) * parseFloat(i.dataset.unit));
      document.getElementById('returnTotal').textContent = total.toFixed(2);
      document.getElementById('refundTotal').textContent = Math.max(0, total - due).toFixed(2);
    }
    inputs.forEach(i => i.addEventListener('input', update));
    update();
  })();
</script>
@endpush
