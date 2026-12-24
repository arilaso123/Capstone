# Sistem Informasi Pengelolaan Pre-Order Parfum Berbasis Web pada Uyuy Jastip

Proyek Capstone Design Program Studi S1 Sistem Informasi - Universitas Telkom Kampus Jakarta (2026).

**Judul Capstone**:
> **"Perancangan Sistem Informasi Pengelolaan Pre-Order Parfum Berbasis Web Menggunakan Metode Prototyping pada Uyuy Jastip."**

**Disusun Oleh**:
- Muhammad Anshari Hakam (102042300087)
- Raka Rahmatullah Firdaus (102042330146)
- Muhammad Fathir Arhaj (102042300162)
- Farhan (102042300164)

---

## 1. Gambaran Umum Sistem
Uyuy Jastip merupakan usaha yang bergerak dalam bidang jasa titip parfum (vendor resmi: *In Parfume*). Dalam konteks operasional bisnis:
- Satu periode Pre-Order (PO) berlangsung selama 1 minggu dan melayani sekitar 200 pelanggan.
- Jam operasional staf admin berlangsung pada Selasa s.d. Minggu pukul 09.00 – 19.00 WIB (Senin fokus rekapitulasi data).
- Pembayaran dilakukan melalui **BCA Merchant** (transfer non-tunai) dan diverifikasi manual oleh Admin.
- Sistem ini memusatkan data produk, pelanggan, pesanan, verifikasi pembayaran, pembatalan pesanan, dan pemantauan status pesanan dalam satu mekanisme web terintegrasi untuk mengatasi kendala pesanan terlewat dan catatan yang tersebar di WhatsApp, Instagram, TikTok, maupun Threads.

---

## 2. Tumpukan Teknologi (Technology Stack)
Sesuai implementasi aktual proyek:
- **Backend Framework**: Laravel 12 (PHP 8.2+, MVC, Domain Actions, Eloquent ORM, Form Requests, Middleware RBAC, Policies, Security Headers)
- **Frontend**: Laravel Blade, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Vite 6, GSAP 3, JavaScript ES Modules (bundling lokal via Vite)
- **Basis Data**: MySQL / MariaDB 10.4 (SQLite `:memory:` untuk isolasi pengujian PHPUnit)
- **Sistem Desain Aktif**: *Editorial Stone v2* (`resources/css/uyuy-theme.css`, dokumentasi lengkap di `docs/DESIGN_SYSTEM.md` & `docs/UI_UX_GUIDELINE.md`) — evolusi dari palet proposal awal *Earthy Luxury* (`#F7F4EF`, `#D8C5AE`, `#8B6B50`, `#302B27`, `#FFFFFF`, `#E8E2DA`).

---

## 3. Pembagian Peran Pengguna (Role-Based Access Control)

### A. Customer (Pelanggan)
- Registrasi akun baru dan login/logout.
- Menjelajahi katalog parfum dan melihat detail aroma (*top, middle, base notes*).
- Mengetahui status periode PO (*Dibuka* atau *Ditutup*).
- Memilih satu atau beberapa produk parfum dan melakukan checkout saat periode PO dibuka.
- Mengunggah berkas bukti transfer BCA Merchant pada penyimpanan privat (`storage/app/private/payments/`). Kebijakan retensi/arsip mengikuti keputusan Owner (`docs/OPEN_QUESTIONS.md`); tersedia command opt-in `php artisan payments:prune-proofs`.
- Memantau alur tahapan status pesanan miliknya sendiri (5 tahap baku: *Menunggu Pembayaran*, *Pembayaran Diverifikasi*, *Diproses*, *Barang Dikirim*, *Selesai*).
- Mengajukan permohonan pembatalan pesanan yang memerlukan pemeriksaan dan persetujuan Admin.
- **Isolasi Data**: Hanya dapat mengakses data pesanan miliknya sendiri (ditegakkan pada level backend oleh Policy dan Controller Guard).

### B. Admin (Staf Operasional)
- Mengakses dashboard operasional harian.
- Memeriksa rincian pesanan pelanggan dalam batas kewenangannya.
- Memeriksa fisik berkas bukti pembayaran BCA Merchant dan mencatat hasil verifikasi (*Valid* / *Ditolak*).
- Memperbarui status pemenuhan pesanan secara terstruktur (dengan pencatatan log audit otomatis di `order_status_histories`).
- Meninjau alasan dan memutuskan (*Disetujui* / *Ditolak*) permohonan pembatalan dari pelanggan.
- **Batasan Ketat Admin**: Tidak berwenang membuka/menutup periode PO, tidak berwenang mengubah master produk, dan tidak dapat mengakses rekapitulasi bisnis Owner.

### C. Owner (Pemilik Usaha)
- Memiliki kewenangan operasional Admin (`/admin/*`) serta akses eksklusif panel Owner (`/owner/*`).
- Mengakses dashboard eksekutif bisnis (omzet terverifikasi non-batal, tren per periode PO, top 5 parfum terlaris, total pelanggan, jumlah pesanan, dan distribusi status).
- Mengelola master produk & varian ukuran (`35`, `60`, `100` ml beserta harga jual dan harga modal) serta aktivasi/nonaktivasi produk.
- Membuat, mengubah, serta membuka dan menutup periode PO.
- Melihat, mencetak, dan mengekspor CSV rekapitulasi kebutuhan botol parfum per varian untuk pengadaan langsung ke vendor *In Parfume* (hanya pesanan aktif dengan pembayaran `Valid`).
- Mengakses direktori pelanggan (beserta ekspor CSV) dan log audit sistem (`/owner/aktivitas`).

---

