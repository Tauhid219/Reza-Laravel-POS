<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <title>{{ config('app.name', 'Reza POS') }}</title>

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
      font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background-color: #f5f7fb;
      color: #495057;
    }
  </style>

  <link href="{{ asset('css/bs5-compat.css') }}?v=2" rel="stylesheet" />
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="">

  <div class="page">
    <div class="page-main">

      <!-- Header -->
      @include('layouts.partials.header')

      <!-- Navigation Tabs -->
      @include('layouts.partials.navbar')

      <!-- Content -->
      <div class="my-3 my-md-5">
        <div class="container">
          @isset($header)
            <div class="page-header mb-4">
              <h1 class="page-title font-weight-bold text-dark">{{ $header }}</h1>
            </div>
          @endisset

          {{ $slot }}
        </div>
      </div>

    </div>

    <!-- Footer -->
    @include('layouts.partials.footer')

  </div>

  <!-- Scripts -->
  <script src="{{ asset('tabler/js/vendors/jquery-3.2.1.min.js') }}"></script>
  <script src="{{ asset('tabler/js/vendors/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('tabler/js/core.js') }}"></script>
</body>

</html>
