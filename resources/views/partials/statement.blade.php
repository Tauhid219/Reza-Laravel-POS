@extends('layouts.admin')

@section('title', $title)
@section('page-title', $title)

@section('breadcrumb')
  <span>{{ $party->name }}{{ $party->company_name ? ' · '.$party->company_name : '' }}{{ $party->phone ? ' · '.$party->phone : '' }}</span>
@endsection

@section('page-actions')
  <a href="{{ $back }}" class="btn btn-outline-secondary btn-sm mr-2">Back</a>
  <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fe fe-printer mr-1"></i> Print</button>
@endsection

@section('content')
<div class="card">
  <div class="table-responsive">
    <table class="table card-table table-vcenter">
      <thead><tr><th>Date</th><th>Entry</th><th>Number</th><th class="text-right">Billed / Refunded</th><th class="text-right">Paid / Returned</th><th class="text-right">Balance</th></tr></thead>
      <tbody>
        @forelse($rows as $row)
          <tr>
            <td class="text-nowrap">{{ $row['date']?->format('d M Y') ?? '—' }}</td>
            <td>{{ $row['type'] }}</td>
            <td>@if($row['url'])<a href="{{ $row['url'] }}">{{ $row['number'] }}</a>@else{{ $row['number'] }}@endif</td>
            <td class="text-right">{{ $row['debit'] ? number_format($row['debit'], 2) : '' }}</td>
            <td class="text-right">{{ $row['credit'] ? number_format($row['credit'], 2) : '' }}</td>
            <td class="text-right font-weight-bold">{{ number_format($row['balance'], 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-5">No transactions yet.</td></tr>
        @endforelse
      </tbody>
      <tfoot><tr><th colspan="5" class="text-right">Balance due</th><th class="text-right">৳{{ number_format($rows->last()['balance'] ?? 0, 2) }}</th></tr></tfoot>
    </table>
  </div>
</div>
@endsection
