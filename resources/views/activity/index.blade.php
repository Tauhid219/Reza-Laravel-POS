@extends('layouts.admin')

@section('title', 'Activity Log')
@section('page-title', 'Activity Log')

@section('breadcrumb')
  <span>Who changed what, and when</span>
@endsection

@section('content')
<div class="card">
  <div class="card-body border-bottom">
    <form class="row align-items-end">
      <div class="col-md-4"><label class="form-label">User</label><select name="user_id" class="form-select"><option value="">Everyone</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label">Action</label><select name="action" class="form-select"><option value="">All</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ ucfirst(str_replace('_', ' ', $action)) }}</option>@endforeach</select></div>
      <div class="col-md-2"><button class="btn btn-primary btn-block">Show</button></div>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table card-table table-vcenter">
      <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Details</th></tr></thead>
      <tbody>
        @forelse($logs as $log)
          <tr>
            <td class="text-nowrap">{{ $log->created_at->format('d M Y, h:i A') }}</td>
            <td>{{ $log->user?->name ?? 'System' }}<div class="small text-muted">{{ $log->ip_address }}</div></td>
            <td>{{ ucfirst(str_replace('_', ' ', $log->action)) }}</td>
            <td>{{ $log->subject_type ? class_basename($log->subject_type) : '' }} <strong>{{ $log->subject_label }}</strong></td>
            <td class="small">
              @foreach($log->changes ?? [] as $field => $change)
                <div>{{ str_replace('_', ' ', $field) }}:
                  @if(is_array($change) && array_key_exists('new', $change)) <span class="text-muted">{{ Str::limit((string) $change['old'], 60) ?: 'empty' }}</span> → {{ Str::limit((string) $change['new'], 60) ?: 'empty' }}
                  @else {{ Str::limit(is_array($change) ? json_encode($change) : (string) $change, 120) }} @endif
                </div>
              @endforeach
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-5">Nothing recorded yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer">{{ $logs->links() }}</div>
</div>
@endsection
