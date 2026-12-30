@extends('layouts.admin')

@section('title', 'Expenses')
@section('page-title', 'Expenses')

@section('breadcrumb')
  <span>Shop running costs, counted in net profit</span>
@endsection

@section('page-actions')
  <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-secondary btn-sm"><i class="fe fe-download mr-1"></i> Excel (CSV)</a>
@endsection

@section('content')
<div class="row">
  @can('expense.create')
  <div class="col-lg-4">
    <form method="POST" action="{{ route('expenses.store') }}" class="card">
      @csrf
      <div class="card-header"><h3 class="card-title">Add Expense</h3></div>
      <div class="card-body">
        <div class="form-group"><label class="form-label" for="expense_date">Date</label><input type="date" id="expense_date" name="expense_date" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('expense_date', date('Y-m-d')) }}" required></div>
        <div class="form-group">
          <label class="form-label" for="expense_category_id">Category</label>
          <select id="expense_category_id" name="expense_category_id" class="form-select">
            <option value="">Choose…</option>
            @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('expense_category_id') == $category->id)>{{ $category->name }}</option>@endforeach
          </select>
          <input name="new_category" class="form-control mt-2" maxlength="100" placeholder="…or type a new category" value="{{ old('new_category') }}">
        </div>
        <div class="form-group"><label class="form-label" for="amount">Amount (৳)</label><input type="number" id="amount" name="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount') }}" required></div>
        <div class="form-group">@include('partials.payment-method', ['drawer' => 'from_drawer'])</div>
        <div class="form-group mb-0"><label class="form-label" for="description">Description</label><input id="description" name="description" class="form-control" maxlength="255" value="{{ old('description') }}"></div>
      </div>
      <div class="card-footer text-right"><button class="btn btn-primary">Save Expense</button></div>
    </form>
  </div>
  @endcan
  <div class="col">
    <div class="card">
      <div class="card-body border-bottom">
        <form class="row align-items-end">
          <div class="col-md-3"><label class="form-label">From</label><input type="date" name="start_date" class="form-control" value="{{ $start->toDateString() }}"></div>
          <div class="col-md-3"><label class="form-label">To</label><input type="date" name="end_date" class="form-control" value="{{ $end->toDateString() }}"></div>
          <div class="col-md-4"><label class="form-label">Category</label><select name="category" class="form-select"><option value="">All</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
          <div class="col-md-2"><button class="btn btn-primary btn-block">Show</button></div>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table card-table table-vcenter">
          <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Method</th><th class="text-right">Amount</th><th></th></tr></thead>
          <tbody>
            @forelse($expenses as $expense)
              <tr>
                <td class="text-nowrap">{{ $expense->expense_date->format('d M Y') }}<div class="small text-muted">{{ $expense->expense_no }}</div></td>
                <td>{{ $expense->category->name }}</td>
                <td>{{ $expense->description }}<div class="small text-muted">{{ $expense->user->name }}</div></td>
                <td>{{ \App\Support\PaymentMethod::label($expense->payment_method) }}</td>
                <td class="text-right">৳{{ number_format($expense->amount, 2) }}</td>
                <td class="text-right">@can('expense.delete')<form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fe fe-trash-2"></i></button></form>@endcan</td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-5">No expenses in this period.</td></tr>
            @endforelse
          </tbody>
          <tfoot><tr><th colspan="4" class="text-right">Total</th><th class="text-right">৳{{ number_format($total, 2) }}</th><th></th></tr></tfoot>
        </table>
      </div>
      <div class="card-footer">{{ $expenses->links() }}</div>
    </div>
  </div>
</div>
@endsection
