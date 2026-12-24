@php($adminContact = \App\Support\AdminContact::resolve())
<footer class="footer-uyuy">
    <div class="container footer-inner">
        <div class="footer-grid">
            <section class="footer-brand" aria-labelledby="footer-brand-heading">
                <a class="footer-brand-mark" href="{{ route('home') }}" aria-label="Uyuy Jastip, beranda">
                    <img src="{{ asset('images/logo-emblem-light.png') }}" alt="" width="38" height="38">
                    <span id="footer-brand-heading">Uyuy Jastip</span>
                </a>
                <p>Katalog parfum dan pengelolaan pesanan pre-order dalam satu layanan.</p>
                <span class="footer-hours"><i class="bi bi-clock" aria-hidden="true"></i> Jam verifikasi Admin: {{ $adminContact['operational_hours'] }}</span>
            </section>

            <nav class="footer-links" aria-label="Menu footer">
                <h2>Jelajahi</h2>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('catalog') }}">Katalog parfum</a>
                <a href="{{ route('po.info') }}">Informasi PO</a>
                @guest
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}">Daftar akun</a>
                @else
                    @if(auth()->user()->role === 'customer')
                        <a href="{{ route('customer.dashboard') }}">Dashboard pelanggan</a>
                    @elseif(auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    @elseif(auth()->user()->role === 'owner')
                        <a href="{{ route('owner.dashboard') }}">Dashboard Owner</a>
                    @endif
                @endguest
            </nav>

            <section class="footer-order-flow" aria-labelledby="footer-order-heading">
                <h2 id="footer-order-heading">Alur pemesanan</h2>
                <ol>
                    <li>Pilih produk dan ukuran dari katalog.</li>
                    <li>Checkout selama status dan tanggal PO mengizinkan.</li>
                    <li>Ikuti instruksi pembayaran pada detail pesanan.</li>
                    <li>Unggah bukti untuk diperiksa Admin.</li>
                </ol>
            </section>

            <section class="footer-social" aria-labelledby="footer-social-heading">
                <h2 id="footer-social-heading">Kontak &amp; kanal resmi</h2>
                @if($adminContact['has_any_channel'])
                    <p>Hubungi Admin melalui kanal resmi berikut:</p>
                    <div>
                        @foreach($adminContact['channels'] as $channel)
                            <a href="{{ $channel['url'] }}" target="_blank" rel="noopener noreferrer">
                                <i class="bi {{ $channel['icon'] }}" aria-hidden="true"></i> {{ $channel['label'] }}
                            </a>
                        @endforeach
                        @if($adminContact['support_email'])
                            <a href="mailto:{{ $adminContact['support_email'] }}">
                                <i class="bi bi-envelope" aria-hidden="true"></i> Email Admin
                            </a>
                        @endif
                    </div>
                @else
                    <p>Kanal komunikasi akan ditampilkan setelah Owner mengaturnya.</p>
                @endif
            </section>
        </div>

        <div class="footer-legal">
            <span>© {{ now()->year }} Uyuy Jastip</span>
            <span>Capstone Design Project · Universitas Telkom Kampus Jakarta</span>
        </div>
    </div>
</footer>
