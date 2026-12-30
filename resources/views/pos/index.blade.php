@extends('layouts.admin')

@section('title', 'POS Terminal')
@section('page-title', 'Point of Sale (POS)')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
  <li class="breadcrumb-item active">POS Terminal</li>
@endsection

@section('page-actions')
  <div class="d-flex align-items-center gap-2">
    @if($activeRegister)
      <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
        <i class="bi bi-unlock-fill me-1"></i> Drawer: Open (৳{{ number_format($activeRegister->cash_in_hand + $activeRegister->cash_sales, 2) }})
      </span>
    @else
      <a href="{{ route('cash_register.index') }}" class="btn btn-sm btn-warning text-dark fw-bold">
        <i class="bi bi-exclamation-triangle me-1"></i> Open Register Shift First
      </a>
    @endif
    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleHoldListModal()">
      <i class="bi bi-pause-circle me-1"></i> Held Sales (<span id="heldCount">0</span>)
    </button>
  </div>
@endsection

@push('styles')
<style>
  .pos-card-product {
    cursor: pointer;
    transition: all 0.15s ease-in-out;
    border: 1px solid #e2e8f0;
    user-select: none;
  }
  .pos-card-product:hover {
    transform: translateY(-2px);
    border-color: #4154f1;
    box-shadow: 0 4px 12px rgba(65, 84, 241, 0.15);
  }
  .pos-card-product:active {
    transform: scale(0.98);
  }
  .category-pill {
    flex: 0 0 auto;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.2s;
  }
  .category-pill.active {
    background-color: #4154f1 !important;
    color: #fff !important;
    border-color: #4154f1 !important;
  }
  .cart-container {
    height: calc(100vh - 280px);
    min-height: 480px;
    display: flex;
    flex-direction: column;
  }
  .cart-items-list {
    flex: 1 1 auto;
    overflow-y: auto;
  }
  .product-grid-container {
    max-height: calc(100vh - 280px);
    overflow-y: auto;
  }
  .quick-cash-btn {
    font-size: 13px;
    font-weight: 600;
  }
</style>
@endpush

@section('content')
<div class="row g-3">

  <!-- ================= LEFT COLUMN: PRODUCTS & BARCODE SCANNER (7 COLS) ================= -->
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3">
      <div class="card-body pt-3">

        <!-- Barcode & Search Controls -->
        <div class="row g-2 mb-3">
          <div class="col-md-7">
            <div class="input-group">
              <span class="input-group-text bg-primary text-white"><i class="bi bi-upc-scan"></i></span>
              <input type="text" id="barcodeScannerInput" class="form-control form-control-lg fs-6" placeholder="Scan Barcode or type code and press Enter..." autofocus autocomplete="off">
            </div>
          </div>
          <div class="col-md-5">
            <div class="input-group">
              <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
              <input type="text" id="productSearchInput" class="form-control" placeholder="Search product name..." oninput="filterProducts()">
            </div>
          </div>
        </div>

        <!-- Category Pills Bar -->
        <div class="d-flex gap-2 overflow-auto pb-2 mb-3 border-bottom" id="categoryPills">
          <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 category-pill active" onclick="filterByCategory('', this)">
            All Categories
          </button>
          @foreach($categories as $category)
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 category-pill" onclick="filterByCategory('{{ $category->id }}', this)">
              {{ $category->name }}
            </button>
          @endforeach
        </div>

        <!-- Product Cards Grid -->
        <div class="product-grid-container pe-1">
          <div class="row g-2" id="productsGrid">
            @forelse($products as $product)
              <div class="col-6 col-sm-4 col-md-3 col-xl-3 product-item" data-category="{{ $product->category_id }}" data-name="{{ strtolower($product->name) }}" data-code="{{ strtolower($product->code) }}">
                <div class="card h-100 mb-0 pos-card-product p-2" onclick="addToCart({{ $product->id }})">
                  <div class="position-relative text-center">
                    @if($product->image)
                      <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="rounded mb-2" style="width: 100%; height: 75px; object-fit: cover;">
                    @else
                      <div class="rounded mb-2 bg-light d-flex align-items-center justify-content-center text-muted" style="width: 100%; height: 75px;">
                        <i class="bi bi-box-seam fs-2"></i>
                      </div>
                    @endif
                    <span data-stock-badge="{{ $product->id }}" class="position-absolute badge {{ $product->stock_quantity <= $product->alert_quantity ? 'bg-danger' : 'bg-secondary' }}" style="font-size: 10px; top: 0; right: 0;">
                      {{ (int) $product->stock_quantity }}
                    </span>
                    @if($product->is_serial_tracked)
                      <span class="position-absolute badge bg-purple text-white m-1" style="font-size: 9px; bottom: 0; left: 0;" title="Serial Tracked Hardware">
                        <i class="fe fe-cpu"></i> SN
                      </span>
                    @endif
                  </div>

                  <div class="fw-semibold text-dark text-truncate small" title="{{ $product->name }}">
                    {{ $product->name }}
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="fw-bold text-primary small">৳{{ number_format($product->selling_price, 2) }}</span>
                    <small class="text-muted" style="font-size: 11px;">{{ $product->unit->short_name ?? 'pc' }}</small>
                  </div>
                </div>
              </div>
            @empty
              <div class="col-12 text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No active products found in inventory.
              </div>
            @endforelse
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- ================= RIGHT COLUMN: CART & CHECKOUT PANEL (5 COLS) ================= -->
  <div class="col-lg-5">
    <div class="card shadow-sm cart-container mb-3">
      <div class="card-body p-3 d-flex flex-column h-100">

        <!-- Customer Selection Bar -->
        <div class="d-flex gap-2 align-items-center pb-2 mb-1 border-bottom">
          <div class="flex-grow-1">
            <select id="customerSelect" class="form-select form-select-sm" onchange="onCustomerChange()">
              @foreach($customers as $c)
                <option value="{{ $c->id }}" 
                  data-can-due="{{ $c->can_buy_on_due ? 1 : 0 }}"
                  data-credit-limit="{{ (float) $c->credit_limit }}"
                  data-due="{{ (float) $c->total_due }}"
                  data-walkin="{{ $c->is_walk_in ? 1 : 0 }}"
                  data-company="{{ $c->company_name ?? '' }}"
                  data-bin="{{ $c->bin_vat_no ?? '' }}"
                  {{ $c->id == $defaultCustomer?->id ? 'selected' : '' }}>
                  {{ $c->name }} {{ $c->company_name ? "({$c->company_name})" : ($c->phone ? "({$c->phone})" : '(Walk-in)') }} {{ $c->total_due > 0 ? '- Due: ৳' . number_format($c->total_due, 2) : '' }}
                </option>
              @endforeach
            </select>
          </div>
          <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickCustomerModal" title="Quick Add Customer">
            <i class="bi bi-person-plus"></i>
          </button>
        </div>

        <!-- Customer Credit Status Badge -->
        <div id="customerCreditBadge" class="small px-2 py-1 rounded border mb-2 d-flex justify-content-between align-items-center">
          <span id="creditBadgeText"><i class="bi bi-shield-lock me-1"></i> Cash Only</span>
          <span id="creditLimitText" class="fw-bold"></span>
        </div>

        <!-- Cart Items List Header -->
        <div class="d-flex justify-content-between align-items-center text-muted small fw-bold px-1 pb-1 border-bottom">
          <span style="width: 45%;">Item</span>
          <span style="width: 25%;" class="text-center">Qty</span>
          <span style="width: 20%;" class="text-end">Total</span>
          <span style="width: 10%;" class="text-end"></span>
        </div>

        <!-- Cart Items Scrollable List -->
        <div class="cart-items-list py-1" id="cartItemsList">
          <!-- Dynamically populated via JS -->
          <div class="text-center py-5 text-muted" id="emptyCartMessage">
            <i class="bi bi-cart3 fs-1 text-secondary d-block mb-2"></i>
            <span>Cart is empty. Click on items or scan barcode to add.</span>
          </div>
        </div>

        <!-- Cart Bottom Summary -->
        <div class="pt-2 border-top mt-auto">
          <div class="d-flex justify-content-between py-1 small">
            <span class="text-muted">Subtotal:</span>
            <span class="fw-semibold" id="cartSubtotalDisplay">৳0.00</span>
          </div>

          <div class="row g-2 py-1 align-items-center small">
            <div class="col-6 d-flex align-items-center gap-1">
              <span class="text-muted">Discount:</span>
              <input type="number" id="cartDiscountInput" class="form-control form-control-sm text-end" style="width: 75px;" value="0" min="0" oninput="recalculateCart()">
              <select id="discountTypeSelect" class="form-select form-select-sm" style="width: 55px;" onchange="recalculateCart()">
                <option value="fixed">৳</option>
                <option value="percentage">%</option>
              </select>
            </div>
            <div class="col-6 d-flex align-items-center justify-content-end gap-1">
              <span class="text-muted">VAT/Tax:</span>
              <input type="number" id="cartTaxInput" class="form-control form-control-sm text-end" style="width: 60px;" value="{{ $defaultTaxRate }}" min="0" oninput="recalculateCart()">
              <span>%</span>
            </div>
          </div>

          <!-- Total Payable Banner -->
          <div class="d-flex justify-content-between align-items-center p-2 rounded bg-primary-subtle text-primary my-2">
            <span class="fw-bold fs-6">Payable Total:</span>
            <span class="fw-bold fs-4" id="cartTotalDisplay">৳0.00</span>
          </div>

          <!-- Action Buttons -->
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearCart()" title="Empty Cart">
              <i class="bi bi-trash"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="holdCurrentSale()" title="Hold this sale">
              <i class="bi bi-pause"></i> Hold
            </button>
            <button type="button" class="btn btn-primary flex-grow-1 fw-bold fs-6 shadow-sm" onclick="openPaymentModal()">
              <i class="bi bi-credit-card me-1"></i> Pay Now (৳<span id="payBtnAmount">0.00</span>)
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>

