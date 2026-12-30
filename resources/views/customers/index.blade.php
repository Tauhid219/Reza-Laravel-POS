@extends('layouts.admin')

@section('title', 'Customers')
@section('page-title', 'Customers Directory & Credit Control')

@section('breadcrumb')
  <span>Manage customer accounts, corporate billing details, and due credit limits</span>
@endsection

@section('page-actions')
  <div class="d-flex align-items-center">
    <a href="{{ route('customers.ledger') }}" class="btn btn-outline-danger btn-sm mr-2 shadow-sm">
      <i class="fe fe-book-open mr-1"></i> Due Ledger (৳{{ number_format($totalDueSum, 2) }})
    </a>
    <button type="button" class="btn btn-primary btn-sm shadow-sm" data-toggle="modal" data-target="#createCustomerModal">
      <i class="fe fe-user-plus mr-1"></i> Add Customer
    </button>
  </div>
@endsection

@section('content')
<!-- Metric Cards -->
<div class="row row-cards mb-4">
  <div class="col-sm-6 col-lg-4">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-blue mr-3 text-white">
          <i class="fe fe-users"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold">{{ $totalCustomersCount }}</h4>
          <small class="text-muted">Registered Customer Accounts</small>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-4">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-green mr-3 text-white">
          <i class="fe fe-check-circle"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold">{{ $creditAllowedCount }}</h4>
          <small class="text-muted">Credit / Due Approved Clients</small>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-lg-4">
    <div class="card p-3 shadow-sm border-0">
      <div class="d-flex align-items-center">
        <span class="stamp stamp-md bg-red mr-3 text-white">
          <i class="fe fe-alert-octagon"></i>
        </span>
        <div>
          <h4 class="m-0 font-weight-bold text-danger">৳{{ number_format($totalDueSum, 2) }}</h4>
          <small class="text-muted">Total Outstanding Due Balance</small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Main Table Card -->
