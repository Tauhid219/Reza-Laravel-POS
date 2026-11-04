<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>{{ \App\Models\Setting::get('company_name', 'Reza POS') }} - Authentication</title>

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
    body {
      background-color: #f5f7fb;
      font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }
    .col-login {
      max-width: 26rem;
    }
  </style>
</head>

<body class="">

  <div class="page">
    <div class="page-single">
      <div class="container">
        <div class="row">
          <div class="col col-login mx-auto py-5">

            <!-- Brand Logo -->
            <div class="text-center mb-5">
              <a href="{{ url('/') }}">
                <img src="{{ asset('assets/img/logo.png') }}" style="max-height: 52px;" alt="Logo">
              </a>
              <h3 class="font-weight-bold mt-2 text-dark">{{ \App\Models\Setting::get('company_name', 'Reza POS') }}</h3>
              <p class="text-muted small">Modern Point of Sale & Inventory Management</p>
            </div>

            <!-- Content Card -->
            <div class="card shadow-sm border-0">
              <div class="card-body p-5">
                {{ $slot }}
              </div>
            </div>

            <div class="text-center text-muted small mt-4">
              &copy; {{ date('Y') }} <strong>{{ \App\Models\Setting::get('company_name', 'Reza POS') }}</strong>. All Rights Reserved.
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="{{ asset('tabler/js/vendors/jquery-3.2.1.min.js') }}"></script>
  <script src="{{ asset('tabler/js/vendors/bootstrap.bundle.min.js') }}"></script>
</body>

</html>
