@extends('layouts.admin')

@section('title', 'Stock Movements')
@section('page-title', 'Stock Movements')

@section('breadcrumb')
  <span>Every change to stock, with its reason</span>
@endsection

@section('page-actions')
  <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-secondary btn-sm"><i class="fe fe-download mr-1"></i> Excel (CSV)</a>
@endsection

@section('content')
<div class="card">
  <div class="card-body border-bottom">
    <form class="row align-items-end">
      <div class="col-md-4"><label class="form-label">Product</label><select name="product_id" class="form-select"><option value="">All products</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->name }} ({{ $p->code }})</option>@endforeach</select></div>
      <div class="col-md-2"><label class="form-label">Type</label><select name="type" class="form-select"><option value="">All</option>@foreach($types as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>@endforeach</select></div>
      <div class="col-md-2"><label class="form-label">From</label><input type="date" name="start_date" class="form-control" value="{{ request('start_date') }}"></div>
      <div class="col-md-2"><label class="form-label">To</label><input type="date" name="end_date" class="form-control" value="{{ request('end_date') }}"></div>
      <div class="col-md-2"><button class="btn btn-primary btn-block">Show</button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table card-table table-vcenter">
      <thead><tr><th>Time</th><th>Product</th><th>Type</th><th class="text-right">Change</th><th class="text-right">Stock After</th><th>Reference</th><th>User</th></tr></thead>
      <tbody>
        @forelse($movements as $m)
          <tr>
            <td class="text-nowrap">{{ $m->created_at->format('d M Y, h:i A') }}</td>
            <td>{{ $m->product->name }}<div class="small text-muted">{{ $m->product->code }}</div></td>
            <td>{{ ucfirst(str_replace('_', ' ', $m->type)) }}</td>
            <td class="text-right font-weight-bold {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
            <td class="text-right">{{ $m->balance_after }}</td>
            <td>{{ \App\Http\Controllers\HistoryController::referenceNumber($m->reference) }}<div class="small text-muted">{{ $m->note }}</div></td>
            <td>{{ $m->user?->name ?? 'System' }}</td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-5">No movements found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $movements->links() }}</div>
</div>
@endsection
