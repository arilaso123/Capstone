@extends('layouts.app')

@section('title', 'Informasi Pre-Order — Uyuy Jastip')

@section('content')
<div class="container po-information-page py-4">
    <x-breadcrumb variant="public" :items="[
        ['label' => 'Beranda', 'url' => route('home')],
        ['label' => 'Informasi PO'],
    ]" />

    <header class="po-information-header">
        <p class="home-eyebrow">JADWAL DAN PANDUAN</p>
        <h1 data-animate="words">Informasi pre-order</h1>
        <p>Ketahui jadwal pemesanan, pembayaran, dan cara memantau pesanan di Uyuy Jastip.</p>
    </header>

    <div class="po-information-layout">
        <div class="po-information-main">
            @php
                $todayCarbon = \Illuminate\Support\Carbon::parse($todayWib ?? now('Asia/Jakarta')->toDateString(), 'Asia/Jakarta')->startOfDay();
                $formatIndoDate = static fn ($date) => $date->copy()->locale('id')->translatedFormat('d F Y');
                $nextPoDaysLeft = $nextPo ? max(0, (int) $todayCarbon->diffInDays($nextPo->start_date->copy()->startOfDay(), false)) : null;
                $additionalUpcoming = $activePo
                    ? $upcomingPoPeriods
                    : $upcomingPoPeriods->skip(1);
            @endphp

            <section @class([
                'po-period-panel',
                'is-open' => $activePo && $activePo->isOrderableNow(),
                'is-upcoming' => !$activePo && (bool) $nextPo,
            ]) aria-labelledby="poPeriodTitle">
                @if($activePo)
                    <header class="po-period-panel-header">
                        <div>
                            <p class="home-eyebrow">PERIODE PO BERLANGSUNG</p>
                            <h2 id="poPeriodTitle">{{ $activePo->name }}</h2>
                        </div>
                        <x-status-badge :status="$activePo->isOrderableNow() ? 'Dibuka' : 'Ditutup'" />
                    </header>

                    <dl class="po-period-details">
                        <div><dt>Tanggal mulai</dt><dd>{{ $formatIndoDate($activePo->start_date) }}</dd></div>
                        <div><dt>Tanggal akhir</dt><dd>{{ $formatIndoDate($activePo->end_date) }} · 23.59 WIB</dd></div>
                    </dl>
                    @if($activePo->isOrderableNow())
                        <div class="po-period-countdown-row">
                            <span class="po-countdown-pill" data-po-countdown data-po-end="{{ $activePo->end_date->format('Y-m-d') }}T23:59:59+07:00">
                                <i class="bi bi-clock" aria-hidden="true"></i> Menghitung sisa waktu…
                            </span>
                        </div>
                    @endif
                    <p class="po-period-explanation">
                        {{ $activePo->isOrderableNow() ? 'Checkout tersedia selama status dan rentang tanggal PO mengizinkan pemesanan.' : 'Checkout belum tersedia. Pemesanan hanya dapat dilakukan saat PO berstatus Dibuka dan tanggal saat ini berada dalam rentang jadwal WIB.' }}
                    </p>
                    @if($activePo->notes)
                        <div class="po-period-note"><span>Catatan periode</span>{{ $activePo->notes }}</div>
                    @endif
                @elseif($nextPo)
                    <header class="po-period-panel-header">
                        <div>
                            <p class="home-eyebrow">JADWAL PO BERIKUTNYA</p>
                            <h2 id="poPeriodTitle">{{ $nextPo->name }}</h2>
                        </div>
                        <x-status-badge status="Terjadwal" />
                    </header>

                    <dl class="po-period-details">
                        <div><dt>Tanggal mulai</dt><dd>{{ $formatIndoDate($nextPo->start_date) }} · 00.00 WIB</dd></div>
                        <div><dt>Tanggal akhir</dt><dd>{{ $formatIndoDate($nextPo->end_date) }} · 23.59 WIB</dd></div>
                    </dl>
                    <div class="po-period-countdown-row">
                        <span class="po-upcoming-pill">
                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                            @if($nextPoDaysLeft === 1)
                                Dimulai besok
                            @else
                                Dimulai dalam {{ $nextPoDaysLeft }} hari lagi
                            @endif
                        </span>
                    </div>
                    <p class="po-period-explanation">
                        @if($nextPo->isOpen())
                            Periode pre-order ini telah dijadwalkan oleh Owner. Pemesanan (checkout) akan otomatis dibuka sesuai rentang tanggal di atas menurut waktu WIB.
                        @else
                            Periode pre-order ini telah direncanakan oleh Owner. Pemesanan akan dibuka sesuai rentang tanggal di atas setelah status PO diaktifkan oleh Owner.
                        @endif
                    </p>
                    @if($nextPo->notes)
                        <div class="po-period-note"><span>Catatan periode</span>{{ $nextPo->notes }}</div>
                    @endif
                @else
                    <header class="po-period-panel-header">
                        <div>
                            <p class="home-eyebrow">PERIODE PO</p>
                            <h2 id="poPeriodTitle">Jadwal berikutnya belum tersedia</h2>
                        </div>
                        <x-status-badge status="Ditutup" />
                    </header>

                    <p class="po-period-explanation">Periode baru akan ditampilkan setelah jadwal diumumkan oleh Owner. Katalog tetap dapat dijelajahi untuk melihat produk dan ukuran.</p>
                @endif

                <a href="{{ route('catalog') }}" class="btn {{ $activePo && $activePo->isOrderableNow() ? 'btn-dark' : 'btn-outline-secondary' }} po-period-action">
                    {{ $activePo && $activePo->isOrderableNow() ? 'Jelajahi produk' : ($nextPo ? 'Lihat katalog terlebih dahulu' : 'Lihat katalog') }} <span aria-hidden="true">→</span>
                </a>
            </section>

            @if($additionalUpcoming->isNotEmpty())
                <section class="po-schedule-section" aria-labelledby="poUpcomingScheduleTitle">
                    <header class="po-schedule-header">
                        <div>
                            <p class="home-eyebrow">KALENDER PRE-ORDER</p>
                            <h2 id="poUpcomingScheduleTitle">{{ $activePo ? 'Jadwal PO mendatang' : 'Jadwal PO mendatang lainnya' }}</h2>
                        </div>
                    </header>

                    <ul class="po-schedule-list">
                        @foreach($additionalUpcoming as $scheduledPo)
                            @php
                                $daysUntil = max(0, (int) $todayCarbon->diffInDays($scheduledPo->start_date->copy()->startOfDay(), false));
                            @endphp
                            <li class="po-schedule-item">
                                <div class="po-schedule-item-main">
                                    <strong>{{ $scheduledPo->name }}</strong>
                                    <span class="po-schedule-dates">
                                        <i class="bi bi-calendar3" aria-hidden="true"></i>
                                        {{ $formatIndoDate($scheduledPo->start_date) }} – {{ $formatIndoDate($scheduledPo->end_date) }} WIB
                                    </span>
                                    @if($scheduledPo->notes)
                                        <p class="po-schedule-note">{{ $scheduledPo->notes }}</p>
                                    @endif
                                </div>
                                <div class="po-schedule-item-meta">
                                    <span class="po-upcoming-pill">
                                        {{ $daysUntil === 1 ? 'Besok' : $daysUntil.' hari lagi' }}
                                    </span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="po-faq-section" aria-labelledby="poFaqTitle">
                <header>
                    <p class="home-eyebrow">PERTANYAAN UMUM</p>
                    <h2 id="poFaqTitle" data-animate="words">Panduan singkat pemesanan</h2>
                </header>

                <div class="po-faq-list">
                    <details>
                        <summary>Bagaimana cara melakukan pembayaran?</summary>
                        <p>Ikuti nominal, batas waktu, dan rekening yang tercantum pada rincian pesanan. Setelah transfer, unggah bukti pembayaran melalui halaman pesanan agar Admin dapat memeriksanya.</p>
                    </details>
                    <details>
                        <summary>Kapan saya bisa checkout?</summary>
                        <p>Checkout tersedia saat periode berstatus Dibuka dan tanggal saat ini berada di antara tanggal mulai dan akhir yang ditetapkan, menggunakan waktu WIB.</p>
                    </details>
                    <details>
                        <summary>Bagaimana mengajukan pembatalan?</summary>
                        <p>Ajukan permohonan melalui detail pesanan sebelum barang dikirim. Admin akan meninjau alasan pembatalan. Untuk pesanan yang telah dibayar, Admin perlu mencatat refund manual sebelum menyetujui pembatalan.</p>
                    </details>
                    <details>
                        <summary>Berapa lama bukti pembayaran disimpan?</summary>
                        <p>Bukti pembayaran disimpan secara privat dengan akses terbatas. Kebijakan retensi, arsip, atau penghapusan masih menunggu keputusan Owner.</p>
                    </details>
                    <details>
                        <summary>Di mana saya dapat melihat perkembangan pesanan?</summary>
                        <p>Masuk ke akun pelanggan, lalu buka menu pesanan untuk melihat status dan rincian transaksi.</p>
                    </details>
                </div>
            </section>
        </div>

        <aside class="po-information-aside" aria-label="Jam layanan dan bantuan">
            <section class="po-aside-panel">
                <p class="home-eyebrow">LAYANAN ADMIN</p>
                <h2>Jam verifikasi</h2>
                <dl class="po-hours-list">
                    <div><dt>Layanan aktif</dt><dd>{{ $adminContact['operational_hours'] }}</dd></div>
                    @if($adminContact['recap_day_note'])
                        <div><dt>Rekapitulasi</dt><dd>{{ $adminContact['recap_day_note'] }}</dd></div>
                    @endif
                </dl>
                <p class="po-aside-note">{{ $adminContact['response_note'] }}</p>
            </section>

            <section class="po-aside-panel" aria-labelledby="poAdminContactTitle">
                <p class="home-eyebrow">PERLU BANTUAN?</p>
                <h2 id="poAdminContactTitle">Tanyakan kepada Admin</h2>
                <p>Hubungi kanal resmi Uyuy Jastip untuk pertanyaan produk, jadwal PO, atau bantuan pesanan.</p>

                @if($adminContact['whatsapp_url'])
                    <a href="{{ $adminContact['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark w-100 po-contact-primary-btn">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp Admin
                    </a>
                    @if($adminContact['whatsapp_display'])
                        <div class="po-contact-phone-row">
                            <span>{{ $adminContact['whatsapp_display'] }}</span>
                            <button type="button" class="editorial-copy-btn" data-copy-text="{{ $adminContact['whatsapp_number'] }}" aria-label="Salin nomor WhatsApp Admin">Salin nomor</button>
                        </div>
                    @endif
                @endif

                <div class="po-contact-links">
                    @foreach($adminContact['channels'] as $channelKey => $channel)
                        @continue($channelKey === 'whatsapp')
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

                    @if($adminContact['support_email'])
                        <a href="mailto:{{ $adminContact['support_email'] }}">
                            <span class="po-contact-channel-label">
                                <i class="bi bi-envelope" aria-hidden="true"></i>
                                <span>Email Admin</span>
                                <small>{{ $adminContact['support_email'] }}</small>
                            </span>
                            <span aria-hidden="true">↗</span>
                        </a>
                    @endif
                </div>

                @if(!$adminContact['has_any_channel'])
                    <p class="po-aside-note mt-2 mb-0">
                        Kanal kontak Admin belum dikonfigurasi.
                        @if(auth()->check() && auth()->user()->role === 'owner')
                            <a href="{{ route('owner.contact-settings.edit') }}" class="d-inline-block mt-1 fw-semibold text-decoration-underline">Atur Kontak Admin sekarang →</a>
                        @endif
                    </p>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
