@props(['status'])

@php
    $normalized = is_string($status) ? trim($status) : '';

    $class = match($normalized) {
        'Dibuka', 'Aktif' => 'badge-po-open',
        'Selesai', 'Disetujui', 'Valid' => 'badge-status-completed',
        'Pembayaran Diverifikasi' => 'badge-status-verified',
        'Diproses' => 'badge-status-processing',
        'Barang Dikirim', 'Dikirim' => 'badge-status-shipped',
        'Terjadwal', 'Menunggu Pembayaran', 'Menunggu Persetujuan', 'Menunggu Verifikasi' => 'badge-status-waiting',
        'Dibatalkan', 'Ditolak' => 'badge-status-cancelled',
        'Ditutup', 'Nonaktif', 'Digantikan' => 'badge-po-closed',
        default => 'badge-po-closed',
    };

    $icon = match($normalized) {
        'Dibuka' => 'bi-unlock-fill',
        'Ditutup' => 'bi-lock-fill',
        'Aktif' => 'bi-check-lg',
        'Nonaktif' => 'bi-pause-circle',
        'Terjadwal' => 'bi-calendar-event',
        'Menunggu Pembayaran' => 'bi-clock-history',
        'Pembayaran Diverifikasi' => 'bi-check2-circle',
        'Diproses' => 'bi-box-seam',
        'Barang Dikirim', 'Dikirim' => 'bi-truck',
        'Selesai' => 'bi-patch-check-fill',
        'Dibatalkan' => 'bi-x-circle-fill',
        'Menunggu Persetujuan' => 'bi-hourglass-split',
        'Disetujui' => 'bi-check-lg',
        'Ditolak' => 'bi-slash-circle',
        'Menunggu Verifikasi' => 'bi-search',
        'Valid' => 'bi-check2-all',
        'Digantikan' => 'bi-arrow-repeat',
        default => 'bi-info-circle',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge-uyuy {$class}"]) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    {{ $normalized !== '' ? $normalized : 'Tidak diketahui' }}
</span>
