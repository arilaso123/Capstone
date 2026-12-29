@extends('layouts.app')

@section('title', 'Atur Kata Sandi Baru')

@section('content')
<div class="container py-5 auth-page auth-recovery-page">
    <div class="auth-card-column">
        <section class="auth-card" aria-labelledby="reset-password-heading">
            <header class="auth-card-header">
                <img src="{{ asset('images/logo-emblem.png') }}" alt="Uyuy Jastip" width="56" height="56" class="auth-brand-mark">
                <p class="home-eyebrow">Pemulihan akun</p>
                <h1 id="reset-password-heading">Buat kata sandi baru</h1>
                <p>Gunakan kata sandi yang kuat dan konfirmasikan sebelum menyimpan.</p>
            </header>

            <form method="POST" action="{{ route('password.update') }}" class="auth-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-input
                    variant="editorial"
                    name="email"
                    label="Alamat email"
                    type="email"
                    :value="$email"
                    autocomplete="email"
                    spellcheck="false"
                    required
                />
                <x-input
                    variant="editorial"
                    name="password"
                    label="Kata sandi baru"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    required
                />
                <x-input
                    variant="editorial"
                    name="password_confirmation"
                    label="Konfirmasi kata sandi"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi"
                    required
                />
                <button class="auth-submit" type="submit">Simpan kata sandi <span aria-hidden="true">→</span></button>
            </form>
        </section>
    </div>
</div>
@endsection
