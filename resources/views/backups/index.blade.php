@extends('layouts.admin')

@section('title', 'Backups')
@section('page-title', 'Backups')

@section('breadcrumb')
  <span>Copies of the whole database</span>
@endsection

@section('page-actions')
  <form method="POST" action="{{ route('backups.store') }}">@csrf<button class="btn btn-primary btn-sm"><i class="fe fe-save mr-1"></i> Back Up Now</button></form>
@endsection

@section('content')
<div class="alert alert-warning">These files are on this same computer. Download one regularly and keep it on a pen drive or cloud storage: if the disk fails, the copies here are lost too.</div>
<div class="card">
  <table class="table card-table table-vcenter">
    <thead><tr><th>File</th><th>Created</th><th class="text-right">Size</th><th></th></tr></thead>
    <tbody>
      @forelse($backups as $backup)
        <tr>
          <td>{{ $backup['name'] }}</td>
          <td>{{ \Carbon\Carbon::createFromTimestamp($backup['time'], config('app.timezone'))->format('d M Y, h:i A') }}</td>
          <td class="text-right">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
          <td class="text-right"><a href="{{ route('backups.download', $backup['name']) }}" class="btn btn-sm btn-outline-primary">Download</a></td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-center text-muted py-5">No backups yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
