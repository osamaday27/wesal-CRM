<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
      data-layout="vertical" data-topbar="light" data-sidebar="light" data-sidebar-size="lg"
      data-sidebar-image="none" data-preloader="disable">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="Wesal CRM - نظام إدارة علاقات العملاء">
    <meta name="author" content="Wesal">
    @include('layouts.head')
    @livewireStyles
</head>
{{-- Module styling hook, e.g. "mod-finance" for every finance.* route --}}
<body class="mod-{{ \Illuminate\Support\Str::before(request()->route()?->getName() ?? 'app', '.') }}">
<div id="layout-wrapper">
    @include('layouts.main-header')
    @include('layouts.main-sidebar')

    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                @yield('content')
            </div>
        </div>

        @include('layouts.javascript')
        {{-- footer.blade closes .main-content and #layout-wrapper --}}
        @include('layouts.footer')
        @include('layouts.json_function')
        @livewireScripts
        @yield('scripts')
        @stack('scripts')
</body>
</html>
