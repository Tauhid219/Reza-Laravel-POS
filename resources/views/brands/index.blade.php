@extends('layouts.admin')

@section('title', 'Brands')
@section('page-title', 'Brands')

@section('breadcrumb')
  <span>Used to filter products and change prices by brand</span>
@endsection

@section('content')
<div class="row">
  <div class="col-lg-4">
    <form method="POST" action="{{ route('brands.store') }}" class="card">
      @csrf
      <div class="card-body"><label class="form-label" for="name">New Brand</label><input id="name" name="name" class="form-control" maxlength="100" value="{{ old('name') }}" required></div>
      <div class="card-footer text-right"><button class="btn btn-primary">Add Brand</button></div>
    </form>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <table class="table card-table table-vcenter">
        <thead><tr><th>Name</th><th class="text-center">Products</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @forelse($brands as $brand)
            <tr>
              <td><input form="brand{{ $brand->id }}" name="name" class="form-control form-control-sm" maxlength="100" value="{{ $brand->name }}" required></td>
              <td class="text-center">{{ $brand->products_count }}</td>
              <td><select form="brand{{ $brand->id }}" name="status" class="form-select form-select-sm"><option value="1">Active</option><option value="0" @selected(! $brand->status)>Inactive</option></select></td>
              <td class="text-right text-nowrap">
                <form id="brand{{ $brand->id }}" method="POST" action="{{ route('brands.update', $brand) }}" class="d-inline">@csrf @method('PUT')<button class="btn btn-sm btn-outline-primary">Save</button></form>
                <form method="POST" action="{{ route('brands.destroy', $brand) }}" class="d-inline" onsubmit="return confirm('Delete this brand?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fe fe-trash-2"></i></button></form>
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted py-5">No brands yet.</td></tr>
          @endforelse
        </tbody>
      </table>
      <div class="card-footer">{{ $brands->links() }}</div>
    </div>
  </div>
</div>
@endsection