</div>

<!-- ================= QUICK ADD CUSTOMER MODAL ================= -->
<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="quickCustomerForm" onsubmit="submitQuickCustomer(event)">
        <div class="modal-header py-2">
          <h6 class="modal-title fw-bold"><i class="bi bi-person-plus me-1 text-primary"></i> Add Quick Customer</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body py-2">
          <div class="row g-2">
            <div class="col-12">
              <label class="form-label small fw-semibold">Customer Full Name <span class="text-danger">*</span></label>
              <input type="text" id="quickCustomerName" class="form-control form-control-sm" placeholder="e.g. Arif Hossain" required>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Company Name</label>
              <input type="text" id="quickCustomerCompany" class="form-control form-control-sm" placeholder="e.g. Apex Ltd">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Phone Number</label>
              <input type="text" id="quickCustomerPhone" class="form-control form-control-sm" placeholder="017xxxxxxxx">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">BIN / VAT Reg No</label>
              <input type="text" id="quickCustomerBin" class="form-control form-control-sm" placeholder="e.g. 001234567">
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-semibold">Credit Limit (৳)</label>
              <input type="number" step="0.01" min="0" id="quickCustomerCreditLimit" class="form-control form-control-sm" value="0.00" placeholder="0 = Unlimited">
            </div>
            @can('customer.edit')
            <div class="col-12 mt-2">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="quickCustomerCanDue" value="1">
                <label class="form-check-label small fw-bold text-dark" for="quickCustomerCanDue">
                  Allow Buying On Due / Credit (বাকি বিক্রয়ের অনুমতি)
                </label>
              </div>
            @endcan
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">Save & Select</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= PAYMENT CHECKOUT MODAL ================= -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white py-2">
        <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-credit-card-2-front me-1"></i> Checkout & Payment</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <!-- Credit Guardrail Alert Banner -->
        <div id="creditGuardrailAlert" class="alert alert-danger py-2 px-3 small mb-3" style="display: none;">
          <i class="bi bi-exclamation-octagon-fill me-1"></i>
          <span id="creditGuardrailMessage"></span>
        </div>

        <!-- Amount Banner -->
        <div class="p-3 bg-light rounded border text-center mb-3">
          <span class="text-muted small d-block">TOTAL PAYABLE AMOUNT</span>
          <span class="fs-2 fw-bold text-primary" id="modalPayableTotalDisplay">৳0.00</span>
        </div>

        <!-- Payment Method Tabs -->
        <div class="mb-3">
          <label class="form-label fw-semibold small">Payment Method</label>
          <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="payment_type_radio" id="pay_cash" value="cash" checked onchange="onPaymentTypeChange('cash')">
            <label class="btn btn-outline-primary btn-sm" for="pay_cash"><i class="bi bi-cash me-1"></i>Cash</label>

            <input type="radio" class="btn-check" name="payment_type_radio" id="pay_card" value="card" onchange="onPaymentTypeChange('card')">
            <label class="btn btn-outline-primary btn-sm" for="pay_card"><i class="bi bi-credit-card me-1"></i>Card</label>

            <input type="radio" class="btn-check" name="payment_type_radio" id="pay_mobile" value="mobile_banking" onchange="onPaymentTypeChange('mobile_banking')">
            <label class="btn btn-outline-primary btn-sm" for="pay_mobile"><i class="bi bi-phone me-1"></i>bKash/Nagad</label>

            <input type="radio" class="btn-check" name="payment_type_radio" id="pay_split" value="split" onchange="onPaymentTypeChange('split')">
            <label class="btn btn-outline-primary btn-sm" for="pay_split">Split</label>

            <input type="radio" class="btn-check" name="payment_type_radio" id="pay_credit" value="credit" onchange="onPaymentTypeChange('credit')">
            <label class="btn btn-outline-danger btn-sm" for="pay_credit"><i class="bi bi-clock-history me-1"></i>Credit (Due)</label>
          </div>
        </div>

        <!-- Split payment: one box per method -->
        <div id="splitFields" class="row g-2 mb-3" style="display: none;">
          @foreach(\App\Support\PaymentMethod::LABELS as $method => $label)
            @continue($method === 'mobile_banking')
            <div class="col-4">
              <label class="small mb-0" for="split_{{ $method }}">{{ $label }}</label>
              <input type="number" min="0" step="0.01" id="split_{{ $method }}" data-method="{{ $method }}" class="form-control form-control-sm js-split" placeholder="0.00" oninput="onSplitInput()">
            </div>
          @endforeach
        </div>

        <!-- Amount Tendered Input -->
        <div class="mb-3">
          <label for="modalReceivedAmountInput" class="form-label fw-semibold small">Amount Paid by Customer (৳)</label>
          <div class="input-group">
            <span class="input-group-text">৳</span>
            <input type="number" step="0.01" min="0" id="modalReceivedAmountInput" class="form-control form-control-lg fs-4 fw-bold text-success" oninput="calculateChangeAndDue()">
          </div>
          <!-- Quick Cash Buttons -->
          <div class="d-flex flex-wrap gap-1 mt-2" id="quickCashButtons">
            <button type="button" class="btn btn-outline-secondary btn-sm quick-cash-btn" onclick="setExactCash()">Exact</button>
            <button type="button" class="btn btn-outline-secondary btn-sm quick-cash-btn" onclick="addCash(50)">+50</button>
            <button type="button" class="btn btn-outline-secondary btn-sm quick-cash-btn" onclick="addCash(100)">+100</button>
            <button type="button" class="btn btn-outline-secondary btn-sm quick-cash-btn" onclick="addCash(500)">+500</button>
            <button type="button" class="btn btn-outline-secondary btn-sm quick-cash-btn" onclick="addCash(1000)">+1000</button>
          </div>
        </div>

        <!-- Change & Due Status Cards -->
        <div class="row g-2 mb-3">
          <div class="col-6">
            <div class="p-2 rounded bg-success-subtle border border-success-subtle text-center">
              <span class="small text-muted d-block">Change Return:</span>
              <span class="fs-5 fw-bold text-success" id="modalChangeDisplay">৳0.00</span>
            </div>
          </div>
          <div class="col-6">
            <div class="p-2 rounded bg-danger-subtle border border-danger-subtle text-center">
              <span class="small text-muted d-block">Customer Due:</span>
              <span class="fs-5 fw-bold text-danger" id="modalDueDisplay">৳0.00</span>
            </div>
          </div>
        </div>

        @can('pos.trade_in')
        <!-- Trade-in -->
        <div class="card mb-3 border">
          <label class="card-header py-1 px-3 bg-light small fw-bold mb-0"><span><input type="checkbox" id="tradeInToggle" onchange="onTradeInChange(true)"> Take something in exchange</span></label>
          <div class="card-body p-2" id="tradeInFields" style="display: none;">
            <div class="row g-2">
              <div class="col-8"><label class="small mb-0" for="tradeInName">Old item</label><input id="tradeInName" class="form-control form-control-sm" maxlength="180" placeholder="e.g. HP ProBook 440 G5"></div>
              <div class="col-4"><label class="small mb-0" for="tradeInValue">Agreed value (৳)</label><input id="tradeInValue" type="number" min="1" step="0.01" class="form-control form-control-sm" oninput="onTradeInChange(true)"></div>
              <div class="col-5"><label class="small mb-0" for="tradeInSerial">Serial / IMEI</label><input id="tradeInSerial" class="form-control form-control-sm" maxlength="191"></div>
              <div class="col-3"><label class="small mb-0" for="tradeInResale">Resale price</label><input id="tradeInResale" type="number" min="0" step="0.01" class="form-control form-control-sm"></div>
              <div class="col-4"><label class="small mb-0" for="tradeInCondition">Condition</label><input id="tradeInCondition" class="form-control form-control-sm" maxlength="255"></div>
            </div>
            <div class="d-flex justify-content-between small fw-bold mt-2"><span>To pay after exchange:</span><span id="tradeInPayable"></span></div>
          </div>
        </div>
        @endcan

        <!-- Corporate B2B Memo Accordion -->
        <div class="card mb-3 border">
          <div class="card-header py-1 px-3 bg-light" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#corporateInfoFields">
            <div class="d-flex justify-content-between align-items-center">
              <span class="small fw-bold text-dark"><i class="bi bi-building me-1"></i> Corporate & Attention (B2B Memo)</span>
              <i class="bi bi-chevron-down text-muted small"></i>
            </div>
          </div>
          <div class="collapse" id="corporateInfoFields">
            <div class="card-body p-2 bg-white">
              <div class="mb-2">
                <label class="small text-muted mb-0">Attention (Officer / Department)</label>
                <input type="text" id="modalAttentionTo" class="form-control form-control-sm" placeholder="e.g. Accounts Dept / Mr. Tanvir">
              </div>
              <div class="mb-0">
                <label class="small text-muted mb-0">Customer BIN / VAT Reg No</label>
                <input type="text" id="modalCustomerBin" class="form-control form-control-sm" placeholder="e.g. 001234567-0101">
              </div>
            </div>
          </div>
        </div>

        <!-- Note -->
        <div class="mb-2">
          <label for="modalOrderNote" class="form-label small text-muted">Order Note / Transaction ID</label>
          <input type="text" id="modalOrderNote" class="form-control form-control-sm" placeholder="Optional reference notes...">
        </div>

      </div>

      <div class="modal-footer py-2">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success fw-bold px-4" id="confirmSaleBtn" onclick="submitSaleCheckout()">
          <i class="bi bi-check-circle me-1"></i> Complete Sale (Print Receipt)
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ================= HELD SALES MODAL ================= -->
<div class="modal fade" id="heldSalesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-bold">Held / Parked Sales</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <div class="list-group list-group-flush" id="heldSalesList">
          <!-- Populated via JS -->
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- ================= SUCCESS RECEIPT POPUP MODAL ================= -->
<div class="modal fade" id="successReceiptModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content text-center p-3">
      <div class="modal-body">
        <i class="bi bi-check-circle-fill text-success fs-1 mb-2 d-block"></i>
        <h5 class="fw-bold mb-1">Sale Completed!</h5>
        <p class="small text-muted mb-3" id="successInvoiceNo">Invoice: INV-XXXX</p>

        <div class="d-grid gap-2">
          <button type="button" class="btn btn-primary" onclick="printReceiptPopup()">
            <i class="bi bi-printer me-1"></i> Print POS Receipt
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printInvoicePopup()">
            <i class="bi bi-file-earmark-pdf me-1"></i> View A4 Invoice
          </button>
          <button type="button" class="btn btn-light btn-sm mt-1" data-bs-dismiss="modal" onclick="resetPosForNextCustomer()">
            Next Customer (New Sale)
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ================= SELECT SERIAL / IMEI MODAL ================= -->
<div class="modal fade" id="selectSerialModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-bold">
          <i class="fe fe-cpu text-purple me-1"></i> Select Hardware Serial / IMEI
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="p-2 bg-light rounded border mb-3">
          <div class="fw-bold text-dark" id="serialModalProductName">Product Name</div>
          <small class="text-muted" id="serialModalProductInfo">Available in-stock serial numbers</small>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Quick Scan or Filter Serial:</label>
          <div class="input-group mb-2">
            <span class="input-group-text bg-white"><i class="fe fe-search"></i></span>
            <input type="text" id="serialFilterInput" class="form-control form-control-sm" placeholder="Scan or type SN..." oninput="filterModalSerials()" onkeydown="handleSerialModalKey(event)">
          </div>
          <div class="list-group" id="availableSerialsList" style="max-height: 220px; overflow-y: auto;">
            <!-- Populated via JS -->
          </div>
        </div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // All Products In-Memory Cache
  const allProducts = @json($products);
  let cart = [];
  let heldSales = JSON.parse(localStorage.getItem('reza_pos_held_sales') || '[]');
  let lastCompletedSale = null;
  let saleToken = null; // identifies one sale, so submitting it twice cannot save it twice

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  // crypto.randomUUID() is missing when the POS is opened over plain http on the shop network
  function newToken() {
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = Array.from(b, x => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
  }

  // Initialize
  document.addEventListener('DOMContentLoaded', function() {
    updateHeldCount();
    onCustomerChange();
    document.getElementById('barcodeScannerInput').focus();

    // Barcode scanner Enter key listener
    document.getElementById('barcodeScannerInput').addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        const code = this.value.trim().toLowerCase();
        if (code) {
          scanBarcode(code);
          this.value = '';
        }
      }
    });
  });

  // Filter Products by Category Pill
  function filterByCategory(categoryId, btn) {
    document.querySelectorAll('.category-pill').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');

    const search = document.getElementById('productSearchInput').value.trim().toLowerCase();

    document.querySelectorAll('.product-item').forEach(item => {
      const itemCat = item.getAttribute('data-category');
      const itemName = item.getAttribute('data-name');
      const itemCode = item.getAttribute('data-code');

      const matchesCat = !categoryId || itemCat === categoryId;
      const matchesSearch = !search || itemName.includes(search) || itemCode.includes(search);

      if (matchesCat && matchesSearch) {
        item.style.display = '';
      } else {
        item.style.display = 'none';
      }
    });
  }

  // Filter Products by Search Input
  function filterProducts() {
    const search = document.getElementById('productSearchInput').value.trim().toLowerCase();
    const activeCatBtn = document.querySelector('.category-pill.active');
    const categoryId = activeCatBtn ? activeCatBtn.getAttribute('onclick').match(/'([^']*)'/)[1] : '';

    document.querySelectorAll('.product-item').forEach(item => {
      const itemCat = item.getAttribute('data-category');
      const itemName = item.getAttribute('data-name');
      const itemCode = item.getAttribute('data-code');

      const matchesCat = !categoryId || itemCat === categoryId;
      const matchesSearch = !search || itemName.includes(search) || itemCode.includes(search);

      if (matchesCat && matchesSearch) {
        item.style.display = '';
      } else {
        item.style.display = 'none';
      }
    });
  }

  // Scan Barcode or Serial Number
  async function scanBarcode(code) {
    if (!code) return;

    try {
      // Check server API which checks exact serial numbers AND barcodes
      const res = await fetch(`/pos/search?query=${encodeURIComponent(code)}`);
      const results = await res.json();
      if (results && results.length > 0) {
        const item = results[0];
        if (item.matched_serial) {
          // Exactly matched an in-stock serial number!
          addProductWithSerial(item, item.matched_serial);
          return;
        } else if (item.code.toLowerCase() === code.toLowerCase()) {
          addToCart(item.id);
          return;
        }
      }
    } catch (e) {
      console.error(e);
    }

    // Local fallback check
    const product = allProducts.find(p => p.code.toLowerCase() === code.toLowerCase());
    if (product) {
      addToCart(product.id);
    } else {
      alert('Product or Serial Number "' + code + '" not found in active inventory.');
    }
  }

  // Active Serial Selection State
  let activeSerialProduct = null;
  let activeProductSerials = [];

  // Add Product with Specific Serial Number
  function addProductWithSerial(product, serialNumber) {
    const alreadyInCart = cart.some(item => item.product_id === product.id && item.serial_number === serialNumber);
    if (alreadyInCart) {
      alert(`Serial number "${serialNumber}" is already in the cart!`);
      return;
    }

    cart.push({
      product_id: product.id,
      name: product.name,
      code: product.code,
      price: parseFloat(product.selling_price),
      stock: parseFloat(product.stock_quantity),
      unit: product.unit ? product.unit.short_name : 'pc',
      quantity: 1,
      discount: 0,
      is_serial_tracked: true,
      serial_number: serialNumber
    });

    renderCart();
  }

  // Open Serial Selection Modal for Hardware Items
  async function openSerialSelectModal(product) {
    activeSerialProduct = product;
    document.getElementById('serialModalProductName').innerText = `${product.name} (Code: ${product.code})`;
    document.getElementById('serialModalProductInfo').innerText = `Warranty: ${product.warranty_months || 0} Months | Select an in-stock serial`;
    document.getElementById('serialFilterInput').value = '';

    const listContainer = document.getElementById('availableSerialsList');
    listContainer.innerHTML = '<div class="text-center py-3 text-muted"><div class="spinner-border spinner-border-sm text-primary"></div> Loading available serials...</div>';

    const modalEl = document.getElementById('selectSerialModal');
    let modal = bootstrap.Modal.getInstance(modalEl);
    if (!modal) {
      modal = new bootstrap.Modal(modalEl);
    }
    modal.show();

    try {
      const res = await fetch(`/products/${product.id}/serials`);
      const data = await res.json();
      const inStock = data.serials || [];
      const usedSerialsInCart = cart.filter(c => c.product_id === product.id && c.serial_number).map(c => c.serial_number);
      activeProductSerials = inStock.filter(s => !usedSerialsInCart.includes(s.serial_number));
      renderModalSerials();
      setTimeout(() => document.getElementById('serialFilterInput').focus(), 400);
    } catch(err) {
      listContainer.innerHTML = '<div class="text-danger p-2 text-center">Failed to load serial numbers.</div>';
    }
  }

  function renderModalSerials(filter = '') {
    const listContainer = document.getElementById('availableSerialsList');
    const filtered = filter 
      ? activeProductSerials.filter(s => s.serial_number.toLowerCase().includes(filter.toLowerCase()))
      : activeProductSerials;

    if (filtered.length === 0) {
      listContainer.innerHTML = '<div class="text-muted p-3 text-center small"><i class="fe fe-alert-circle me-1"></i> No available in-stock serials found.</div>';
      return;
    }

    let html = '';
    filtered.forEach(s => {
      html += `
        <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2" data-serial="${escapeHtml(s.serial_number)}" onclick="selectSerialForCart(this.dataset.serial)">
          <div>
            <i class="fe fe-cpu text-purple me-2"></i>
            <code class="fw-bold fs-6 text-dark">${escapeHtml(s.serial_number)}</code>
          </div>
          <span class="badge bg-primary text-white">Select</span>
        </button>
      `;
    });
    listContainer.innerHTML = html;
  }

  function filterModalSerials() {
    const query = document.getElementById('serialFilterInput').value.trim();
    renderModalSerials(query);
  }

  function handleSerialModalKey(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      const query = document.getElementById('serialFilterInput').value.trim().toLowerCase();
      const match = activeProductSerials.find(s => s.serial_number.toLowerCase() === query);
      if (match) {
        selectSerialForCart(match.serial_number);
      } else if (activeProductSerials.length === 1) {
        selectSerialForCart(activeProductSerials[0].serial_number);
      }
    }
  }

  function selectSerialForCart(serialNumber) {
    if (!activeSerialProduct) return;
    addProductWithSerial(activeSerialProduct, serialNumber);
    const modalEl = document.getElementById('selectSerialModal');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) modal.hide();
  }

  // Add Product to Cart
  function addToCart(productId) {
    const product = allProducts.find(p => p.id === productId);
    if (!product) return;

    if (product.stock_quantity <= 0) {
      alert('Cannot add "' + product.name + '" because it is out of stock!');
      return;
    }

    // Hardware Serial-tracked Product Handling
    if (product.is_serial_tracked) {
      openSerialSelectModal(product);
      return;
    }

    // Non-serial Standard Product
    const existingIndex = cart.findIndex(item => item.product_id === productId);

    if (existingIndex > -1) {
      if (cart[existingIndex].quantity + 1 > product.stock_quantity) {
        alert('Stock limit reached for ' + product.name + '! Available stock: ' + product.stock_quantity);
        return;
      }
      cart[existingIndex].quantity += 1;
    } else {
      cart.push({
        product_id: product.id,
        name: product.name,
        code: product.code,
        price: parseFloat(product.selling_price),
          stock: parseFloat(product.stock_quantity),
        unit: product.unit ? product.unit.short_name : 'pc',
        quantity: 1,
        discount: 0,
        is_serial_tracked: false,
        serial_number: null
      });
    }

    renderCart();
  }

  // Update Item Quantity
  function updateCartQty(index, delta) {
    const item = cart[index];
    if (item.is_serial_tracked) {
      return; // Each serial-tracked line item corresponds to 1 unique unit
    }

    const newQty = item.quantity + delta;

    if (newQty <= 0) {
      removeCartItem(index);
      return;
    }

    if (newQty > item.stock) {
      alert('Stock limit reached! Available stock: ' + item.stock);
      return;
    }

    item.quantity = newQty;
    renderCart();
  }

  // Remove Item from Cart
  function removeCartItem(index) {
    cart.splice(index, 1);
    renderCart();
  }

  // Clear Entire Cart
  function clearCart() {
    if (cart.length === 0) return;
    if (confirm('Are you sure you want to clear the entire cart?')) {
      cart = [];
      renderCart();
    }
  }

  // Render Cart DOM
  function renderCart() {
    const container = document.getElementById('cartItemsList');

    if (cart.length === 0) {
      container.innerHTML = `
        <div class="text-center py-5 text-muted" id="emptyCartMessage">
          <i class="fe fe-shopping-cart fs-1 text-secondary d-block mb-2"></i>
          <span>Cart is empty. Click on items or scan barcode to add.</span>
        </div>
      `;
    } else {
      let html = '';
      cart.forEach((item, index) => {
        const itemTotal = (item.price * item.quantity) - item.discount;
        const snBadge = item.serial_number 
          ? `<div class="mt-1"><span class="badge bg-purple text-white"><i class="fe fe-cpu me-1"></i> SN: ${escapeHtml(item.serial_number)}</span></div>` 
          : '';
        const qtyControls = item.is_serial_tracked
          ? `<span class="fw-bold small px-2">1</span>`
          : `
              <button type="button" class="btn btn-xs btn-outline-secondary p-0 px-1" onclick="updateCartQty(${index}, -1)">-</button>
              <span class="fw-bold small px-1">${item.quantity}</span>
              <button type="button" class="btn btn-xs btn-outline-secondary p-0 px-1" onclick="updateCartQty(${index}, 1)">+</button>
            `;

        html += `
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div style="width: 48%;">
              <div class="fw-semibold text-dark text-truncate small">${escapeHtml(item.name)}</div>
              <small class="text-muted">৳${item.price.toFixed(2)} / ${escapeHtml(item.unit)}</small>
              ${snBadge}
            </div>
            <div style="width: 22%;" class="d-flex align-items-center justify-content-center gap-1">
              ${qtyControls}
            </div>
            <div style="width: 20%;" class="text-end fw-bold small text-dark">
              ৳${itemTotal.toFixed(2)}
            </div>
            <div style="width: 10%;" class="text-end">
              <button type="button" class="btn btn-link text-danger p-0" onclick="removeCartItem(${index})">
                <i class="fe fe-x-circle fs-6"></i>
              </button>
            </div>
          </div>
        `;
      });
      container.innerHTML = html;
    }

    recalculateCart();
  }

  const money = n => Math.round((n + Number.EPSILON) * 100) / 100;
  const field = id => document.getElementById(id);
  const number = id => parseFloat(field(id)?.value) || 0;

  // The one place where the bill is worked out. The server repeats the same sums and refuses a mismatch.
  function totals() {
    const subtotal = money(cart.reduce((sum, i) => sum + money(i.price * i.quantity - i.discount), 0));
    const discountType = field('discountTypeSelect').value;
    const discountValue = number('cartDiscountInput');
    const discount = Math.min(subtotal, money(discountType === 'percentage' ? subtotal * discountValue / 100 : discountValue));
    const taxRate = number('cartTaxInput');
    const tax = money((subtotal - discount) * taxRate / 100);
    const total = money(subtotal - discount + tax);
    const tradeIn = field('tradeInToggle')?.checked ? money(number('tradeInValue')) : 0;
    return { subtotal, discountType, discountValue, discount, taxRate, tax, total, tradeIn, payable: money(Math.max(0, total - tradeIn)) };
  }

  function paymentType() {
    return document.querySelector('input[name="payment_type_radio"]:checked')?.value || 'cash';
  }

  function recalculateCart() {
    const t = totals();
    saleToken = null; // the bill changed, so this is a different sale
    field('cartSubtotalDisplay').textContent = '৳' + t.subtotal.toFixed(2);
    field('cartTotalDisplay').textContent = '৳' + t.total.toFixed(2);
    field('payBtnAmount').textContent = t.total.toFixed(2);
  }

  // Open Checkout Modal
  function openPaymentModal() {
    if (cart.length === 0) {
      alert('Cart is empty! Add products before checking out.');
      return;
    }
    field('modalPayableTotalDisplay').textContent = '৳' + totals().total.toFixed(2);
    field('pay_cash').checked = true;
    onPaymentTypeChange('cash');
    bootstrap.Modal.getOrCreateInstance(field('paymentModal')).show();
  }

  // Customer Selection Change Listener
  function onCustomerChange() {
    const select = document.getElementById('customerSelect');
    if (!select || select.selectedIndex < 0) return;
    const opt = select.options[select.selectedIndex];
    if (!opt) return;

    const isWalkIn = parseInt(opt.getAttribute('data-walkin') || '0');
    const canDue = parseInt(opt.getAttribute('data-can-due') || '0');
    const creditLimit = parseFloat(opt.getAttribute('data-credit-limit') || '0');
    const totalDue = parseFloat(opt.getAttribute('data-due') || '0');
    const bin = opt.getAttribute('data-bin') || '';

    // Update customer credit status badge
    const badge = document.getElementById('customerCreditBadge');
    const badgeText = document.getElementById('creditBadgeText');
    const limitText = document.getElementById('creditLimitText');

    if (badge && badgeText && limitText) {
      if (isWalkIn) {
        badge.className = 'small px-2 py-1 rounded border mb-2 d-flex justify-content-between align-items-center bg-light text-muted border-light';
        badgeText.innerHTML = '<i class="bi bi-person me-1"></i> Walk-in (Cash / Digital Only)';
        limitText.textContent = '';
      } else if (canDue) {
        badge.className = 'small px-2 py-1 rounded border mb-2 d-flex justify-content-between align-items-center bg-success-subtle text-success border-success-subtle';
        badgeText.innerHTML = '<i class="bi bi-check-circle me-1"></i> Credit / Due Authorized';
        if (creditLimit > 0) {
          const avail = Math.max(0, creditLimit - totalDue);
          limitText.textContent = 'Avail: ৳' + avail.toFixed(2);
        } else {
          limitText.textContent = 'No Limit';
        }
      } else {
        badge.className = 'small px-2 py-1 rounded border mb-2 d-flex justify-content-between align-items-center bg-warning-subtle text-dark border-warning-subtle';
        badgeText.innerHTML = '<i class="bi bi-shield-lock me-1"></i> Credit Blocked (Cash Only)';
        limitText.textContent = totalDue > 0 ? 'Due: ৳' + totalDue.toFixed(2) : '';
      }
    }

    // Pre-fill modal customer BIN if available
    const binInput = document.getElementById('modalCustomerBin');
    if (binInput) {
      binInput.value = bin;
    }

    // Recheck change & due in modal if open
    calculateChangeAndDue();
  }

  // Payment Type Change
  function onPaymentTypeChange(type) {
    const split = type === 'split';
    const received = field('modalReceivedAmountInput');
    field('splitFields').style.display = split ? '' : 'none';
    field('quickCashButtons').style.visibility = type === 'cash' ? 'visible' : 'hidden';
    received.readOnly = split;
    document.querySelectorAll('.js-split').forEach(i => i.value = '');
    received.value = split || type === 'credit' ? '0.00' : totals().payable.toFixed(2);
    calculateChangeAndDue();
  }

  function onSplitInput() {
    let sum = 0;
    document.querySelectorAll('.js-split').forEach(i => sum += parseFloat(i.value) || 0);
    field('modalReceivedAmountInput').value = sum.toFixed(2);
    calculateChangeAndDue();
  }

  function onTradeInChange() {
    const t = totals();
    field('tradeInFields').style.display = field('tradeInToggle').checked ? '' : 'none';
    field('tradeInPayable').textContent = '৳' + t.payable.toFixed(2);
    if (!['split', 'credit'].includes(paymentType())) {
      field('modalReceivedAmountInput').value = t.payable.toFixed(2);
    }
    calculateChangeAndDue();
  }

  // Calculate Change & Due in Modal with Credit Control Guardrails
  function calculateChangeAndDue() {
    const t = totals();
    const grandTotal = t.payable;
    const receivedInput = field('modalReceivedAmountInput');
    if (!receivedInput) return;
    const received = parseFloat(receivedInput.value) || 0;

    const change = money(Math.max(0, received - grandTotal));
    const due = money(Math.max(0, grandTotal - received));

    const changeDisplay = document.getElementById('modalChangeDisplay');
    const dueDisplay = document.getElementById('modalDueDisplay');
    if (changeDisplay) changeDisplay.textContent = '৳' + change.toFixed(2);
    if (dueDisplay) dueDisplay.textContent = '৳' + due.toFixed(2);

    // Credit Control Guardrail Verification
    const select = document.getElementById('customerSelect');
    if (!select || select.selectedIndex < 0) return;
    const opt = select.options[select.selectedIndex];
    if (!opt) return;

    const isWalkIn = parseInt(opt.getAttribute('data-walkin') || '0');
    const canDue = parseInt(opt.getAttribute('data-can-due') || '0');
    const creditLimit = parseFloat(opt.getAttribute('data-credit-limit') || '0');
    const currentDue = parseFloat(opt.getAttribute('data-due') || '0');
    const alertBox = document.getElementById('creditGuardrailAlert');
    const alertMsg = document.getElementById('creditGuardrailMessage');
    const confirmBtn = document.getElementById('confirmSaleBtn');

    if (!alertBox || !alertMsg || !confirmBtn) return;

    if (t.tradeIn > 0 && (isWalkIn || t.tradeIn > t.total)) {
      alertBox.style.display = 'block';
      alertMsg.textContent = isWalkIn ? 'Choose or add the customer first: the owner of an exchanged item must be on record.' : 'The exchange value cannot be more than the bill.';
      confirmBtn.disabled = true;
      return;
    }

    if (due > 0 || paymentType() === 'credit') {
      if (isWalkIn) {
        alertBox.style.display = 'block';
        alertMsg.textContent = 'Walk-in customer cannot purchase on credit/due. Full payment is required!';
        confirmBtn.disabled = true;
        return;
      }

      if (!canDue) {
        alertBox.style.display = 'block';
        alertMsg.textContent = 'Credit is blocked for this customer! Please enable "Can buy on due" in customer profile or collect full payment (৳' + grandTotal.toFixed(2) + ').';
        confirmBtn.disabled = true;
        return;
      }

      if (creditLimit > 0 && (currentDue + due) > creditLimit) {
        const avail = Math.max(0, creditLimit - currentDue);
        alertBox.style.display = 'block';
        alertMsg.textContent = 'Credit limit exceeded! Limit: ৳' + creditLimit.toFixed(2) + ', Current Due: ৳' + currentDue.toFixed(2) + ', Available Credit: ৳' + avail.toFixed(2) + ', New Due: ৳' + due.toFixed(2);
        confirmBtn.disabled = true;
        return;
      }
    }

    // If valid
    alertBox.style.display = 'none';
    confirmBtn.disabled = false;
  }

  function setExactCash() {
    field('modalReceivedAmountInput').value = totals().payable.toFixed(2);
    calculateChangeAndDue();
  }

  function addCash(amount) {
    const cur = parseFloat(document.getElementById('modalReceivedAmountInput').value) || 0;
    document.getElementById('modalReceivedAmountInput').value = (cur + amount).toFixed(2);
    calculateChangeAndDue();
  }

  // Submit Sale Checkout
  function submitSaleCheckout() {
    if (cart.length === 0) return;

    const btn = document.getElementById('confirmSaleBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

    const t = totals();
    const type = paymentType();
    const received = number('modalReceivedAmountInput');
    const payments = type === 'split'
      ? Array.from(document.querySelectorAll('.js-split')).map(i => ({ method: i.dataset.method, amount: parseFloat(i.value) || 0 })).filter(p => p.amount > 0)
      : (received > 0 ? [{ method: type === 'credit' ? 'cash' : type, amount: received }] : []);

    saleToken = saleToken || newToken();
    const payload = {
      client_token: saleToken,
      customer_id: field('customerSelect').value,
      items: cart.map(item => ({
        product_id: item.product_id,
        quantity: item.quantity,
        price: item.price,
        discount: item.discount,
        serial_number: item.serial_number || null
      })),
      discount_type: t.discountType,
      discount_value: t.discountValue,
      tax_percentage: t.taxRate,
      total_amount: t.total,
      paid_amount: received,
      payment_type: type,
      note: field('modalOrderNote').value,
      attention_to: field('modalAttentionTo')?.value.trim() || null,
      customer_bin: field('modalCustomerBin')?.value.trim() || null,
      payments: payments,
      trade_in: field('tradeInToggle')?.checked ? {
        item_name: field('tradeInName').value.trim(),
        valuation: t.tradeIn,
        serial_number: field('tradeInSerial').value.trim() || null,
        resale_price: number('tradeInResale') || null,
        condition_note: field('tradeInCondition').value.trim() || null
      } : null
    };

    fetch('{{ route("pos.checkout") }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload)
    })
    .then(async res => {
      const data = await res.json();
      if (!res.ok) {
        throw new Error(data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Validation error'));
      }
      return data;
    })
    .then(data => {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Complete Sale (Print Receipt)';

      if (data.success) {
        lastCompletedSale = data;
        applySaleLocally(data);
        resetPosForNextCustomer();
        bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();

        document.getElementById('successInvoiceNo').textContent = 'Invoice: ' + data.invoice_no;
        const successModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('successReceiptModal'));
        successModal.show();
      } else {
        alert(data.message || 'Error occurred while saving sale.');
      }
    })
    .catch(err => {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Complete Sale (Print Receipt)';
      console.error(err);
      alert('Checkout Failed:\n' + err.message);
    });
  }

  // Keep this page's stock and dues right without a reload
  function applySaleLocally(sale) {
    cart.forEach(item => {
      const product = allProducts.find(p => p.id === item.product_id);
      if (!product) return;
      product.stock_quantity = parseFloat(product.stock_quantity) - item.quantity;
      const badge = document.querySelector(`[data-stock-badge="${item.product_id}"]`);
      if (badge) badge.textContent = Math.trunc(product.stock_quantity);
    });
    const option = field('customerSelect').selectedOptions[0];
    option.setAttribute('data-due', (parseFloat(option.getAttribute('data-due')) || 0) + parseFloat(sale.due_amount));
  }

  // Print Receipt in Popup Window
  function printReceiptPopup() {
    if (!lastCompletedSale) return;
    const w = window.open(lastCompletedSale.receipt_url, '_blank', 'width=420,height=600');
    if (w) w.focus();
  }

  function printInvoicePopup() {
    if (!lastCompletedSale) return;
    window.open(lastCompletedSale.invoice_url, '_blank');
  }

  function resetPosForNextCustomer() {
    cart = [];
    renderCart();
    document.getElementById('cartDiscountInput').value = '0';
    document.getElementById('cartTaxInput').value = '{{ $defaultTaxRate }}';
    recalculateCart();
    document.getElementById('modalOrderNote').value = '';
    if (field('modalCustomerBin')) field('modalCustomerBin').value = '';
    if (field('tradeInToggle')) {
      field('tradeInToggle').checked = false;
      ['tradeInName', 'tradeInValue', 'tradeInSerial', 'tradeInResale', 'tradeInCondition'].forEach(id => field(id).value = '');
      field('tradeInFields').style.display = 'none';
    }
    const customers = field('customerSelect');
    customers.value = '{{ $defaultCustomer?->id }}';
    onCustomerChange();
    if (document.getElementById('modalAttentionTo')) document.getElementById('modalAttentionTo').value = '';
    document.getElementById('barcodeScannerInput').focus();
  }

  // Quick Customer Creation via AJAX with Credit & Company Info
  function submitQuickCustomer(e) {
    e.preventDefault();
    const name = document.getElementById('quickCustomerName').value.trim();
    const company = document.getElementById('quickCustomerCompany').value.trim();
    const phone = document.getElementById('quickCustomerPhone').value.trim();
    const bin = document.getElementById('quickCustomerBin').value.trim();
    const creditLimit = parseFloat(document.getElementById('quickCustomerCreditLimit').value) || 0;
    const canDue = document.getElementById('quickCustomerCanDue')?.checked ? 1 : 0;

    fetch('{{ route("customers.store") }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
        'Accept': 'application/json'
      },
      body: JSON.stringify({ 
        name: name, 
        company_name: company,
        phone: phone,
        bin_vat_no: bin,
        credit_limit: creditLimit,
        can_buy_on_due: canDue
      })
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        const select = document.getElementById('customerSelect');
        const opt = document.createElement('option');
        opt.value = data.customer.id;
        opt.setAttribute('data-can-due', data.customer.can_buy_on_due ? 1 : 0);
        opt.setAttribute('data-credit-limit', data.customer.credit_limit || 0);
        opt.setAttribute('data-due', 0);
        opt.setAttribute('data-walkin', 0);
        opt.setAttribute('data-company', data.customer.company_name || '');
        opt.setAttribute('data-bin', data.customer.bin_vat_no || '');
        opt.textContent = `${data.customer.name} ${data.customer.company_name ? '(' + data.customer.company_name + ')' : (data.customer.phone ? '(' + data.customer.phone + ')' : '')}`;
        opt.selected = true;
        select.appendChild(opt);

        onCustomerChange();
        bootstrap.Modal.getInstance(document.getElementById('quickCustomerModal')).hide();
        document.getElementById('quickCustomerForm').reset();
      } else {
        alert('Failed to add customer: ' + (data.message || ''));
      }
    })
    .catch(err => alert('Error adding customer: ' + err.message));
  }

  // Hold / Park Current Sale
  function holdCurrentSale() {
    if (cart.length === 0) {
      alert('Cart is empty. Nothing to hold.');
      return;
    }

    const customerSelect = document.getElementById('customerSelect');
    const customerName = customerSelect.options[customerSelect.selectedIndex].text;

    const heldItem = {
      id: Date.now(),
      time: new Date().toLocaleTimeString(),
      customerName: customerName,
      customerId: customerSelect.value,
      cart: [...cart]
    };

    heldSales.push(heldItem);
    localStorage.setItem('reza_pos_held_sales', JSON.stringify(heldSales));

    cart = [];
    renderCart();
    updateHeldCount();
    alert('Sale has been parked on hold! You can now serve the next customer.');
  }

  function updateHeldCount() {
    document.getElementById('heldCount').textContent = heldSales.length;
  }

  function toggleHoldListModal() {
    const list = document.getElementById('heldSalesList');
    if (heldSales.length === 0) {
      list.innerHTML = '<div class="text-center py-4 text-muted">No sales currently on hold.</div>';
    } else {
      let html = '';
      heldSales.forEach((h, index) => {
        let total = 0;
        h.cart.forEach(i => total += (i.price * i.quantity));
        html += `
          <div class="list-group-item d-flex justify-content-between align-items-center py-2">
            <div>
              <div class="fw-bold text-dark">${escapeHtml(h.customerName)}</div>
              <small class="text-muted">Time: ${h.time} | Items: ${h.cart.length}</small>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="fw-bold text-primary">৳${total.toFixed(2)}</span>
              <button type="button" class="btn btn-sm btn-primary" onclick="restoreHeldSale(${index})">Retrieve</button>
              <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteHeldSale(${index})"><i class="bi bi-trash"></i></button>
            </div>
          </div>
        `;
      });
      list.innerHTML = html;
    }

    new bootstrap.Modal(document.getElementById('heldSalesModal')).show();
  }

  function restoreHeldSale(index) {
    if (cart.length > 0 && !confirm('Restoring will replace current cart. Continue?')) {
      return;
    }
    const retrieved = heldSales.splice(index, 1)[0];
    localStorage.setItem('reza_pos_held_sales', JSON.stringify(heldSales));

    cart = retrieved.cart;
    document.getElementById('customerSelect').value = retrieved.customerId;
    onCustomerChange();
    renderCart();
    updateHeldCount();
    bootstrap.Modal.getInstance(document.getElementById('heldSalesModal')).hide();
  }

  function deleteHeldSale(index) {
    if (confirm('Delete this held sale?')) {
      heldSales.splice(index, 1);
      localStorage.setItem('reza_pos_held_sales', JSON.stringify(heldSales));
      updateHeldCount();
      toggleHoldListModal();
    }
  }
</script>
@endpush
