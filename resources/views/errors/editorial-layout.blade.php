<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#e5e3dc">
    <title>@yield('title', 'Terjadi Kesalahan') — Uyuy Jastip</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="editorial-error-body">
    <main class="editorial-error-shell">
        <div class="editorial-error-card" role="main">
            <a href="{{ url('/') }}" class="editorial-error-brand" aria-label="Uyuy Jastip Beranda">
                <img src="{{ asset('images/logo-emblem.png') }}" alt="" width="34" height="34">
                <span>Uyuy Jastip</span>
            </a>

            <p class="editorial-error-code" aria-hidden="true">@yield('code')</p>
            <p class="editorial-error-eyebrow">@yield('eyebrow')</p>
            <h1 class="editorial-error-title">@yield('heading')</h1>
            <p class="editorial-error-message">@yield('message')</p>

            <div class="editorial-error-actions">
                <a href="{{ url('/') }}" class="btn btn-dark">
                    <i class="bi bi-house-door me-1" aria-hidden="true"></i> Kembali ke Beranda
                </a>
                <a href="{{ url('/katalog') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-grid me-1" aria-hidden="true"></i> Jelajahi Katalog
                </a>
            </div>

            <footer class="editorial-error-footer">
                <span>Uyuy Jastip · In Parfume Fragrance Bandung</span>
                <span>Kode HTTP @yield('code')</span>
            </footer>
        </div>
    </main>
</body>
</html>
