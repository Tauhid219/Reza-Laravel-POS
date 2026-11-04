<!-- ======= Tabler Footer ======= -->
<footer class="footer border-top mt-auto py-3 bg-white">
  <div class="container">
    <div class="row align-items-center flex-row-reverse">
      <div class="col-auto ml-lg-auto">
        <ul class="list-inline list-inline-dots mb-0">
          <li class="list-inline-item"><a href="{{ url('/pos') }}" class="text-muted"><i class="fe fe-shopping-cart mr-1"></i>POS Counter</a></li>
          <li class="list-inline-item"><a href="{{ url('/reports/sales') }}" class="text-muted"><i class="fe fe-bar-chart mr-1"></i>Sales Report</a></li>
          <li class="list-inline-item"><a href="{{ url('/cash-register') }}" class="text-muted"><i class="fe fe-inbox mr-1"></i>Drawer</a></li>
        </ul>
      </div>
      <div class="col-12 col-lg-auto mt-3 mt-lg-0 text-center text-muted small">
        Copyright &copy; {{ date('Y') }} <a href="{{ url('/') }}" class="font-weight-bold text-dark">{{ \App\Models\Setting::get('company_name', 'Reza POS') }}</a>. All rights reserved.
      </div>
    </div>
  </div>
</footer>
