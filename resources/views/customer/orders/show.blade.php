@extends('layouts.app')

@section('title', 'Detail Pesanan #' . $order->order_number)

@section('content')
<div class="container py-5 customer-order-detail-page">
    <x-breadcrumb variant="customer" :items="[
        ['label' => 'Beranda', 'url' => route('home')],
        ['label' => 'Dashboard', 'url' => route('customer.dashboard')],
        ['label' => 'Pesanan Saya', 'url' => route('customer.orders.index')],
        ['label' => $order->order_number],
    ]" />

    <x-customer-portal-nav />

    <header class="customer-order-detail-header">
        <div>
            <p class="home-eyebrow">Detail transaksi</p>
            <h1>{{ $order->order_number }}</h1>
            <p>Dibuat {{ $order->created_at->copy()->timezone('Asia/Jakarta')->format('d F Y, H:i') }} WIB · Periode {{ $order->poPeriod?->name ?? 'PO Umum' }}</p>
        </div>
        <div class="customer-order-header-actions">
            <x-status-badge :status="$order->status" />
            @if(!empty($canReorder))
                <form action="{{ route('customer.orders.reorder', $order->id) }}" method="POST" class="d-inline no-print">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-dark">
                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Pesan lagi
                    </button>
                </form>
            @endif
            <button type="button" class="btn btn-sm btn-outline-secondary no-print" data-print-trigger>
                <i class="bi bi-printer me-1" aria-hidden="true"></i> Cetak faktur
            </button>
        </div>
    </header>

    <section class="customer-order-progress" aria-labelledby="customer-order-progress-heading">
        <header><p class="home-eyebrow">Pembaruan</p><h2 id="customer-order-progress-heading">Perjalanan pesanan</h2></header>
        <x-order-timeline :status="$order->status" :histories="$order->statusHistories" />
    </section>

    <div class="customer-order-detail-layout">
        <div class="customer-order-detail-main">
            <section class="customer-order-panel" aria-labelledby="customer-order-items-heading">
                <header class="customer-order-panel-header">
                    <div><p class="home-eyebrow">Ringkasan</p><h2 id="customer-order-items-heading">Item yang dipesan</h2></div>
                    <span>{{ $order->orderDetails->sum('quantity') }} botol</span>
                </header>
                <div class="table-responsive">
                    <table class="table customer-orders-table customer-order-items-table align-middle mb-0">
                        <thead><tr><th scope="col">Produk</th><th scope="col">Ukuran</th><th scope="col">Harga satuan</th><th scope="col">Jumlah</th><th scope="col">Subtotal</th></tr></thead>
                        <tbody>
                            @forelse($order->orderDetails as $detail)
                                <tr>
                                    <td><span class="customer-order-product-name">{{ $detail->product_name }}</span><small>{{ $detail->product?->brand ?? 'Uyuy Jastip' }}</small></td>
                                    <td>{{ $detail->size_ml }} ml</td>
                                    <td>Rp {{ number_format($detail->unit_price, 0, ',', '.') }}</td>
                                    <td>{{ $detail->quantity }}</td>
                                    <td class="customer-order-amount">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="customer-order-no-items">Tidak ada rincian item pada pesanan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <footer class="customer-order-items-total"><span>Subtotal parfum</span><strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong></footer>
            </section>

            <section class="customer-order-panel" aria-labelledby="customer-shipping-heading">
                <header class="customer-order-panel-header"><div><p class="home-eyebrow">Tujuan</p><h2 id="customer-shipping-heading">Informasi pengiriman</h2></div></header>
                <dl class="customer-order-shipping-details">
                    <div><dt>Nama penerima</dt><dd>{{ $order->recipient_name }}</dd></div>
                    <div><dt>Nomor WhatsApp</dt><dd>{{ $order->recipient_phone }}</dd></div>
                    <div class="customer-order-address"><dt>Alamat lengkap</dt><dd>{{ $order->shipping_address }}</dd></div>
                    @if($order->shipping_postal_code)<div><dt>Kode pos</dt><dd>{{ $order->shipping_postal_code }}</dd></div>@endif
                    @if($order->courier || $order->tracking_number || (float) $order->shipping_cost > 0)
                        <div><dt>Kurir</dt><dd>{{ $order->courier ?: 'Belum ditentukan' }}</dd></div>
                        <div>
                            <dt>Nomor resi</dt>
                            <dd>
                                <span>{{ $order->tracking_number ?: 'Belum tersedia' }}</span>
                                @if($order->tracking_number)
                                    <button type="button" class="editorial-copy-btn no-print" data-copy-text="{{ $order->tracking_number }}" aria-label="Salin nomor resi">
                                        Salin resi
                                    </button>
                                @endif
                            </dd>
                        </div>
                        <div><dt>Ongkos kirim</dt><dd>Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</dd></div>
                    @endif
                    @if($order->customer_notes)<div class="customer-order-address"><dt>Catatan</dt><dd>{{ $order->customer_notes }}</dd></div>@endif
                </dl>
            </section>

            @if($order->statusHistories->isNotEmpty())
                <section class="customer-order-panel" aria-labelledby="customer-order-history-heading">
                    <header class="customer-order-panel-header"><div><p class="home-eyebrow">Catatan sistem</p><h2 id="customer-order-history-heading">Riwayat status</h2></div></header>
                    <ol class="customer-order-history">
                        @foreach($order->statusHistories as $history)
                            <li>
                                <time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</time>
                                <strong>{{ $history->new_status }}</strong>
                                @if($history->remarks)<p>{{ $history->remarks }}</p>@endif
                                <small>Oleh {{ $history->changer?->name ?? 'Sistem' }}</small>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <aside class="customer-order-detail-aside" aria-label="Pembayaran dan pembatalan">
            <section class="customer-order-panel customer-order-payment-panel" aria-labelledby="customer-order-payment-heading">
                <header class="customer-order-panel-header"><div><p class="home-eyebrow">Pembayaran</p><h2 id="customer-order-payment-heading">Status pembayaran</h2></div></header>
                <dl class="customer-order-payment-details">
                    <div><dt>Metode</dt><dd>{{ $order->payment?->payment_method ?? 'Belum ditentukan' }}</dd></div>
                    <div><dt>Subtotal parfum</dt><dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd></div>
                    <div><dt>Status bukti</dt><dd><x-proof-status-badge :payment="$order->payment" /></dd></div>
                </dl>
                @if($order->payment?->admin_notes)
                    <div class="customer-order-admin-note">
                        <strong class="customer-note-label">Catatan Admin</strong>
                        <p class="customer-note-body">{{ $order->payment->admin_notes }}</p>
                    </div>
                @endif

                @if($order->payment?->proof_file_path && !preg_match('/^https?:\/\//i', $order->payment->proof_file_path))
                    <a href="{{ route('payments.proof', $order->payment) }}" target="_blank" rel="noopener noreferrer" class="customer-order-panel-link">Buka bukti pembayaran <span aria-hidden="true">↗</span></a>
                @elseif($order->payment?->proof_file_path)
                    <p class="customer-order-note">Bukti historis berasal dari sumber eksternal dan tidak tersedia melalui sistem. Hubungi Admin jika berkas diperlukan.</p>
                @endif

                @if($order->payment?->attempts->isNotEmpty())
                    <details class="customer-order-attempts">
                        <summary>Riwayat unggahan ({{ $order->payment->attempts->count() }})</summary>
                        @foreach($order->payment->attempts->sortByDesc('attempt_number') as $attempt)
                            <div class="customer-order-attempt">
                                <span>Unggahan #{{ $attempt->attempt_number }} · {{ $attempt->uploaded_at?->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }} WIB</span>
                                <strong>{{ $attempt->verification_status }}</strong>
                                @if($attempt->admin_notes)<p>{{ $attempt->admin_notes }}</p>@endif
                            </div>
                        @endforeach
                    </details>
                @endif

                @if($order->status === \App\Models\Order::STATUS_WAITING_PAYMENT)
                    <a href="{{ route('customer.orders.payment', $order->id) }}" class="customer-order-primary-action">{{ $order->payment?->proof_file_path ? 'Unggah ulang bukti' : 'Unggah bukti pembayaran' }} <span aria-hidden="true">→</span></a>
                @endif
                <p class="customer-order-note">Bukti pembayaran diverifikasi secara manual oleh Admin.</p>
            </section>

            <section class="customer-order-panel customer-order-cancellation-panel" aria-labelledby="customer-order-cancellation-heading">
                <header class="customer-order-panel-header"><div><p class="home-eyebrow">Bantuan pesanan</p><h2 id="customer-order-cancellation-heading">Pembatalan</h2></div></header>
                @if($order->cancellationRequest && !$order->cancellationRequest->isRejected())
                    <div class="customer-cancellation-status">
                        <strong class="customer-cancellation-status-title">Status: {{ $order->cancellationRequest->status }}</strong>
                        <dl class="customer-cancellation-meta">
                            <div>
                                <dt>Alasan</dt>
                                <dd>{{ $order->cancellationRequest->reason }}</dd>
                            </div>
                            @if($order->cancellationRequest->admin_notes)
                                <div>
                                    <dt>Catatan Admin</dt>
                                    <dd>{{ $order->cancellationRequest->admin_notes }}</dd>
                                </div>
                            @endif
                            @if($order->cancellationRequest->refunded_at)
                                <div>
                                    <dt>Refund tercatat</dt>
                                    <dd>Rp {{ number_format((float) $order->cancellationRequest->refund_amount, 0, ',', '.') }} · Referensi {{ $order->cancellationRequest->refund_reference }} · {{ $order->cancellationRequest->refunded_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</dd>
                                </div>
                            @endif
                        </dl>
                        @if($order->cancellationRequest->refunded_at && $order->cancellationRequest->refund_proof_path)
                            <a href="{{ route('cancellations.refund-proof', $order->cancellationRequest->id) }}" target="_blank" rel="noopener noreferrer" class="customer-cancellation-proof-link">Lihat bukti refund <span aria-hidden="true">↗</span></a>
                        @endif
                    </div>
                @elseif($order->canBeCancelled())
                    <p class="customer-order-note">Pengajuan akan ditinjau Admin dan tidak langsung mengubah status pesanan. Jika pesanan sudah dibayar, Admin wajib mencatat refund manual sebelum menyetujui pembatalan.</p>
                    <a href="{{ route('customer.orders.cancellation', $order->id) }}" class="customer-order-panel-link">{{ $order->cancellationRequest?->isRejected() ? 'Ajukan ulang pembatalan' : 'Ajukan pembatalan' }} <span aria-hidden="true">→</span></a>
                @else
                    <p class="customer-order-note">Pengajuan pembatalan tidak tersedia pada status pesanan {{ $order->status }}.</p>
                @endif

                @php($orderWhatsappUrl = \App\Support\AdminContact::orderInquiryUrl($order->order_number))
                @if($orderWhatsappUrl)
                    <div class="customer-order-contact-box no-print">
                        <p class="customer-order-note mb-2">Ada pertanyaan terkait status, pembayaran, atau pengiriman pesanan ini?</p>
                        <a href="{{ $orderWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark w-100">
                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Hubungi Admin via WhatsApp
                        </a>
                    </div>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
