<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1e1e1a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Operasional') - Uyuy Jastip</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Custom Uyuy Jastip Theme -->
    @stack('styles')
</head>
@php
    $isAdminRoot = request()->routeIs('admin.dashboard');
    $adminBackFallback = match (true) {
        request()->routeIs('admin.orders.show') => route('admin.orders.index'),
        request()->routeIs('admin.payments.verify') => route('admin.payments.index'),
        request()->routeIs('admin.cancellations.show') => route('admin.cancellations.index'),
        default => route('admin.dashboard'),
    };
@endphp
<body class="role-admin" data-nav-root="{{ $isAdminRoot ? 'true' : 'false' }}" data-nav-auth="{{ auth()->check() ? 'true' : 'false' }}">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <!-- Top Navigation Bar for Admin -->
    <nav class="navbar navbar-expand-lg navbar-dark role-topbar sticky-top" aria-label="Navigasi atas Admin">
        <div class="container-fluid px-3">
            <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('images/logo-emblem-light.png') }}" alt="" width="32" height="32" class="role-brand-mark">
                <span class="font-heading">Uyuy Jastip</span>
                <span class="role-topbar-badge ms-1">Admin Operasional</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminTopNav" aria-controls="adminTopNav" aria-expanded="false" aria-label="Buka atau tutup menu atas Admin">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="adminTopNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                    @if(auth()->user()?->isOwner())
                        <li class="nav-item">
                            <a href="{{ route('owner.dashboard') }}" class="nav-link">
                                <i class="bi bi-speedometer2" aria-hidden="true"></i> Panel Owner
                            </a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a href="{{ route('home') }}" class="nav-link" target="_blank" rel="noopener noreferrer">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat Toko
                        </a>
                    </li>
                    <li class="nav-item role-topbar-user">
                        <i class="bi bi-person-circle" aria-hidden="true"></i> {{ auth()->user()->name ?? 'Admin Staf' }}
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin App Container -->
    <div class="container-fluid role-shell">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 col-xl-2 p-0 role-sidebar">
                @include('components.sidebar-admin')
            </div>

            <!-- Main Operational Area -->
            <main id="main-content" class="col-lg-9 col-xl-10 p-4 main-content role-main" tabindex="-1">
                @unless($isAdminRoot)
                    <div class="editorial-back-inline editorial-back-wrapper">
                        <x-back-button :fallback="$adminBackFallback" />
                    </div>
                @endunless

                <x-flash-messages validation-title="Pemeriksaan data gagal:" />

                @yield('content')
            </main>
        </div>
    </div>

    <x-confirm-modal />

    @stack('scripts')
</body>
</html>

