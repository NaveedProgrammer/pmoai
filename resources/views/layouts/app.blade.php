<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $pmoAppName ?? 'PMO AI')</title>
    @include('partials.brand-favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/pmo.css') }}?v=20261209" rel="stylesheet">
    @stack('styles')
</head>
<body class="pmo-app">
@if(session('success'))<span class="d-none" data-flash-success>{{ session('success') }}</span>@endif
@if(session('error'))<span class="d-none" data-flash-error>{{ session('error') }}</span>@endif

<div class="pmo-layout">
    @include('partials.sidebar')
    <div class="pmo-main">
        @include('partials.topbar')
        <main class="pmo-content">
            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

@auth
    @include('partials.pmo-assistant-chat')
@endauth

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@auth
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.4/dist/purify.min.js"></script>
@endauth
<script src="{{ asset('js/pmo.js') }}?v=20251210b"></script>
@stack('scripts')
</body>
</html>