## 4. Struktur Dokumentasi Lengkap Proyek
Dokumentasi proyek tersimpan di direktori `docs/`:

1. [**`docs/PROJECT_PLAN.md`**](docs/PROJECT_PLAN.md): Rencana kerja lengkap, pemetaan kebutuhan fungsional, nonfungsional, dan matriks hak akses peran.
2. [**`docs/FUNCTIONAL_REQUIREMENTS.md`**](docs/FUNCTIONAL_REQUIREMENTS.md) & [**`docs/SYSTEM_REQUIREMENTS.md`**](docs/SYSTEM_REQUIREMENTS.md): Spesifikasi kebutuhan fungsional (FR-01 s.d. FR-25) dan nonfungsional (NFR-01 s.d. NFR-11).
3. [**`docs/UI_UX_GUIDELINE.md`**](docs/UI_UX_GUIDELINE.md) & [**`docs/DESIGN_SYSTEM.md`**](docs/DESIGN_SYSTEM.md): Panduan sistem desain, tipografi, palet warna, komponen, dan responsivitas.
4. [**`docs/DATABASE_DESIGN.md`**](docs/DATABASE_DESIGN.md): Spesifikasi skema basis data (12 tabel domain & audit + tabel sistem Laravel), relasi ERD, dan aturan integritas data.
5. [**`docs/OPEN_QUESTIONS.md`**](docs/OPEN_QUESTIONS.md): Pemetaan pertanyaan terbuka, keputusan teknis implementasi, dan keputusan Owner yang direkonsiliasi.
6. [**`docs/IMPLEMENTATION_PROGRESS.md`**](docs/IMPLEMENTATION_PROGRESS.md) & [**`docs/requirements-traceability-matrix.md`**](docs/requirements-traceability-matrix.md): Log perkembangan proyek dan matriks keterlacakan.
7. [**`docs/BACKUP_AND_RECOVERY.md`**](docs/BACKUP_AND_RECOVERY.md): Prosedur backup MySQL/MariaDB terkompresi dan latihan pemulihan.
8. [**`docs/FULL_AUDIT_REPORT.md`**](docs/FULL_AUDIT_REPORT.md): Laporan audit menyeluruh sistem, keamanan, remediasi kode, dan hasil pengujian terkini.

---

## 5. Cara Menjalankan Aplikasi

### Prasyarat
- PHP >= 8.2 (ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`)
- Composer >= 2.x
- Node.js >= 18 & NPM (untuk build aset Vite)
- MySQL / MariaDB (XAMPP / Laragon)

### Langkah Menjalankan
1. **Pastikan Layanan MySQL Berjalan** via XAMPP/Laragon Control Panel.
2. **Instal Dependensi & Build Aset Frontend**:
   ```bash
   composer install
   npm install
   npm run build
   ```
3. **Konfigurasi `.env`** (salin dari `.env.example`, lalu jalankan `php artisan key:generate`):
   ```ini
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=uyuy_jastip
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   ```
4. **Jalankan Migrasi & Seeder (khusus lingkungan lokal/pengembangan)**:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
5. **Jalankan Server Lokal Laravel**:
   ```bash
   php artisan serve --port=8000
   ```
6. **Buka Aplikasi**: Akses [http://127.0.0.1:8000](http://127.0.0.1:8000).

---

## 6. Kredensial Akun Demonstrasi (Demo Accounts)

Semua akun pengujian dari `DatabaseSeeder` menggunakan kata sandi: `password` *(seeder otomatis diblokir di lingkungan `production`)*.

| Peran (Role) | Nama Pengguna (`DatabaseSeeder`) | Alamat Email | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Owner** | Muhammad Anshari Hakam (Owner) | `owner@uyuy.test` | Buka/Tutup PO, Master Produk, Rekap Vendor, Pelanggan, Audit Log, Operasional |
| **Admin 1** | Siti Nurhaliza (Admin 1) | `admin1@uyuy.test` | Verifikasi Pembayaran BCA, Alur Status Pesanan, Putusan Pembatalan |
| **Admin 2** | Firdaus (Admin 2) | `admin2@uyuy.test` | Verifikasi Pembayaran BCA, Alur Status Pesanan, Putusan Pembatalan |
| **Customer 1** | Raka Rahmatullah | `customer@uyuy.test` | Pesanan Batch 10 (Menunggu Bayar), Batch 9 (Dikirim), Batch 8 (Selesai) |
| **Customer 2** | Budi Santoso | `budi@uyuy.test` | Pesanan Batch 10 (Menunggu Verifikasi Admin) |
| **Customer 3** | Dewi Lestari | `dewi@uyuy.test` | Pesanan Batch 10 (Terverifikasi), Batch 9 (Dibatalkan) |
| **Customer 4** | Farhan Arhaj | `farhan@uyuy.test` | Pesanan Batch 10 (Diproses & Pengajuan Batal Pending) |

*Catatan: Pada halaman Login (`/login`) di lingkungan `local`/`testing`, tersedia tombol cepat (quick demo buttons) untuk mempermudah pengujian tiga peran.*

---

## 7. Menjalankan Pengujian Otomatis (Automated Test Suite)

Pengujian otomatis resmi menggunakan **PHPUnit 11** pada database terisolasi **SQLite `:memory:`** (dikonfigurasi di `phpunit.xml`, tidak menyentuh database MySQL lokal):

```bash
php artisan test
```

*(Skrip lama `run_system_test.py` dan `test_business_flows.py` telah dinonaktifkan karena seluruh cakupan RBAC, isolasi IDOR, checkout, pembayaran, pembatalan, refund, dan rekap telah dipindahkan ke PHPUnit.)*
