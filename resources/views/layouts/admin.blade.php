<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::get('company_name', 'Reza POS') }}</title>
  <meta name="description" content="Modern Point of Sale & Inventory Management System">

  <!-- Favicons -->
  <link href="{{ asset('assets/img/favicon.png') }}" rel="icon" type="image/png">
  <link href="{{ asset('assets/img/apple-touch-icon.png') }}" rel="apple-touch-icon">

  <!-- Google Fonts & FontAwesome -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,300i,400,400i,500,500i,600,600i,700,700i&amp;subset=latin-ext">
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

  <!-- Tabler Core CSS -->
  <link href="{{ asset('tabler/css/dashboard.css') }}" rel="stylesheet" />

  <!-- Bootstrap Icons & Feather Integration -->
  <link href="{{ asset('tabler/plugins/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet" />

  <style>
    /* Tabler Custom UI Tweaks */
    body {
      font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background-color: #f5f7fb;
      color: #495057;
    }
    .page-main {
      flex: 1 1 auto;
      display: flex;
      flex-direction: column;
    }
    .header-brand-img {
      max-height: 2.2rem;
    }
    .badge-number {
      position: absolute;
      top: -2px;
      right: -4px;
      font-size: 9px;
      padding: 2px 4px;
    }
    .table td, .table th {
      vertical-align: middle;
    }
    .card {
      border: 1px solid rgba(0, 40, 100, 0.12);
      box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
      border-radius: 4px;
    }
    .card-header {
      background-color: transparent;
      border-bottom: 1px solid rgba(0, 40, 100, 0.08);
      padding: 0.85rem 1.25rem;
    }
    .btn-close {
      background: transparent;
      border: 0;
      float: right;
      font-size: 1.25rem;
      font-weight: 700;
      line-height: 1;
      color: #000;
      opacity: .5;
      cursor: pointer;
    }
    .btn-close:before {
      content: "×";
    }
  </style>

  <!-- Custom Styles per Page -->
  @stack('styles')
</head>

<body class="">

  <div class="page">
    <div class="page-main">

      <!-- Header -->
      @include('layouts.partials.header')

      <!-- Navigation Tabs -->
      @include('layouts.partials.navbar')

      <!-- Content Area -->
      <div class="my-3 my-md-5">
        <div class="container">

          <!-- Page Header & Actions -->
          <div class="page-header d-flex justify-content-between align-items-center mb-4">
            <div>
              <h1 class="page-title font-weight-bold text-dark">
                @yield('page-title', 'Dashboard')
              </h1>
              <div class="page-subtitle text-muted small mt-1">
                @yield('breadcrumb')
              </div>
            </div>
            <div class="page-options d-flex align-items-center">
              @yield('page-actions')
            </div>
          </div>

          <!-- Flash Alert Messages -->
          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <i class="fe fe-check-circle mr-2"></i>
              {{ session('success') }}
              <button type="button" class="close" data-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="fe fe-alert-octagon mr-2"></i>
              {{ session('error') }}
              <button type="button" class="close" data-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="fe fe-alert-triangle mr-2"></i>
              <strong>Please check the errors below:</strong>
              <ul class="mb-0 mt-1 pl-4">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="close" data-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          <!-- Yield Page Content -->
          @yield('content')

        </div>
      </div><!-- End Content Area -->

    </div><!-- End .page-main -->

    <!-- Footer -->
    @include('layouts.partials.footer')

  </div><!-- End .page -->

  <!-- Scripts -->
  <script src="{{ asset('tabler/js/vendors/jquery-3.2.1.min.js') }}"></script>
  <script src="{{ asset('tabler/js/vendors/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('tabler/js/core.js') }}"></script>

  <!-- Bootstrap 5 attribute polyfill for Tabler Bootstrap 4 compatibility -->
  <script>
    $(function() {
      // Compatibility for data-bs-toggle and data-bs-dismiss
      $(document).on('click', '[data-bs-toggle="dropdown"]', function(e) {
        $(this).dropdown('toggle');
      });
      $(document).on('click', '[data-bs-toggle="modal"]', function(e) {
        var target = $(this).attr('data-bs-target') || $(this).attr('href');
        if (target) { $(target).modal('show'); }
      });
      $(document).on('click', '[data-bs-dismiss="modal"]', function(e) {
        $(this).closest('.modal').modal('hide');
      });
      $(document).on('click', '[data-bs-dismiss="alert"], .btn-close', function(e) {
        $(this).closest('.alert').fadeOut(200, function() { $(this).remove(); });
      });
      $(document).on('click', '[data-bs-toggle="collapse"]', function(e) {
        var target = $(this).attr('data-bs-target') || $(this).attr('href');
        if (target) { $(target).collapse('toggle'); }
      });
    });
  </script>

  <!-- Custom Scripts per Page -->
  @stack('scripts')
</body>

</html>
