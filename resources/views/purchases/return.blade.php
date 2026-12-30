@extends('layouts.admin')

@section('title', 'Return to Supplier')
@section('page-title', 'Return to Supplier - '.$purchase->purchase_no)

@section('breadcrumb')
  <span>{{ $purchase->supplier->name }}</span>
@endsection

@section('page-actions')
  <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-outline-secondary btn-sm">Back to Purchase</a>
@endsection

@section('content')
<form method="POST" action="{{ route('purchases.return.store', $purchase) }}" class="card" onsubmit="return confirm('Save this return?')">
  @csrf
  <div class="table-responsive">
    <table class="table card-table table-vcenter">
      <thead><tr><th>Item</th><th class="text-right">Cost</th><th class="text-center">Bought</th><th class="text-center">Returned</th><th class="text-center">In Stock</th><th style="width:240px">Return</th></tr></thead>
      <tbody>
        @foreach($purchase->items as $item)
          @php $max = min($item->quantity - $item->returned_quantity, $item->product->stock_quantity); @endphp
          <tr>
            <td class="font-weight-bold">{{ $item->product->name }}</td>
            <td class="text-right">৳{{ number_format($item->cost_price, 2) }}</td>
            <td class="text-center">{{ $item->quantity }}</td>
            <td class="text-center">{{ $item->returned_quantity }}</td>
            <td class="text-center">{{ $item->product->stock_quantity }}</td>
            <td>
              @if($item->product->is_serial_tracked)
                @forelse($item->serials as $serial)
                  <label class="d-block mb-1"><input type="checkbox" name="items[{{ $item->id }}][serials][]" value="{{ $serial->serial_number }}"> {{ $serial->serial_number }}</label>
                @empty
                  <span class="text-muted">No unit of this purchase is in stock</span>
                @endforelse
              @else
                <input type="number" class="form-control" name="items[{{ $item->id }}][quantity]" min="0" max="{{ $max }}" step="0.01" value="{{ old("items.{$item->id}.quantity", 0) }}">
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-4">@include('partials.payment-method', ['name' => 'refund_method', 'label' => 'Refund Received By', 'drawer' => 'into_drawer', 'drawerLabel' => 'Cash goes into my open drawer'])</div>
      <div class="col-md-8"><label class="form-label" for="reason">Reason</label><input id="reason" name="reason" class="form-control" maxlength="255" value="{{ old('reason') }}" required></div>
    </div>
    <p class="text-muted mt-3 mb-0">The value is first taken off the unpaid amount of this purchase (৳{{ number_format($purchase->due_amount, 2) }}). Only the rest counts as a refund.</p>
  </div>
  <div class="card-footer text-right"><button class="btn btn-primary">Save Return</button></div>
</form>
@endsection
