@extends('layouts.owner')

@section('title', 'Pengaturan Kontak Admin')

@section('content')
<div class="owner-form-page owner-contact-settings-page">
    <nav class="owner-form-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('owner.dashboard') }}">Dashboard</a>
        <span aria-hidden="true">/</span>
        <span>Kontak Admin</span>
    </nav>

    <header class="workspace-page-header">
        <div>
            <p class="owner-recap-eyebrow">OWNER / KANAL DUKUNGAN</p>
            <h1>Pengaturan kontak Admin</h1>
            <p>Atur nomor WhatsApp, email, kanal media sosial resmi, dan jadwal layanan Admin yang tampil untuk pelanggan.</p>
        </div>
        <a href="{{ route('po.info') }}" class="workspace-back-link" target="_blank" rel="noopener noreferrer">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat di Informasi PO
        </a>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="owner-product-edit-panel p-3 p-md-4">
                <form action="{{ route('owner.contact-settings.update') }}" method="POST" class="owner-product-form">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-12">
                            <h2 class="h6 fw-semibold mb-1">Kontak Langsung Admin</h2>
                            <p class="small text-muted mb-0">Digunakan pada tombol hubungi Admin di Informasi PO, Footer, dan Detail Pesanan Pelanggan.</p>
                        </div>

                        <div class="col-md-6">
                            <label for="whatsapp_number" class="form-label small fw-semibold">Nomor WhatsApp Admin</label>
                            <input
                                type="tel"
                                class="form-control @error('whatsapp_number') is-invalid @enderror"
                                id="whatsapp_number"
                                name="whatsapp_number"
                                value="{{ old('whatsapp_number', $contact['whatsapp_number']) }}"
                                placeholder="Contoh: 081234567890"
                                autocomplete="tel"
                                aria-invalid="{{ $errors->has('whatsapp_number') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('whatsapp_number') ? 'whatsapp-help whatsapp-error' : 'whatsapp-help' }}"
                            >
                            <div class="form-text small" id="whatsapp-help">Nomor seluler Indonesia (format 08xx atau +628xx). Kosongkan untuk menonaktifkan tombol WhatsApp.</div>
                            @error('whatsapp_number')
                                <div class="invalid-feedback small" id="whatsapp-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="support_email" class="form-label small fw-semibold">Email Dukungan Admin</label>
                            <input
                                type="email"
                                class="form-control @error('support_email') is-invalid @enderror"
                                id="support_email"
                                name="support_email"
                                value="{{ old('support_email', $contact['support_email']) }}"
                                placeholder="Contoh: admin@uyuyjastip.id"
                                autocomplete="email"
                                aria-invalid="{{ $errors->has('support_email') ? 'true' : 'false' }}"
                                @if($errors->has('support_email')) aria-describedby="email-error" @endif
                            >
                            @error('support_email')
                                <div class="invalid-feedback small" id="email-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="whatsapp_greeting" class="form-label small fw-semibold">Pesan Pembuka Otomatis WhatsApp</label>
                            <textarea
                                class="form-control @error('whatsapp_greeting') is-invalid @enderror"
                                id="whatsapp_greeting"
                                name="whatsapp_greeting"
                                rows="2"
                                maxlength="300"
                                placeholder="Halo Admin Uyuy Jastip, saya ingin bertanya mengenai pre-order parfum."
                                aria-invalid="{{ $errors->has('whatsapp_greeting') ? 'true' : 'false' }}"
                                @if($errors->has('whatsapp_greeting')) aria-describedby="greeting-error" @endif
                            >{{ old('whatsapp_greeting', $contact['whatsapp_greeting']) }}</textarea>
                            @error('whatsapp_greeting')
                                <div class="invalid-feedback small" id="greeting-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 pt-2 border-top">
                            <h2 class="h6 fw-semibold mb-1">Kanal Media Sosial Resmi</h2>
                            <p class="small text-muted mb-0">Gunakan tautan HTTPS lengkap agar aman dibuka dari browser pelanggan.</p>
                        </div>

                        <div class="col-md-6">
                            <label for="instagram_url" class="form-label small fw-semibold">Instagram (HTTPS)</label>
                            <input
                                type="url"
                                class="form-control @error('instagram_url') is-invalid @enderror"
                                id="instagram_url"
                                name="instagram_url"
                                value="{{ old('instagram_url', $contact['instagram_url']) }}"
                                placeholder="https://www.instagram.com/uyuyjastip"
                                aria-invalid="{{ $errors->has('instagram_url') ? 'true' : 'false' }}"
                                @if($errors->has('instagram_url')) aria-describedby="instagram-error" @endif
                            >
                            @error('instagram_url')
                                <div class="invalid-feedback small" id="instagram-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="tiktok_url" class="form-label small fw-semibold">TikTok (HTTPS)</label>
                            <input
                                type="url"
                                class="form-control @error('tiktok_url') is-invalid @enderror"
                                id="tiktok_url"
                                name="tiktok_url"
                                value="{{ old('tiktok_url', $contact['tiktok_url']) }}"
                                placeholder="https://www.tiktok.com/@uyuyjastip"
                                aria-invalid="{{ $errors->has('tiktok_url') ? 'true' : 'false' }}"
                                @if($errors->has('tiktok_url')) aria-describedby="tiktok-error" @endif
                            >
                            @error('tiktok_url')
                                <div class="invalid-feedback small" id="tiktok-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="threads_url" class="form-label small fw-semibold">Threads (HTTPS)</label>
                            <input
                                type="url"
                                class="form-control @error('threads_url') is-invalid @enderror"
                                id="threads_url"
                                name="threads_url"
                                value="{{ old('threads_url', $contact['threads_url']) }}"
                                placeholder="https://www.threads.net/@uyuyjastip"
                                aria-invalid="{{ $errors->has('threads_url') ? 'true' : 'false' }}"
                                @if($errors->has('threads_url')) aria-describedby="threads-error" @endif
                            >
                            @error('threads_url')
                                <div class="invalid-feedback small" id="threads-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 pt-2 border-top">
                            <h2 class="h6 fw-semibold mb-1">Jam Operasional &amp; Catatan Layanan</h2>
                        </div>

                        <div class="col-md-6">
                            <label for="operational_hours" class="form-label small fw-semibold">Jam Operasional Admin <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control @error('operational_hours') is-invalid @enderror"
                                id="operational_hours"
                                name="operational_hours"
                                value="{{ old('operational_hours', $contact['operational_hours']) }}"
                                required
                                maxlength="120"
                                placeholder="Selasa – Minggu, 09.00 – 19.00 WIB"
                                aria-invalid="{{ $errors->has('operational_hours') ? 'true' : 'false' }}"
                                @if($errors->has('operational_hours')) aria-describedby="hours-error" @endif
                            >
                            @error('operational_hours')
                                <div class="invalid-feedback small" id="hours-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="recap_day_note" class="form-label small fw-semibold">Catatan Hari Rekapitulasi</label>
                            <input
                                type="text"
                                class="form-control @error('recap_day_note') is-invalid @enderror"
                                id="recap_day_note"
                                name="recap_day_note"
                                value="{{ old('recap_day_note', $contact['recap_day_note']) }}"
                                maxlength="120"
                                placeholder="Senin: Rekapitulasi vendor"
                                aria-invalid="{{ $errors->has('recap_day_note') ? 'true' : 'false' }}"
                                @if($errors->has('recap_day_note')) aria-describedby="recap-error" @endif
                            >
                            @error('recap_day_note')
                                <div class="invalid-feedback small" id="recap-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="response_note" class="form-label small fw-semibold">Catatan Waktu Balas</label>
                            <input
                                type="text"
                                class="form-control @error('response_note') is-invalid @enderror"
                                id="response_note"
                                name="response_note"
                                value="{{ old('response_note', $contact['response_note']) }}"
                                maxlength="255"
                                placeholder="Pesan di luar jam operasional akan dibalas pada hari kerja berikutnya."
                                aria-invalid="{{ $errors->has('response_note') ? 'true' : 'false' }}"
                                @if($errors->has('response_note')) aria-describedby="response-error" @endif
                            >
                            @error('response_note')
                                <div class="invalid-feedback small" id="response-error">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <a href="{{ route('owner.dashboard') }}" class="btn btn-outline-secondary">Kembali</a>
                        <button type="submit" class="btn btn-dark px-4">
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Kontak Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <aside class="po-aside-panel owner-contact-preview" aria-label="Pratinjau kartu Kontak Admin">
                <p class="home-eyebrow">PRATINJAU PELANGGAN</p>
                <h2>Tanyakan kepada Admin</h2>
                <p>Hubungi kanal resmi Uyuy Jastip untuk pertanyaan produk, jadwal PO, atau status pesanan.</p>

                @if($contact['whatsapp_url'])
                    <a href="{{ $contact['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark w-100 po-contact-primary-btn">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp Admin
                    </a>
                    @if($contact['whatsapp_display'])
                        <div class="po-contact-phone-row">
                            <span>{{ $contact['whatsapp_display'] }}</span>
                            <button type="button" class="editorial-copy-btn" data-copy-text="{{ $contact['whatsapp_number'] }}">Salin</button>
                        </div>
                    @endif
                @endif

                <div class="po-contact-links">
                    @foreach($contact['channels'] as $key => $channel)
                        @continue($key === 'whatsapp')
                        <a href="{{ $channel['url'] }}" target="_blank" rel="noopener noreferrer">
                            <span class="po-contact-channel-label">
                                <i class="bi {{ $channel['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $channel['label'] }}</span>
                                @if($channel['handle'])
                                    <small>{{ $channel['handle'] }}</small>
                                @endif
                            </span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                    @if($contact['support_email'])
                        <a href="mailto:{{ $contact['support_email'] }}">
                            <span class="po-contact-channel-label">
                                <i class="bi bi-envelope" aria-hidden="true"></i>
                                <span>Email Admin</span>
                                <small>{{ $contact['support_email'] }}</small>
                            </span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    @endif
                </div>

                @if(!$contact['has_any_channel'])
                    <p class="po-aside-note mt-2 mb-0">Belum ada kanal aktif. Isi minimal nomor WhatsApp atau media sosial lalu simpan.</p>
                @endif

                <p class="po-aside-note mt-3 mb-0">
                    <strong>{{ $contact['operational_hours'] }}</strong><br>
                    {{ $contact['response_note'] }}
                </p>
            </aside>
        </div>
    </div>
</div>
@endsection
