@extends('layouts.app')

@section('title', 'Masuk Akun — Uyuy Jastip')

@section('content')
<div class="container py-5 auth-page auth-login-page">
    <div class="auth-card-column">
        <section class="auth-card" aria-labelledby="login-heading">
            <header class="auth-card-header">
                <img src="{{ asset('images/logo-emblem.png') }}" alt="Uyuy Jastip" width="56" height="56" class="auth-brand-mark">
                <p class="home-eyebrow">Masuk akun</p>
                <h1 id="login-heading">Selamat datang kembali</h1>
                <p>Masuk untuk melihat pesanan, memantau status pre-order, dan mengelola akun Anda.</p>
            </header>

            <form action="{{ route('login.post') }}" method="POST" class="auth-form">
                @csrf
                <x-input
                    name="email"
                    label="Alamat email"
                    type="email"
                    icon="bi bi-envelope"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    spellcheck="false"
                    required
                    autofocus
                />
                <x-input
                    name="password"
                    label="Kata sandi"
                    type="password"
                    icon="bi bi-shield-lock"
                    placeholder="Masukkan kata sandi"
                    autocomplete="current-password"
                    required
                />

                <div class="auth-form-options">
                    <label for="remember">
                        <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat sesi saya</span>
                    </label>
                    <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>

                <button type="submit" class="auth-submit">
                    <span>Masuk ke akun</span>
                    <span aria-hidden="true">→</span>
                </button>
            </form>

            <footer class="auth-card-footer">
                Belum memiliki akun pelanggan? <a href="{{ route('register') }}">Daftar sekarang</a>
            </footer>
        </section>
    </div>
</div>
@endsection
