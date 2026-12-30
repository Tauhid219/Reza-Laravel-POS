@extends('layouts.admin')

@section('title', 'Month Closing & Tally')
@section('page-title', 'Month Closing & Tally')

@section('breadcrumb')
  <span>Lock finished months and hand the accounts to your accountant</span>
@endsection

@section('content')
<div class="row">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Close {{ $next->format('F Y') }}</h3></div>
      <div class="card-body">
        <p>{{ $lock ? 'The books are locked up to '.$lock->format('d M Y').'.' : 'No month has been closed yet.' }}</p>
        <table class="table table-sm">
          @foreach(['net_sales' => 'Net sales (without VAT)', 'cogs' => 'Cost of goods sold', 'gross_profit' => 'Gross profit', 'expenses' => 'Expenses', 'stock_adjustment' => 'Stock audit gain / loss', 'net_profit' => 'Net profit', 'vat_collected' => 'VAT collected'] as $key => $label)
            <tr class="{{ $key === 'net_profit' ? 'font-weight-bold' : '' }}"><td>{{ $label }}</td><td class="text-right">৳{{ number_format($preview[$key], 2) }}</td></tr>
          @endforeach
        </table>
        <p class="text-muted mb-0">After closing, sales in or before this month cannot be cancelled, and purchases or expenses cannot be added or deleted with those dates.</p>
      </div>
      <div class="card-footer text-right">
        <form method="POST" action="{{ route('accounting.close') }}" onsubmit="return confirm('Close {{ $next->format('F Y') }}?')">
          @csrf <input type="hidden" name="month" value="{{ $next->format('Y-m') }}">
          @unless($canClose)<span class="text-muted mr-3">Available after {{ $next->copy()->endOfMonth()->format('d M Y') }}</span>@endunless
          <button class="btn btn-danger" @disabled(! $canClose)><i class="fe fe-lock mr-1"></i> Close Month</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    @can('accounting.export')
    <form action="{{ route('accounting.tally') }}" class="card">
      <div class="card-header"><h3 class="card-title">Tally XML Export</h3></div>
      <div class="card-body">
        <div class="row">
          <div class="col"><label class="form-label">From</label><input type="date" name="start_date" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required></div>
          <div class="col"><label class="form-label">To</label><input type="date" name="end_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
        </div>
        <p class="text-muted mt-3 mb-0">Contains sales, purchases, returns, receipts, payments and expenses. Try the first file in a test company in Tally.</p>
      </div>
      <div class="card-footer text-right"><button class="btn btn-primary"><i class="fe fe-download mr-1"></i> Download XML</button></div>
    </form>
    @endcan
    <div class="card">
      <div class="card-header"><h3 class="card-title">Closed Months</h3></div>
      <table class="table card-table table-vcenter">
        <thead><tr><th>Month</th><th class="text-right">Net Profit</th><th>Closed By</th><th></th></tr></thead>
        <tbody>
          @forelse($closings as $closing)
            <tr>
              <td>{{ $closing->period_start->format('F Y') }}</td>
              <td class="text-right">৳{{ number_format($closing->summary['net_profit'], 2) }}</td>
              <td>{{ $closing->closer->name }}<div class="small text-muted">{{ $closing->closed_at->format('d M Y') }}</div></td>
              <td class="text-right">
                @if($closing->period_end->isSameDay($lock))
                  <form method="POST" action="{{ route('accounting.reopen', $closing) }}" onsubmit="this.reason.value = prompt('Why does this month need to be reopened?') || ''; return this.reason.value !== ''">@csrf<input type="hidden" name="reason"><button class="btn btn-sm btn-outline-secondary">Reopen</button></form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted py-4">None yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