<div class="card shadow-sm border-0">
  <div class="card-header bg-white py-3 border-bottom">
    <form method="GET" action="{{ route('customers.index') }}" class="row align-items-center w-100 m-0">
      <div class="col-md-5 pl-0 pr-2 mb-2 mb-md-0">
        <div class="input-icon">
          <span class="input-icon-addon"><i class="fe fe-search"></i></span>
          <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, company, phone, BIN..." value="{{ request('search') }}">
        </div>
      </div>
      <div class="col-md-3 px-2 mb-2 mb-md-0">
        <select name="can_buy_on_due" class="form-control form-control-sm">
          <option value="">All Credit Permissions</option>
          <option value="1" {{ request('can_buy_on_due') === '1' ? 'selected' : '' }}>Due Approved Only</option>
          <option value="0" {{ request('can_buy_on_due') === '0' ? 'selected' : '' }}>Cash Only (Due Blocked)</option>
        </select>
      </div>
      <div class="col-md-2 px-2 mb-2 mb-md-0">
        <select name="has_due" class="form-control form-control-sm">
          <option value="">All Balances</option>
          <option value="yes" {{ request('has_due') === 'yes' ? 'selected' : '' }}>Has Due (> ৳0)</option>
        </select>
      </div>
      <div class="col-md-2 pr-0 pl-2 d-flex">
        <button type="submit" class="btn btn-sm btn-primary flex-fill mr-1">
          <i class="fe fe-filter mr-1"></i> Filter
        </button>
        @if(request()->anyFilled(['search', 'can_buy_on_due', 'has_due']))
          <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
            <i class="fe fe-x"></i>
          </a>
        @endif
      </div>
    </form>
  </div>

  <div class="table-responsive">
    <table class="table card-table table-vcenter table-hover text-nowrap">
      <thead class="thead-light">
        <tr>
          <th style="width: 40px;">#</th>
          <th>Customer & Company</th>
          <th>Contact & Tax ID</th>
          <th>Credit Permission</th>
          <th>Credit Limit</th>
          <th>Due Balance</th>
          <th class="text-center">Orders</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($customers as $index => $customer)
          <tr>
            <td>{{ $customers->firstItem() + $index }}</td>
            <td>
              <div class="font-weight-bold text-dark d-flex align-items-center">
                {{ $customer->name }}
                @if($customer->is_walk_in)
                  <span class="badge badge-info ml-2">Default POS</span>
                @endif
              </div>
              @if($customer->company_name)
                <div class="small text-muted"><i class="fe fe-briefcase mr-1"></i>{{ $customer->company_name }}</div>
              @endif
            </td>
            <td>
              <div>
                @if($customer->phone)
                  <span class="small font-weight-bold"><i class="fe fe-phone text-primary mr-1"></i>{{ $customer->phone }}</span>
                @else
                  <span class="text-muted small">—</span>
                @endif
              </div>
              @if($customer->bin_vat_no)
                <div class="small text-muted">BIN: {{ $customer->bin_vat_no }}</div>
              @endif
              @if($customer->nid_no)
                <div class="small text-muted">NID: {{ $customer->nid_no }}</div>
              @endif
            </td>
            <td>
              @if($customer->is_walk_in)
                <span class="badge badge-secondary">Walk-in (Cash Only)</span>
              @elseif($customer->can_buy_on_due)
                <span class="badge badge-success" title="Customer can buy on credit">
                  <i class="fe fe-check mr-1"></i> Due Allowed
                </span>
              @else
                <span class="badge badge-warning text-dark" title="Cash only; credit sales blocked">
                  <i class="fe fe-lock mr-1"></i> Cash Only
                </span>
              @endif
            </td>
            <td>
              @if($customer->credit_limit > 0)
                <span class="font-weight-bold">৳{{ number_format($customer->credit_limit, 2) }}</span>
                <div class="small text-muted">Avail: ৳{{ number_format($customer->remainingCredit(), 2) }}</div>
              @else
                <span class="text-muted small">{{ $customer->can_buy_on_due ? 'No Limit' : '—' }}</span>
              @endif
            </td>
            <td>
              @if($customer->total_due > 0)
                <span class="badge badge-danger">৳{{ number_format($customer->total_due, 2) }}</span>
              @else
                <span class="badge badge-success">৳0.00</span>
              @endif
            </td>
            <td class="text-center">
              <span class="badge badge-default">{{ $customer->orders_count }} sales</span>
            </td>
            <td class="text-right">
              @if(!$customer->is_walk_in)
                @can('customer.ledger')
                  <a href="{{ route('customers.statement', $customer) }}" class="btn btn-sm btn-outline-secondary mr-1" title="Statement"><i class="fe fe-file-text"></i></a>
                @endcan
                <button type="button" class="btn btn-sm btn-outline-primary mr-1" data-toggle="modal" data-target="#editCustomerModal{{ $customer->id }}" title="Edit Customer">
                  <i class="fe fe-edit-2"></i>
                </button>

                <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this customer account?');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                    <i class="fe fe-trash-2"></i>
                  </button>
                </form>
              @else
                <span class="badge badge-light border">Protected</span>
              @endif
            </td>
          </tr>

          <!-- Edit Customer Modal -->
          @if(!$customer->is_walk_in)
            <div class="modal fade" id="editCustomerModal{{ $customer->id }}" tabindex="-1" role="dialog" aria-hidden="true">
              <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                  <form action="{{ route('customers.update', $customer) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                      <h5 class="modal-title font-weight-bold">Edit Customer: {{ $customer->name }}</h5>
                      <button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                      <div class="row">
                        <!-- Name & Company -->
                        <div class="col-md-6 form-group">
                          <label class="form-label font-weight-bold">Customer Full Name <span class="text-danger">*</span></label>
                          <input type="text" name="name" class="form-control" value="{{ $customer->name }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                          <label class="form-label">Company / Organization Name</label>
                          <input type="text" name="company_name" class="form-control" placeholder="e.g. Tech Solutions Ltd." value="{{ $customer->company_name }}">
                        </div>

                        <!-- Phone & Email -->
                        <div class="col-md-6 form-group">
                          <label class="form-label font-weight-bold">Phone Number</label>
                          <input type="text" name="phone" class="form-control" value="{{ $customer->phone }}">
                        </div>
                        <div class="col-md-6 form-group">
                          <label class="form-label">Email Address</label>
                          <input type="email" name="email" class="form-control" value="{{ $customer->email }}">
                        </div>

                        <!-- BIN & NID -->
                        <div class="col-md-6 form-group">
                          <label class="form-label">BIN / VAT Registration No</label>
                          <input type="text" name="bin_vat_no" class="form-control" placeholder="e.g. 001234567-0101" value="{{ $customer->bin_vat_no }}">
                        </div>
                        <div class="col-md-6 form-group">
                          <label class="form-label">National ID (NID) No</label>
                          <input type="text" name="nid_no" class="form-control" placeholder="e.g. 1990123456789" value="{{ $customer->nid_no }}">
                        </div>

                        <!-- Credit Control Settings -->
                        <div class="col-12"><hr class="my-3"></div>
                        <div class="col-md-6 form-group">
                          <div class="custom-control custom-checkbox mt-2">
                            <input type="checkbox" name="can_buy_on_due" value="1" class="custom-control-input" id="canBuyOnDue{{ $customer->id }}" {{ $customer->can_buy_on_due ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-dark" for="canBuyOnDue{{ $customer->id }}">
                              Allow Buying On Due / Credit (বাকি বিক্রয়ের অনুমতি)
                            </label>
                          </div>
                          <small class="text-muted d-block mt-1">If unchecked, this customer will be blocked from credit sales at the POS terminal.</small>
                        </div>
                        <div class="col-md-6 form-group">
                          <label class="form-label font-weight-bold">Credit Limit (৳)</label>
                          <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" placeholder="0.00 = Unlimited" value="{{ $customer->credit_limit }}">
                          <small class="text-muted">Maximum allowed outstanding debt. 0 means unlimited.</small>
                        </div>

                        <div class="col-12 form-group">
                          <label class="form-label">Billing / Shipping Address</label>
                          <textarea name="address" class="form-control" rows="2">{{ $customer->address }}</textarea>
                        </div>

                        <div class="col-md-6 form-group">
                          <label class="form-label font-weight-bold">Status</label>
                          <select name="status" class="form-control">
                            <option value="1" {{ $customer->status ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ !$customer->status ? 'selected' : '' }}>Inactive</option>
                          </select>
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                  </form>
                </div>
              </div>
            </div><!-- End Edit Modal -->
          @endif

        @empty
          <tr>
            <td colspan="8" class="text-center py-5 text-muted">
              <i class="fe fe-users display-4 d-block mb-2 text-muted"></i>
              No customer records found.
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($customers->hasPages())
    <div class="card-footer d-flex justify-content-end py-2">
      {{ $customers->links() }}
    </div>
  @endif
</div>

<!-- Create Customer Modal -->
<div class="modal fade" id="createCustomerModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form action="{{ route('customers.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title font-weight-bold"><i class="fe fe-user-plus mr-2 text-primary"></i>Register New Customer</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 form-group">
              <label class="form-label font-weight-bold">Customer Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" placeholder="e.g. MD. Arif Hossain" required>
            </div>
            <div class="col-md-6 form-group">
              <label class="form-label">Company / Organization Name</label>
              <input type="text" name="company_name" class="form-control" placeholder="e.g. Apex Hardware Ltd.">
            </div>

            <div class="col-md-6 form-group">
              <label class="form-label font-weight-bold">Phone Number</label>
              <input type="text" name="phone" class="form-control" placeholder="017xxxxxxxx">
            </div>
            <div class="col-md-6 form-group">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control" placeholder="customer@domain.com">
            </div>

            <div class="col-md-6 form-group">
              <label class="form-label">BIN / VAT Registration No</label>
              <input type="text" name="bin_vat_no" class="form-control" placeholder="e.g. 001234567-0101">
            </div>
            <div class="col-md-6 form-group">
              <label class="form-label">National ID (NID) No</label>
              <input type="text" name="nid_no" class="form-control" placeholder="e.g. 1992123456789">
            </div>

            <div class="col-12"><hr class="my-3"></div>

            <!-- Due Permissions -->
            <div class="col-md-6 form-group">
              <div class="custom-control custom-checkbox mt-2">
                <input type="checkbox" name="can_buy_on_due" value="1" class="custom-control-input" id="createCanBuyOnDue">
                <label class="custom-control-label font-weight-bold text-dark" for="createCanBuyOnDue">
                  Allow Buying On Due / Credit (বাকি বিক্রয়ের অনুমতি)
                </label>
              </div>
              <small class="text-muted d-block mt-1">Check to permit credit sales at the POS terminal.</small>
            </div>
            <div class="col-md-6 form-group">
              <label class="form-label font-weight-bold">Credit Limit (৳)</label>
              <input type="number" step="0.01" min="0" name="credit_limit" class="form-control" placeholder="0.00 = Unlimited" value="0.00">
              <small class="text-muted">Maximum allowed outstanding debt.</small>
            </div>

            <div class="col-12 form-group">
              <label class="form-label">Address</label>
              <textarea name="address" class="form-control" rows="2" placeholder="Street, City, Postal Code..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fe fe-check mr-1"></i>Create Customer</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
