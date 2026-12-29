@extends('layouts.owner')

@section('title', 'Ringkasan Bisnis Owner')

@section('content')
<section class="owner-dashboard-page" aria-labelledby="ownerDashboardTitle">
    <x-breadcrumb variant="workspace" :items="[
        ['label' => 'Owner'],
        ['label' => 'Dashboard Eksekutif'],
    ]" />

    <header class="owner-dashboard-header">
        <div>
            <p class="owner-recap-eyebrow">OWNER / RINGKASAN BISNIS</p>
            <h1 id="ownerDashboardTitle">Gambaran usaha</h1>
            <p>Ringkasan pesanan, pembayaran valid, pelanggan, dan katalog produk.</p>
        </div>
        <div class="owner-dashboard-header-actions">
            <a href="{{ route('owner.po-periods.create') }}" class="btn btn-dark"><i class="bi bi-calendar-plus" aria-hidden="true"></i> Buat periode PO</a>
            <a href="{{ route('owner.products.create') }}" class="btn btn-outline-secondary"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah produk</a>
        </div>
    </header>

    @if($activePo)
        <section class="owner-dashboard-period" aria-labelledby="ownerActivePeriodTitle">
            <div class="owner-dashboard-period-main">
                <p class="owner-recap-eyebrow">PERIODE PRE-ORDER</p>
                <h2 id="ownerActivePeriodTitle">{{ $activePo->name }}</h2>
                <div class="owner-dashboard-period-meta">
                    <span>{{ $activePo->start_date->format('d M Y') }} – {{ $activePo->end_date->format('d M Y') }}</span>
                    <span>{{ number_format($activePoOrdersCount ?? 0, 0, ',', '.') }} pesanan tercatat</span>
                </div>
                <p class="owner-dashboard-period-note">
                    @if($activePo->isOrderableNow())
                        Checkout tersedia selama periode ini masih berada dalam rentang tanggal PO WIB.
                    @else
                        Status administrasi PO adalah {{ $activePo->status }}; checkout tidak tersedia di luar rentang tanggal PO WIB.
                    @endif
                </p>
            </div>
            <div class="owner-dashboard-period-actions">
                <x-status-badge :status="$activePo->status" />
                <form action="{{ route('owner.po-periods.status.toggle', $activePo->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" data-confirm="Tutup periode PO ini? Pelanggan tidak akan dapat membuat pesanan baru setelah periode ditutup." data-confirm-title="Tutup periode pre-order" data-confirm-label="Ya, tutup periode" data-confirm-variant="danger">
                        <i class="bi bi-lock" aria-hidden="true"></i> Tutup periode
                    </button>
                </form>
            </div>
        </section>
    @else
        <section class="owner-dashboard-period owner-dashboard-period-empty" aria-label="Periode pre-order">
            <div>
                <p class="owner-recap-eyebrow">PERIODE PRE-ORDER</p>
                <h2>Belum ada periode yang dibuka</h2>
                <p>Checkout tidak tersedia sampai periode PO dengan jadwal yang sesuai dibuka.</p>
            </div>
            <a href="{{ route('owner.po-periods.create') }}" class="btn btn-dark">Buat periode PO</a>
        </section>
    @endif

    <dl class="owner-dashboard-metrics" aria-label="Metrik bisnis">
        <div class="owner-dashboard-metric">
            <div class="owner-metric-head">
                <dt>Total pesanan</dt>
                <span class="owner-metric-icon" aria-hidden="true"><i class="bi bi-bag-check"></i></span>
            </div>
            <dd>{{ number_format($totalOrdersCount, 0, ',', '.') }}</dd>
            <p>Akumulasi seluruh periode.</p>
        </div>
        <div class="owner-dashboard-metric">
            <div class="owner-metric-head">
                <dt>Pembayaran valid</dt>
                <span class="owner-metric-icon" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
            </div>
            <dd>Rp {{ number_format($totalRevenue, 0, ',', '.') }}</dd>
            <p>Jumlah pembayaran berstatus valid, seluruh periode.</p>
        </div>
        <div class="owner-dashboard-metric">
            <div class="owner-metric-head">
                <dt>Pelanggan terdaftar</dt>
                <span class="owner-metric-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
            </div>
            <dd>{{ number_format($totalCustomersCount, 0, ',', '.') }}</dd>
            <p>Akun pelanggan yang tersimpan.</p>
            <a href="{{ route('owner.customers.index') }}" class="owner-dashboard-metric-link">Lihat pelanggan <span aria-hidden="true">→</span></a>
        </div>
        <div class="owner-dashboard-metric">
            <div class="owner-metric-head">
                <dt>Produk aktif</dt>
                <span class="owner-metric-icon" aria-hidden="true"><i class="bi bi-grid"></i></span>
            </div>
            <dd>{{ number_format($activeProductsCount, 0, ',', '.') }}</dd>
            <p>Produk yang tampil di katalog.</p>
            <a href="{{ route('owner.products.index') }}" class="owner-dashboard-metric-link">Kelola produk <span aria-hidden="true">→</span></a>
        </div>
    </dl>

    <div class="owner-analytics-grid" aria-label="Analitik performa bisnis">
        <section class="owner-dashboard-panel owner-analytics-card" aria-labelledby="ownerRevenueTrendTitle">
            <header class="owner-dashboard-panel-header">
                <div>
                    <p class="owner-recap-eyebrow">ANALITIK PERIODE PO</p>
                    <h2 id="ownerRevenueTrendTitle">Tren omzet terverifikasi</h2>
                </div>
                <span class="owner-analytics-caption">Hingga 6 periode terakhir</span>
            </header>

            @if($poTrends->isNotEmpty())
                <div class="owner-trend-chart" role="list" aria-label="Grafik batang omzet per periode PO">
                    @foreach($poTrends as $trend)
                        <div class="owner-trend-row" role="listitem">
                            <div class="owner-trend-meta">
                                <div>
                                    <strong>{{ $trend['name'] }}</strong>
                                    <small>{{ $trend['date_range'] }} · {{ number_format($trend['bottles'], 0, ',', '.') }} botol ({{ number_format($trend['orders'], 0, ',', '.') }} order)</small>
                                </div>
                                <span class="owner-trend-value">Rp {{ number_format($trend['revenue'], 0, ',', '.') }}</span>
                            </div>
                            <div class="owner-bar-track" aria-hidden="true">
                                <svg class="owner-bar-svg" viewBox="0 0 100 8" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="100" height="8" rx="2" class="owner-bar-bg" />
                                    <rect x="0" y="0" width="{{ $trend['bar_pct'] }}" height="8" rx="2" class="owner-bar-fill" />
                                </svg>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="owner-analytics-empty">Belum ada periode PO untuk dianalisis.</p>
            @endif
        </section>

        <section class="owner-dashboard-panel owner-analytics-card" aria-labelledby="ownerTopProductsTitle">
            <header class="owner-dashboard-panel-header">
                <div>
                    <p class="owner-recap-eyebrow">PERFORMA KATALOG</p>
                    <h2 id="ownerTopProductsTitle">Top 5 parfum terlaris</h2>
                </div>
                <span class="owner-analytics-caption">Berdasarkan pembayaran valid</span>
            </header>

            @if($topProducts->isNotEmpty())
                <ol class="owner-top-products-list">
                    @foreach($topProducts as $idx => $item)
                        <li class="owner-top-product-item">
                            <div class="owner-trend-meta">
                                <div class="owner-top-product-title">
                                    <span class="owner-top-rank">0{{ $idx + 1 }}</span>
                                    <div>
                                        <strong>{{ $item['product_name'] }}</strong>
                                        <small>{{ $item['category'] }} · Rp {{ number_format($item['total_sales'], 0, ',', '.') }}</small>
                                    </div>
                                </div>
                                <span class="owner-trend-value">{{ number_format($item['total_bottles'], 0, ',', '.') }} botol</span>
                            </div>
                            <div class="owner-bar-track" aria-hidden="true">
                                <svg class="owner-bar-svg" viewBox="0 0 100 6" preserveAspectRatio="none">
                                    <rect x="0" y="0" width="100" height="6" rx="2" class="owner-bar-bg" />
                                    <rect x="0" y="0" width="{{ $item['bar_pct'] }}" height="6" rx="2" class="owner-bar-fill is-secondary" />
                                </svg>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="owner-analytics-empty">Belum ada transaksi terverifikasi untuk menampilkan produk terlaris.</p>
            @endif
        </section>
    </div>

    <div class="owner-dashboard-sections">
        <section class="owner-dashboard-panel" aria-labelledby="ownerStatusTitle">
            <header class="owner-dashboard-panel-header">
                <div>
                    <p class="owner-recap-eyebrow">ALUR PESANAN</p>
                    <h2 id="ownerStatusTitle">Distribusi status</h2>
                </div>
                <span>{{ $activePo ? $activePo->name : 'Semua periode' }}</span>
            </header>

            @php
                $statusRows = [
                    ['key' => 'waiting', 'label' => 'Menunggu Pembayaran'],
                    ['key' => 'verified', 'label' => 'Pembayaran Diverifikasi'],
                    ['key' => 'processing', 'label' => 'Diproses'],
                    ['key' => 'shipped', 'label' => 'Barang Dikirim'],
                    ['key' => 'completed', 'label' => 'Selesai'],
                    ['key' => 'cancelled', 'label' => 'Dibatalkan'],
                ];
            @endphp
            <ul class="owner-dashboard-status-list">
                @foreach($statusRows as $row)
                    <li>
                        <x-status-badge :status="$row['label']" />
                        <span>{{ number_format($statusBreakdown[$row['key']], 0, ',', '.') }} pesanan</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <nav class="owner-dashboard-panel owner-dashboard-shortcuts" aria-label="Aksi cepat Owner">
            <header class="owner-dashboard-panel-header">
                <div>
                    <p class="owner-recap-eyebrow">NAVIGASI</p>
                    <h2>Akses pengelolaan</h2>
                </div>
            </header>
            <a href="{{ route('owner.po-periods.index') }}">
                <span><i class="bi bi-calendar2-week" aria-hidden="true"></i> Periode PO</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <a href="{{ route('owner.products.index') }}">
                <span><i class="bi bi-box-seam" aria-hidden="true"></i> Produk dan varian</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <a href="{{ route('owner.customers.index') }}">
                <span><i class="bi bi-people" aria-hidden="true"></i> Data pelanggan</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <a href="{{ route('owner.recap.index') }}">
                <span><i class="bi bi-table" aria-hidden="true"></i> Rekap belanja PO</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
            <a href="{{ route('owner.audit-logs.index') }}">
                <span><i class="bi bi-shield-check" aria-hidden="true"></i> Riwayat aktivitas ({{ number_format($recentAuditCount ?? 0, 0, ',', '.') }})</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </a>
        </nav>
    </div>
</section>
@endsection
