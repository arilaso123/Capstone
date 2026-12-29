@extends('layouts.app')

@section('title', 'Daftar Akun Pelanggan')

@section('content')
<div class="container py-5 auth-page auth-register-page">
    <div class="auth-card-column auth-card-column-wide">
        <section class="auth-card" aria-labelledby="register-heading">
            <header class="auth-card-header">
                <img src="{{ asset('images/logo-emblem.png') }}" alt="Uyuy Jastip" width="56" height="56" class="auth-brand-mark">
                <p class="home-eyebrow">Pendaftaran</p>
                <h1 id="register-heading">Buat akun pelanggan</h1>
                <p>Daftar untuk membuat pesanan pre-order dan memantau perkembangannya.</p>
            </header>

            <form action="{{ route('register.post') }}" method="POST" class="auth-form auth-register-form">
                @csrf
                <div class="auth-register-grid">
                    <x-input
                        variant="editorial"
                        name="name"
                        label="Nama lengkap"
                        autocomplete="name"
                        placeholder="Nama lengkap Anda"
                        required
                    />
                    <x-input
                        variant="editorial"
                        name="email"
                        label="Alamat email"
                        type="email"
                        autocomplete="email"
                        spellcheck="false"
                        placeholder="nama@email.com"
                        required
                    />
                    <x-input
                        variant="editorial"
                        name="phone_number"
                        label="Nomor WhatsApp"
                        type="tel"
                        autocomplete="tel"
                        placeholder="08123456789"
                        hint="Gunakan nomor aktif untuk konfirmasi pesanan dan pengiriman."
                        required
                    />
                    <x-input
                        variant="editorial"
                        name="city"
                        label="Kota atau kabupaten"
                        autocomplete="address-level2"
                        placeholder="Contoh: Bandung"
                    />
                    <x-input
                        variant="editorial"
                        name="postal_code"
                        label="Kode pos"
                        inputmode="numeric"
                        maxlength="5"
                        pattern="[0-9]{5}"
                        autocomplete="postal-code"
                        placeholder="40123"
                        optional
                    />
                    <div class="customer-checkout-field auth-register-address">
                        <label for="address">Alamat pengiriman <span class="customer-checkout-optional">Opsional</span></label>
                        <textarea id="address" name="address" rows="3" autocomplete="street-address" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, dan kecamatan" aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}" @if($errors->has('address')) aria-describedby="address-error" @endif @class(['is-invalid' => $errors->has('address')])>{{ old('address') }}</textarea>
                        @error('address')<div class="customer-checkout-error" id="address-error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span>{{ $message }}</span></div>@enderror
                    </div>
                    <x-input
                        variant="editorial"
                        name="password"
                        label="Kata sandi"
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
                </div>

                <label class="auth-terms"><input type="checkbox" id="terms" required><span>Saya memahami bahwa pembayaran diverifikasi secara manual oleh Admin dan persetujuan akun tunduk pada ketentuan layanan.</span></label>
                <button type="submit" class="auth-submit">Buat akun pelanggan <span aria-hidden="true">→</span></button>
            </form>

            <footer class="auth-card-footer">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk ke akun</a></footer>
        </section>
    </div>
</div>
@endsection
