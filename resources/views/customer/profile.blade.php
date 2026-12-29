@extends('layouts.app')

@section('title', 'Profil & Alamat Pengiriman — Uyuy Jastip')

@section('content')
<div class="container py-5 customer-checkout-page">
    <x-breadcrumb variant="customer" :items="[
        ['label' => 'Beranda', 'url' => route('home')],
        ['label' => 'Dashboard', 'url' => route('customer.dashboard')],
        ['label' => 'Profil & Alamat'],
    ]" />

    <x-customer-portal-nav />

    <header class="customer-checkout-header">
        <div>
            <p class="home-eyebrow">AKUN PELANGGAN</p>
            <h1>Profil &amp; alamat pengiriman</h1>
            <p>Perbarui data diri dan alamat default Anda agar pengisian checkout pada batch pre-order berikutnya lebih cepat.</p>
        </div>
    </header>

    <section class="customer-profile-card" aria-labelledby="profileFormTitle">
        <h2 id="profileFormTitle" class="visually-hidden">Formulir Profil Pelanggan</h2>

        <form action="{{ route('customer.profile.update') }}" method="POST" class="customer-checkout-form">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="customer-checkout-field">
                        <label for="full_name">Nama lengkap <span aria-hidden="true">*</span></label>
                        <input id="full_name" type="text" name="full_name" value="{{ old('full_name', $customer->full_name ?? auth()->user()->name) }}" autocomplete="name" required aria-invalid="{{ $errors->has('full_name') ? 'true' : 'false' }}" @if($errors->has('full_name')) aria-describedby="full-name-error" @endif>
                        @error('full_name')<p class="customer-checkout-error" id="full-name-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="customer-checkout-field">
                        <label for="email_readonly">Alamat email</label>
                        <input id="email_readonly" type="email" value="{{ auth()->user()->email }}" disabled aria-describedby="email-readonly-help">
                        <small id="email-readonly-help">Email akun digunakan untuk login dan tidak dapat diubah di halaman ini.</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="customer-checkout-field">
                        <label for="phone_number">Nomor WhatsApp aktif <span aria-hidden="true">*</span></label>
                        <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number', $customer->phone_number ?? '') }}" placeholder="081234567890" inputmode="tel" autocomplete="tel" required aria-invalid="{{ $errors->has('phone_number') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('phone_number') ? 'phone-number-help phone-number-error' : 'phone-number-help' }}">
                        <small id="phone-number-help">Digunakan admin untuk konfirmasi pembayaran dan pengiriman resi.</small>
                        @error('phone_number')<p class="customer-checkout-error" id="phone-number-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="customer-checkout-field">
                        <label for="city">Kota / Kabupaten <span aria-hidden="true">*</span></label>
                        <input id="city" type="text" name="city" value="{{ old('city', $customer->city ?? '') }}" placeholder="Contoh: Jakarta Selatan" autocomplete="address-level2" required aria-invalid="{{ $errors->has('city') ? 'true' : 'false' }}" @if($errors->has('city')) aria-describedby="city-error" @endif>
                        @error('city')<p class="customer-checkout-error" id="city-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="customer-checkout-field">
                        <label for="default_address">Alamat pengiriman default <span aria-hidden="true">*</span></label>
                        <textarea id="default_address" name="default_address" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan" autocomplete="street-address" required aria-invalid="{{ $errors->has('default_address') ? 'true' : 'false' }}" @if($errors->has('default_address')) aria-describedby="default-address-error" @endif>{{ old('default_address', $customer->default_address ?? '') }}</textarea>
                        @error('default_address')<p class="customer-checkout-error" id="default-address-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="customer-checkout-field">
                        <label for="postal_code">Kode pos <span class="customer-checkout-optional">Opsional</span></label>
                        <input id="postal_code" type="text" name="postal_code" value="{{ old('postal_code', $customer->postal_code ?? '') }}" inputmode="numeric" spellcheck="false" maxlength="5" pattern="[0-9]{5}" placeholder="12430" autocomplete="postal-code" aria-invalid="{{ $errors->has('postal_code') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('postal_code') ? 'postal-code-help postal-code-error' : 'postal-code-help' }}">
                        <small id="postal-code-help">5 digit angka kode pos.</small>
                        @error('postal_code')<p class="customer-checkout-error" id="postal-code-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('customer.dashboard') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-dark px-4">
                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Simpan perubahan
                </button>
            </div>
        </form>
    </section>

    <section class="customer-profile-card mt-4" aria-labelledby="passwordFormTitle">
        <div class="customer-profile-section-head mb-3">
            <p class="home-eyebrow mb-1">KEAMANAN AKUN</p>
            <h2 id="passwordFormTitle" class="h5 mb-1">Ubah kata sandi</h2>
            <p class="text-muted small mb-0">Gunakan minimal 8 karakter yang sulit ditebak untuk menjaga keamanan akun dan riwayat transaksi Anda.</p>
        </div>

        <form action="{{ route('customer.profile.password') }}" method="POST" class="customer-checkout-form">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-4">
                    <div class="customer-checkout-field">
                        <label for="current_password">Kata sandi saat ini <span aria-hidden="true">*</span></label>
                        <div class="customer-password-field-wrap @error('current_password') is-invalid-group @enderror">
                            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required aria-invalid="{{ $errors->has('current_password') ? 'true' : 'false' }}" @if($errors->has('current_password')) aria-describedby="current-password-error" @endif>
                            <button type="button" class="auth-password-toggle" data-password-toggle="current_password" aria-label="Tampilkan kata sandi saat ini" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('current_password')<p class="customer-checkout-error" id="current-password-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="customer-checkout-field">
                        <label for="new_password">Kata sandi baru <span aria-hidden="true">*</span></label>
                        <div class="customer-password-field-wrap @error('password') is-invalid-group @enderror">
                            <input id="new_password" type="password" name="password" autocomplete="new-password" minlength="8" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="{{ $errors->has('password') ? 'new-password-help new-password-error' : 'new-password-help' }}">
                            <button type="button" class="auth-password-toggle" data-password-toggle="new_password" aria-label="Tampilkan kata sandi baru" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <small id="new-password-help">Minimal 8 karakter.</small>
                        @error('password')<p class="customer-checkout-error" id="new-password-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="customer-checkout-field">
                        <label for="password_confirmation">Konfirmasi kata sandi baru <span aria-hidden="true">*</span></label>
                        <div class="customer-password-field-wrap @error('password_confirmation') is-invalid-group @enderror">
                            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" @if($errors->has('password_confirmation')) aria-describedby="password-confirmation-error" @endif>
                            <button type="button" class="auth-password-toggle" data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi baru" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password_confirmation')<p class="customer-checkout-error" id="password-confirmation-error" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-outline-dark px-4">
                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Perbarui kata sandi
                </button>
            </div>
        </form>
    </section>
</div>
@endsection
