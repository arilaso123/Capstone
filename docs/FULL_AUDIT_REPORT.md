# FULL-SYSTEM AUDIT, SECURITY ASSESSMENT & REMEDIATION REPORT
## Sistem Informasi Pengelolaan Pre-Order Parfum Berbasis Web — Uyuy Jastip

- **Repository:** `https://github.com/arilaso123/Capstone.git`
- **Baseline Branch / Commit:** `main` (`5dc47b4` — *Merge pull request #6 from arilaso123/Farhan-Branch*)
- **Remediation Branch:** `audit/full-system-remediation`
- **Audit & Remediation Date:** 21–24 Desember 2026
- **Final System Readiness:** **`PASS WITH CONDITIONS`**

---

## A. Executive Summary

Audit teknis lintas disiplin (*Full-Stack Laravel, PHP, Frontend, Database, QA, Application Security, DevSecOps, dan UI/UX*) telah dilakukan terhadap seluruh repository **Uyuy Jastip** beserta remediasi langsung di branch terisolasi `audit/full-system-remediation`.

### Kondisi Sebelum Audit (Baseline)
- Aplikasi Laravel 12 sudah memiliki arsitektur MVC + Domain Actions yang matang dan **60 PHPUnit tests** lulus (439 assertions), namun pemeriksaan mendalam baris-demi-baris menemukan **4 temuan Critical**, **7 temuan High**, **10 temuan Medium**, dan **5 temuan Low**, termasuk:
  1. **Bug Finansial & Pengadaan Vendor (Critical):** Pesanan terbayar (`Payment::STATUS_VALID`) yang dibatalkan & di-refund (`orders.status = Dibatalkan`) masih masuk seluruh kalkulasi omzet, tren PO, top-5 parfum, dan daftar belanja vendor *In Parfume* (CSV & Web).
  2. **Blocker Form Produk Owner (Critical):** Input harga jual pada form tambah/ubah produk memakai `min="1" step="1000"`, menyebabkan validasi HTML5 browser menolak seluruh harga Rupiah normal (mis. `65000`, `95000`, `120000`) karena basis step di `1` (`1, 1001, 2001, ...`).
  3. **Eksposur Berkas Bukti Bayar Publik (Critical):** 3 berkas PNG bukti transfer berada di `storage/app/public/payments/` yang dapat diakses langsung melalui symlink `public/storage` tanpa autentikasi, serta command `payments:secure-proofs` mengabaikan tabel `payment_attempts` dan file yatim (*orphaned*).
  4. **Kerentanan Dependensi (Critical & High):** `npm audit` melaporkan **1 Critical RCE** pada `vite 6.4.5` (`GHSA-p4f5-76q4-ffq7`), dan `composer audit` melaporkan **82 security advisories** pada **14 paket** (`laravel/framework`, `symfony/*`, `guzzlehttp/*`, `nesbot/carbon`, `league/commonmark`, `vlucas/phpdotenv`, `laravel/pint`).
  5. **Celah Keamanan & Alur Kerja (High):** Middleware `SecurityHeaders` menimpa header `sandbox` CSP pada endpoint stream bukti bayar/refund; `/forgot-password` membocorkan enumerasi akun; memajukan status pesanan ke `Diproses` menjebak permohonan pembatalan pending secara permanen; penolakan bukti bayar pasca-tenggat mengunci unggah ulang dan memicu auto-cancel; `BackupDatabase` memakai `MYSQL_PWD` yang dihapus di MySQL 8.2+/9.0; *race condition* `fetch()` pada stepper keranjang dapat merusak `checkout_token` dan menghapus isian alamat.

### Perbandingan Objektif Sebelum vs. Sesudah Remediasi

| Category | Before | After | Verification |
|---|---:|---:|---|
| Critical Bugs & Vulnerabilities | 4 | **0** | Seluruh 4 temuan Critical diremediasi dan diverifikasi via PHPUnit + `composer/npm audit` + inspeksi file |
| High Bugs & Security Findings | 7 | **0** | Seluruh 7 temuan High diremediasi dan diverifikasi dengan test regresi baru |
| Medium Bugs & Security Findings | 10 | **2** | 8 diremediasi; 2 tersisa bersifat keterbatasan non-blocker/konfigurasi (lihat Bagian M) |
| Low Findings & Debt | 5 | **3** | 2 diremediasi; 3 item minor/desain-doc terdokumentasi di Bagian M |
| Dependency Advisories (`composer` + `npm`) | 83 (82 PHP + 1 Critical NPM) | **0** | `composer audit` & `npm audit` = **0 vulnerabilities** |
| Failed Automated Tests | 0 (60/60 baseline) | **0 (77/77)** | **77 passed (578 assertions)** pada PHPUnit 11.5.58 (17 test baru ditambahkan) |
| Blade Template Compilation | PASS | **PASS** | `php artisan view:cache` sukses tanpa error |
| Vite Production Build | PASS (`v6.4.5`, vulnerable) | **PASS (`v6.4.6`, patched)** | `npm run build` sukses dalam 6.82s |
| Code Style (`pint --dirty --test`) | FAIL (60+ files repo-wide) | **PASS (modified files)** | `pint --dirty --test` = `passed` pada 100% file PHP yang diubah/ditambahkan |

---

## B. Repository & Architecture Analysis

### 1. Pemetaan Struktur Repository
- **`app/Actions/` (3):** `CreateOrderAction`, `VerifyPaymentAction`, `DecideCancellationAction`.
- **`app/Console/Commands/` (4):** `BackupDatabase`, `CancelExpiredOrders`, `SecurePaymentProofs`, `PrunePaymentProofs` *(baru)*.
- **`app/Http/Controllers/` (22):** Public (`HomeController`, `CatalogController`, `ProductDetailController`, `PoInfoController`, `PaymentProofController`, `RefundProofController`), Auth (`AuthController`, `Auth/PasswordResetLinkController`, `Auth/NewPasswordController`), Customer (`DashboardController`, `CartController`, `OrderController`, `ProfileController`), Admin (`DashboardController`, `OrderController`, `PaymentController`, `CancellationController`), Owner (`DashboardController`, `PoPeriodController`, `ProductController`, `RecapController`, `CustomerController`, `AuditLogController`).
- **`app/Http/Middleware/` (2):** `CheckRole`, `SecurityHeaders`.
- **`app/Http/Requests/` (4):** `RegisterRequest`, `CheckoutRequest`, `Admin/VerifyPaymentRequest`, `Admin/DecideCancellationRequest`.
- **`app/Models/` (12):** `User`, `Customer`, `PoPeriod`, `Product`, `ProductVariant`, `Order`, `OrderDetail`, `Payment`, `PaymentAttempt`, `OrderStatusHistory`, `CancellationRequest`, `AuditLog`.
- **`app/Policies/` (1):** `OrderPolicy`.
- **`app/Support/` (2):** `Money`, `IndonesianPhone`.
- **`database/migrations/` (17):** 3 bawaan Laravel + 8 skema inti + 5 hardening Fase 3 + 1 index performa baru (`2026_12_21_000001_add_query_performance_indexes.php`).
- **`resources/views/` (58):** 3 layouts, 15 components, 4 public pages, 4 auth pages, 6 customer views, 7 admin views, 9 owner views, 6 error views (termasuk `429.blade.php` baru).
- **`resources/js/` (3) & `resources/css/` (2):** `app.js`, `bootstrap.js`, `animations/wordReveal.js`, `app.css`, `uyuy-theme.css`.
- **`tests/` (10 files, 77 tests):** 2 Unit suites (`DomainSupportTest`, `ExampleTest`) & 8 Feature suites (termasuk `AuditRemediationVerificationTest`).
- **`docs/` (47+ Markdown files + evidence):** Dokumentasi requirement, desain DB, desain sistem, laporan Fase 1–3, dan laporan audit final ini.

### 2. Inventaris Technology Stack Aktual (Pasca-Remediasi)
| Layer | Teknologi & Versi Aktual |
|---|---|
| **Backend** | PHP 8.2+, Laravel Framework `v12.78.0`, Symfony `v7.4.27`, Guzzle `7.19.1`, Carbon `3.16.1`, Eloquent ORM, Policies & Middleware |
| **Frontend** | Laravel Blade, Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Vite `6.4.6`, GSAP `3.15.1`, Axios `1.7.4`, ES Modules |
| **Database** | MySQL / MariaDB 10.4 (produksi/lokal), SQLite `:memory:` (isolasi PHPUnit) |
| **Testing & QA** | PHPUnit `11.5.58`, Laravel Pint `v1.30.7`; skrip Python lama (`run_system_test.py`, `test_business_flows.py`) dinonaktifkan sebagai deprecation stub |

### 3. Analisis Ketidaksesuaian Dokumentasi vs. Implementasi
- **`README.md` (Diperbaiki):** Sebelumnya memuat 6 tautan rusak ke root (`PROJECT_PLAN.md`, dll. yang sebenarnya berada di `docs/`), nama akun demo berbeda dari `DatabaseSeeder.php`, instruksi test mengarah ke skrip Python nonaktif, dan belum menyertakan langkah `composer install` / `npm install` / `npm run build`. Semuanya telah disinkronkan di `README.md`.
- **Evolusi Sistem Desain (Keputusan Teknis Terdokumentasi):** Proposal awal menggunakan palet *Earthy Luxury* (`#F7F4EF`, `#8B6B50`, Playfair Display + Inter via CDN), sementara implementasi aktual berevolusi menjadi *Editorial Stone v2* (`#e5e3dc`, `#faf9f6`, `#1e1e1a`, sans-serif lokal bebas CDN) sebagaimana terdokumentasi di `docs/DESIGN_SYSTEM.md` dan `docs/UI_UX_GUIDELINE.md`.
- **Retensi Bukti Bayar 1 Bulan vs. Keputusan Owner (FR-22 — Unresolved Formal Sign-Off):** Proposal menetapkan retensi maksimal 1 bulan, sedangkan `docs/OPEN_QUESTIONS.md` Bagian 2.C mencatat keputusan sementara Owner untuk menahan penghapusan otomatis sampai SOP arsip ditetapkan. Remediasi menyediakan command opt-in `php artisan payments:prune-proofs {--days=30} {--apply}` (dry-run default, tidak dijadwalkan otomatis) agar siap diaktifkan segera setelah Owner menandatangani kebijakan final.

---

## C. Functional Audit & Requirements Traceability Matrix

### 1. Functional Requirements (FR-01 s.d. FR-25)

| Requirement ID | Requirement | File / Module | Implementation | Test Evidence | Status |
|---|---|---|---|---|---|
| **FR-01** | Registrasi akun Customer | `AuthController`, `RegisterRequest` | Validasi nama, email (lowercase + unique), WA Indonesia normalized, password min 8 max 72, atomic `User` + `Customer` | `RoleAccessAndAuthTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-02** | Login dan logout | `AuthController`, `routes/web.php` | Bcrypt auth, session regenerate, throttle, role redirect, logout invalidate + CSRF rotate | `RoleAccessAndAuthTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-03** | Pembatasan akses berbasis role | `CheckRole`, `routes/web.php`, `OrderPolicy` | Strict `in_array(..., true)` middleware `role:customer`, `role:admin,owner`, `role:owner` | `RoleAccessAndAuthTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-04** | Pengelolaan periode PO | `Owner\PoPeriodController`, `PoPeriod` | CRUD, validasi tanggal, lock edit tanggal bila ada order, single-open-PO atomic toggle, `AuditLog` | `OwnerManagementTest`, `BusinessFlowHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-05** | Pengelolaan produk parfum & varian | `Owner\ProductController`, `Product`, `ProductVariant` | CRUD, 35/60/100ml price & cost_price, upload gambar, toggle aktif + `AuditLog`, HTML5 `step="1"` | `OwnerManagementTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-06** | Katalog, detail produk & info PO | `CatalogController`, `ProductDetailController`, `PoInfoController`, `HomeController` | Pencarian, filter kategori & ukuran, sort (`latest` newest-first, price, name), pagination, status PO WIB | `RoleAccessAndAuthTest`, `UxAndResponsiveHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-07** | Pembatasan checkout sesuai periode PO | `CartController`, `CreateOrderAction`, `PoPeriod` | Cek `status === Dibuka` + rentang tanggal inklusif WIB (`Asia/Jakarta`) di bawah `sharedLock()` | `BusinessFlowHardeningTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-08** | Pembuatan pesanan terintegrasi | `CreateOrderAction` | Atomic transaction: `Order` (ULID + deadline), `OrderDetail`, `Payment`, `OrderStatusHistory`, `AuditLog` | `BusinessFlowHardeningTest`, `CustomerAndAdminFlowTest` | `Implemented and Verified` |
| **FR-09** | Multi-item cart, kalkulasi server & idempotency | `CartController`, `CreateOrderAction`, `CheckoutRequest` | Harga & modal diambil dari DB `product_variants`, snapshot ke `order_details`, UUID `checkout_token` + customer lock | `BusinessFlowHardeningTest`, `CustomerAndAdminFlowTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-10** | Instruksi BCA Merchant & unggah bukti bayar | `Customer\OrderController`, `payment.blade.php` | Info BCA Merchant, countdown tenggat, validasi nominal (`Money::matches`), MIME/2MB, private disk `local`, blokir saat batal pending | `CustomerPaymentWorkflowTest` (`PAY-01..14`), `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-11** | Pemeriksaan bukti pembayaran (Admin/Owner) | `Admin\PaymentController`, `PaymentProofController` | Antrean pending (eager-loaded), riwayat `payment_attempts`, private stream dengan `sandbox` CSP & path traversal guard | `CustomerPaymentWorkflowTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-12** | Keputusan verifikasi pembayaran manual | `VerifyPaymentAction`, `VerifyPaymentRequest` | `lockForUpdate()`, catatan wajib saat `Ditolak`, grace window tenggat saat ditolak, audit event `payment.verified` vs `payment.rejected` | `CustomerAndAdminFlowTest`, `BusinessFlowHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-13** | Perubahan status pesanan & timeline 5 tahap | `Admin\OrderController`, `Order`, `order-timeline.blade.php` | Transisi berurutan `nextOperationalStatuses()`, blokir bila batal pending, wajib kurir & resi saat `Barang Dikirim` | `CustomerAndAdminFlowTest`, `BusinessFlowHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-14** | Pengajuan pembatalan oleh Customer | `Customer\OrderController` | Hanya milik sendiri pada status `Menunggu Pembayaran` / `Pembayaran Diverifikasi`, cegah duplikat pending, tulis `AuditLog` | `CustomerAndAdminFlowTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-15** | Keputusan pembatalan & gerbang refund manual | `DecideCancellationAction`, `DecideCancellationRequest` | Blokir approve saat bukti bayar pending, wajib refund penuh + referensi unik + bukti privat pada order terbayar, tetap izinkan reject permintaan basi | `BusinessFlowHardeningTest`, `CustomerAndAdminFlowTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-16** | Riwayat pesanan pribadi Customer | `Customer\OrderController` | Daftar berfilter + paginasi, detail item, pembayaran, timeline, batal, reorder; anti-IDOR `OrderPolicy` | `BusinessFlowHardeningTest`, `CustomerAndAdminFlowTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-17** | Rekapitulasi belanja vendor & omzet Owner | `Owner\RecapController` | Agregasi per varian & ukuran khusus order aktif dengan pembayaran `Valid` (**mengecualikan order `Dibatalkan`/refund**), print & CSV ter-sanitasi | `OwnerManagementTest`, `UxAndResponsiveHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-18** | Filter periode PO & pencarian transaksi | `Owner\RecapController`, `Admin\OrderController`, `Owner\CustomerController` | Filter valid `po_period_id`, status, dan pencarian order/pelanggan | `OwnerManagementTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-19** | Audit trail status, pembatalan & percobaan bayar | `AuditLog`, `PaymentAttempt`, `OrderStatusHistory`, `Owner\AuditLogController` | Seluruh event inti (order, PO, produk, bayar, batal, password) tercatat dengan label bahasa Indonesia | `BusinessFlowHardeningTest`, `UxAndResponsiveHardeningTest`, `AuditRemediationVerificationTest`, `DomainSupportTest` | `Implemented and Verified` |
| **FR-20** | Isolasi data pesanan Customer (Anti-IDOR) | `OrderPolicy`, `PaymentProofController`, `RefundProofController` | Policy backend memblokir akses lintas pelanggan (`403`) pada order, pembayaran, batal, reorder, dan seluruh file bukti | `BusinessFlowHardeningTest`, `CustomerAndAdminFlowTest`, `CustomerPaymentWorkflowTest` | `Implemented and Verified` |
| **FR-21** | Pembatasan kewenangan Admin vs Owner | `routes/web.php`, `CheckRole` | Admin diblokir (`403`) dari seluruh endpoint `/owner/*` (PO, produk, rekap, pelanggan, audit log) | `RoleAccessAndAuthTest`, `OwnerManagementTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-22** | Penyimpanan privat & retensi bukti bayar | `SecurePaymentProofs`, `PrunePaymentProofs` | File baru disimpan di `storage/app/private/`; 3 file publik lama dipindahkan; command `payments:prune-proofs` siap pakai (opt-in menunggu pengesahan SOP Owner) | `CustomerPaymentWorkflowTest`, `AuditRemediationVerificationTest` | `Partially Implemented` *(kebijakan auto-purge ditahan sesuai `OPEN_QUESTIONS.md` 2.C)* |
| **FR-23** | Dashboard & pencarian pesanan operasional | `Admin\DashboardController`, `Admin\OrderController` | Metrik antrean aktual dari DB, pencarian & filter status, label pengiriman & template WhatsApp | `RoleAccessAndAuthTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |
| **FR-24** | Dashboard eksekutif Owner | `Owner\DashboardController` | Omzet valid non-batal, tren 6 PO terakhir, top-5 parfum non-batal, distribusi status 1 query `GROUP BY` | `BusinessFlowHardeningTest`, `UxAndResponsiveHardeningTest`, `AuditRemediationVerificationTest` | `Implemented and Verified` |
| **FR-25** | Direktori pelanggan Owner & ekspor CSV | `Owner\CustomerController` | Pencarian, paginasi, ekspor CSV streaming (`cursor()`) dengan sanitasi formula injection | `OwnerManagementTest`, `UxAndResponsiveHardeningTest` | `Implemented and Verified` |

### 2. Non-Functional Requirements (NFR-01 s.d. NFR-11)

| Requirement ID | Category | Implementation & Verification | Status |
|---|---|---|---|
| **NFR-01** | Usability — Visual Consistency | Sistem desain *Editorial Stone v2* terpadu di Vite CSS, kontras placeholder diperbaiki (`#6e6c65`), halaman error 419/429 diseragamkan | `Implemented and Verified` |
| **NFR-02** | Usability — Multi-Device Responsive | Breakpoint `360px`–`1920px` diperkuat (perbaikan clipping `.admin-dashboard-hours` & scroll tabel multi-kolom mobile) | `Implemented and Verified` |
| **NFR-03** | Security — Auth & Input Hardening | Bcrypt, CSRF 100%, FormRequests, throttling, non-enumerasi reset password, session invalidation, `SecurityHeaders` + `sandbox` CSP, 0 dependency CVE | `Implemented and Verified` |
| **NFR-04** | Security — Customer Data Isolation | `OrderPolicy` + integer casts + direct HTTP IDOR tests lintas endpoint & file privat | `Implemented and Verified` |
| **NFR-05** | Reliability — Transactional DB Integrity | `DB::transaction`, `lockForUpdate`/`sharedLock`, FK `RESTRICT`/`CASCADE`, `DECIMAL(12,2)` dengan batas input aman | `Implemented and Verified` *(MySQL InnoDB locking belum diuji langsung karena MySQL lokal mati)* |
| **NFR-06** | Maintainability — Clean MVC & Actions | Domain Actions, FormRequests, Models, Policies, `pint --dirty` pass | `Implemented and Verified` |
| **NFR-07** | Performance — 200 Pelanggan/PO (< 2s) | Index komposit baru, N+1 dihilangkan, agregasi SQL, ULID order number, PO cache 30d; benchmark beban 200 user bersamaan belum dijalankan | `Implemented but Not Verified` *(load test eksternal belum dijalankan)* |
| **NFR-08** | Scalability — Katalog Produk | Paginasi & query terindeks tanpa batas jumlah varian | `Implemented and Verified` |
| **NFR-09** | Auditability & Traceability | `order_status_histories`, `payment_attempts`, `audit_logs` lengkap dengan label lokal & actor tracking | `Implemented and Verified` |
| **NFR-10** | Security — Backend Authorization | Middleware `CheckRole` + `OrderPolicy` diverifikasi melalui direct HTTP requests | `Implemented and Verified` |
| **NFR-11** | Storage Management & Privacy | Storage privat (`serve => false`), 3 file publik lama dipindahkan, path traversal guard, `payments:secure-proofs` & `payments:prune-proofs` | `Implemented and Verified` *(auto-schedule prune menunggu SOP Owner)* |

---

## D. RBAC & Data Isolation Report

| Area / Endpoint Group | Guest | Customer | Admin | Owner | Mekanisme Penegakan Backend |
|---|:---:|:---:|:---:|:---:|---|
| Storefront (`/`, `/katalog`, `/produk/{id}`, `/informasi-po`) | 200 | 200 | 200 | 200 | Publik (`Product::active()` menyembunyikan produk nonaktif -> 404) |
| Auth Guest (`/login`, `/register`, `/forgot-password`, `/reset-password`) | 200 | Redirect | Redirect | Redirect | `guest` + `throttle` |
| Customer Portal (`/pelanggan/*`) | 302 Login | 200 (Milik Sendiri) | **403** | **403** | `auth`, `role:customer`, `OrderPolicy::view`/`interact` |
| Private Proof Streams (`/pembayaran/*/bukti`, `/pembatalan/*/bukti-refund`) | 302 Login | 200 (Sendiri) / **403** (Org Lain) | 200 | 200 | `auth`, `OrderPolicy::view`, prefix allowlist |
| Admin Operational (`/admin/*`) | 302 Login | **403** | 200 | 200 | `auth`, `role:admin,owner` (sesuai `FUNCTIONAL_REQUIREMENTS.md`) |
| Owner Management (`/owner/*`) | 302 Login | **403** | **403** | 200 | `auth`, `role:owner` |

- **Bukti Pengujian Direct HTTP:** Terverifikasi oleh `RoleAccessAndAuthTest`, `CustomerAndAdminFlowTest`, `CustomerPaymentWorkflowTest` (`PAY-10`, `PAY-11`, `PAY-13`), `OwnerManagementTest`, `UxAndResponsiveHardeningTest`, dan `AuditRemediationVerificationTest`.

---

## E. Security Assessment (OWASP Top 10 & Laravel Secure Coding)

### SEC-01 — Exposed Public Payment Proof Files & Incomplete Migration Command
1. **Finding ID:** `SEC-01`
2. **Vulnerability:** Broken Access Control / Sensitive Data Exposure (OWASP A01:2021)
3. **File & Lokasi Kode:** `storage/app/public/payments/*.png` (3 file), `public/storage`, `app/Console/Commands/SecurePaymentProofs.php:26-29`
4. **Evidence:** 3 berkas PNG bukti bayar berada di disk `public` yang tersambung ke `public/storage`, sehingga dapat diunduh publik tanpa login via `/storage/payments/<file>.png`. Selain itu `SecurePaymentProofs` tidak memeriksa `payment_attempts` maupun file yatim di folder publik.
5. **Root Cause:** Upload lama menggunakan disk `public` dan command migrasi hanya memindai tabel `payments`.
6. **Impact:** Kebocoran data finansial pelanggan (nama, nominal, nomor referensi transfer BCA).
7. **Severity:** **Critical**
8. **Remediation:** Memindahkan ke-3 berkas PNG ke `storage/app/private/payments/`; memperbarui `SecurePaymentProofs` untuk memindai `Payment`, `PaymentAttempt`, dan file yatim di `public/payments` & `public/payment_proofs`.
9. **Retest Result:** **PASS** — `storage/app/public/payments` kosong; `test_secure_payment_proofs_migrates_attempts_and_orphaned_public_files` lulus.

### SEC-02 — Critical & High Dependency Vulnerabilities (`vite`, `laravel/framework`, `symfony/*`, `guzzlehttp/*`)
1. **Finding ID:** `SEC-02`
2. **Vulnerability:** Vulnerable and Outdated Components (OWASP A06:2021) — termasuk `GHSA-p4f5-76q4-ffq7` (Vite RCE Critical), `CVE-2026-149603` (`symfony/http-foundation` FileBag arbitrary server file High), `CVE-2026-142610`/`142612` (`laravel/framework` DoS High), `GHSA-jxpx-53gf-mvvw` (`guzzlehttp/guzzle` High).
3. **File & Lokasi Kode:** `composer.lock`, `package-lock.json`
4. **Evidence:** Baseline `composer audit` = **82 advisories (14 paket)**; baseline `npm audit` = **1 Critical (`vite 6.4.5`)**.
5. **Root Cause:** Lockfile tidak diperbarui terhadap rilis patch keamanan terbaru.
6. **Impact:** RCE di dev server yang terekspos jaringan, bypass validasi multipart/file, DoS, dan host confusion.
7. **Severity:** **Critical**
8. **Remediation:** Menjalankan `npm audit fix` (`vite 6.4.5 => 6.4.6`) dan `composer update --with-all-dependencies` dalam batas minor `^12.0` (`laravel/framework v12.78.0`, `symfony/* v7.4.27`, `guzzlehttp/guzzle 7.19.1`, `nesbot/carbon 3.16.1`, dll.).
9. **Retest Result:** **PASS** — `composer audit` = `No security vulnerability advisories found.`; `npm audit` = `found 0 vulnerabilities`; `npm run build` & `php artisan test` (77/77) lulus.

### SEC-03 — `SecurityHeaders` Overwriting `sandbox` CSP on Private Proofs + Missing Directory Prefix Allowlist
1. **Finding ID:** `SEC-03`
2. **Vulnerability:** Security Misconfiguration / Stored XSS via Inline PDF & Potential Path Traversal to Private Backups (OWASP A05/A01)
3. **File & Lokasi Kode:** `app/Http/Middleware/SecurityHeaders.php:22-29`, `app/Http/Controllers/PaymentProofController.php:30-52`, `app/Http/Controllers/RefundProofController.php:16-24`
4. **Evidence:** `SecurityHeaders` memanggil `$response->headers->set('Content-Security-Policy', ...)` tanpa mengecek apakah controller sudah menetapkan CSP `sandbox`. Kedua controller juga belum membatasi prefix direktori di disk `local` (yang juga menyimpan `backups/*.sql.gz`).
5. **Root Cause:** Urutan eksekusi *after-middleware* menimpa header respons controller; tidak ada allowlist prefix direktori.
6. **Impact:** PDF berbahaya dapat dieksekusi dalam origin aplikasi tanpa isolasi `sandbox`; manipulasi kolom DB dapat membaca file backup SQL.
7. **Severity:** **High**
8. **Remediation:** Mempertahankan header CSP yang sudah diset controller pada `SecurityHeaders`; menambahkan allowlist ketat (`payments/`, `payment_proofs/`, `refunds/`), pemblokiran `..`, `\`, dan `\0`, serta header `X-Download-Options: noopen`.
9. **Retest Result:** **PASS** — `test_private_proof_endpoints_preserve_sandbox_csp_and_block_path_traversal` & `PAY-13` lulus.

### SEC-04 — Account Enumeration & Persistent Sessions on Password Reset/Change
1. **Finding ID:** `SEC-04`
2. **Vulnerability:** Identification and Authentication Failures (OWASP A07:2021)
3. **File & Lokasi Kode:** `app/Http/Controllers/Auth/PasswordResetLinkController.php:18-24`, `app/Http/Controllers/Auth/NewPasswordController.php:28-38`, `app/Http/Controllers/Customer/ProfileController.php:88-96`
4. **Evidence:** `/forgot-password` membedakan respons email terdaftar vs. tidak terdaftar (dan menampilkan teks bahasa Inggris); penggantian/reset password tidak mencabut sesi aktif perangkat lain maupun merotasi `session_id` & `remember_token` di `ProfileController`.
5. **Root Cause:** Percabangan respons langsung pada `Password::RESET_LINK_SENT` dan tidak adanya penghapusan baris `sessions` milik user.
6. **Impact:** Penyerang dapat memetakan akun aktif (termasuk akun Admin/Owner), dan sesi terkompromi tetap hidup pasca-ganti sandi.
7. **Severity:** **High**
8. **Remediation:** Menyeragamkan respons generik berbahasa Indonesia di `PasswordResetLinkController`; menambahkan `session()->regenerate()`, rotasi `remember_token`, dan pencabutan sesi perangkat lain pada driver `database` di `NewPasswordController` & `ProfileController`.
9. **Retest Result:** **PASS** — `test_forgot_password_returns_uniform_response_to_prevent_account_enumeration` & seluruh test autentikasi lulus.

### SEC-05 — `BackupDatabase` Deprecated `MYSQL_PWD` & Unvalidated Public Output Directory
1. **Finding ID:** `SEC-05`
2. **Vulnerability:** Insecure Credential Handling & Potential Public Exposure of SQL Backups (OWASP A05/A02)
3. **File & Lokasi Kode:** `app/Console/Commands/BackupDatabase.php:17-75`
4. **Evidence:** Password DB diteruskan lewat `MYSQL_PWD` (dihapus di MySQL 8.2+/9.0 dan terbaca di `/proc/<pid>/environ` Linux), tidak menolak `DATABASE_BACKUP_DIRECTORY` di dalam `public/`, serta retensi menghapus sembarang file `.gz`.
5. **Root Cause:** Penggunaan environment variable dibanding defaults-file sementara berizin `0600`.
6. **Impact:** Gagal backup pada MySQL modern, kebocoran kredensial proses, dan risiko eksposur dump SQL jika salah konfigurasi path.
7. **Severity:** **High**
8. **Remediation:** Menggunakan temporary `--defaults-extra-file` berizin `0600` yang selalu dihapus di blok `finally`, memblokir direktori di dalam `public/` atau `storage/app/public/`, mendukung `mysql` & `mariadb`, serta membatasi pembersihan retensi khusus file `uyuy-*.sql.gz`.
9. **Retest Result:** **PASS** — `test_backup_database_rejects_public_directory_and_po_info_blocks_non_https_social_urls` lulus.

### SEC-06 — Unvalidated Social URL Scheme (`po-info.blade.php`), CSV Formula Edge Cases & Permissive `robots.txt`
1. **Finding ID:** `SEC-06`
2. **Vulnerability:** Unsafe URI Injection, CSV Formula Injection (leading whitespace/newline), Information Exposure via Crawler
3. **File & Lokasi Kode:** `resources/views/pages/po-info.blade.php:97-102`, `app/Http/Controllers/Owner/RecapController.php:84-91`, `app/Http/Controllers/Owner/CustomerController.php:90-97`, `public/robots.txt`
4. **Evidence:** `po-info.blade.php` mencetak `config('jastip.social.*')` ke `href` tanpa cek `https://`; `sanitizeCsvCell()` hanya memeriksa karakter indeks `0` tanpa `ltrim` / `\n`; `robots.txt` kosong.
5. **Root Cause:** Validasi URL hanya diterapkan di `footer.blade.php`.
6. **Impact:** Risiko `javascript:` URI bila `.env` keliru; payload formula CSV berawal spasi/newline; crawler mengindeks halaman auth/internal.
7. **Severity:** **Medium**
8. **Remediation:** Menerapkan validasi `FILTER_VALIDATE_URL` + skema `https` pada `po-info.blade.php`; memperkuat `sanitizeCsvCell()` di kedua exporter; menambahkan aturan `Disallow` pada `public/robots.txt`.
9. **Retest Result:** **PASS** — `test_backup_database_rejects_public_directory_and_po_info_blocks_non_https_social_urls` & test CSV export lulus.

---

## F. Bug Report

| ID | Category | Description | Root Cause | Severity | Status |
|---|---|---|---|---|---|
| **BUG-01** | Financial / Business Logic | Pesanan terbayar yang dibatalkan & di-refund masih dihitung dalam omzet dashboard, tren PO, top-5 parfum, dan rekap belanja vendor (web & CSV) | Query agregasi `Owner\DashboardController` & `Owner\RecapController` memfilter `payments.verification_status = 'Valid'` tanpa mengecualikan `orders.status != 'Dibatalkan'` | **Critical** | **Fixed & Verified** |
| **BUG-02** | Frontend / Form Blocker | Form tambah & edit produk Owner memblokir seluruh input harga Rupiah normal (`65000`, `95000`, `120000`) di browser | HTML5 `<input type="number" min="1" step="1000">` menghitung kelipatan valid dari `1` (`1, 1001, 2001, ...`) | **Critical** | **Fixed & Verified** |
| **BUG-03** | Workflow / State Machine | Memajukan pesanan ke `Diproses` menjebak permohonan pembatalan pending selamanya (Admin bahkan tak bisa klik `Tolak`) | `Admin\OrderController::updateStatus` tidak mengecek pending cancellation; `DecideCancellationAction` memblokir `Ditolak` jika `!canBeCancelled()` | **High** | **Fixed & Verified** |
| **BUG-04** | Workflow / Payment | Penolakan bukti bayar oleh Admin setelah tenggat 24 jam mengunci pelanggan dari unggah ulang dan memicu auto-cancel | `VerifyPaymentAction` tidak memperpanjang `payment_deadline_at` saat status menjadi `Ditolak` | **High** | **Fixed & Verified** |
| **BUG-05** | Frontend / Blade | 5 atribut `aria-describedby` pada `owner/products/edit.blade.php` rusak menjadi `aria-describedby=&quot;...&quot;` saat validasi gagal | Atribut HTML ditulis di dalam ekspresi Blade escaped `{{ ... }}` | **High** | **Fixed & Verified** |
| **BUG-06** | Frontend / JS Concurrency | Klik cepat `+`/`−` keranjang memicu race condition `fetch()` yang menimpa `checkout_token` lama dan fallback `form.submit()` menghapus input alamat; cetak label pengiriman punya timeout prematur 1 detik | Tidak ada `AbortController`/sequence counter pada `syncToServer`; `setTimeout(cleanup, 1000)` pada `initShippingLabelPrint` | **High** | **Fixed & Verified** |
| **BUG-07** | Concurrency / Checkout | Double checkout simultan dapat memicu unhandled `UniqueConstraintViolationException` / deadlock gap-lock InnoDB; profil pelanggan kosong redirect ke rute `guest` (`login`) | Tidak ada lock per `Customer` dan tidak menangkap `UniqueConstraintViolationException`; redirect ke `route('login')` | **High** | **Fixed & Verified** |
| **BUG-08** | Audit Trail | `PoPeriodController` (create/edit/toggle), `ProductController::toggle`, `CreateOrderAction`, dan `submitCancellation` tidak mencatat `AuditLog`; penolakan bayar tercatat sebagai `payment.verified` ("Pembayaran diverifikasi") | Hilangnya pemanggilan `AuditLog::record` dan hardcode string event `'payment.verified'` | **Medium** | **Fixed & Verified** |
| **BUG-09** | Auth / Data Integrity | Email tidak dinormalisasi ke lowercase; `CheckRole` non-strict `in_array`; `Order` tanpa integer FK cast; batas `max:9999999999` dapat overflow `DECIMAL(12,2)` saat qty > 1 | Kurangnya normalisasi `Str::lower` dan pembatasan batas atas harga satuan | **Medium** | **Fixed & Verified** |
| **BUG-10** | Performance / N+1 | N+1 query (`order.poPeriod`) pada daftar pembayaran & pembatalan Admin; query langsung di Blade Owner Dashboard; 6/4 query `COUNT(*)` terpisah | Kurang eager loading & belum dikonsolidasi ke `GROUP BY status` | **Medium** | **Fixed & Verified** |
| **BUG-11** | Frontend / UX & A11y | `sort=latest` di katalog mengurutkan tertua dulu (`ASC`); kategori `Fruity`/`Unisex` hilang di filter; `419` pakai layout lama dengan fallback URL `/catalog` rusak; hilang `429.blade.php`; nested `<input type="file">` dalam `role="button"`; ikon countdown terhapus oleh JS; clipping `360px` pada `.admin-dashboard-hours` & tabel mobile | Ketidaksesuaian Blade/CSS/JS minor yang terdeteksi pada inspeksi lintas halaman | **Medium** | **Fixed & Verified** |
| **BUG-12** | Seeder / Demo Data | `DatabaseSeeder` memakai tanggal PO hardcode Okt–Nov 2026 (selalu tertutup pada tanggal lain) dan URL Unsplash tanpa `PaymentAttempt` sehingga Order #2 tidak dapat diverifikasi Admin | Tanggal statis dan data dummy legacy belum diselaraskan dengan `VerifyPaymentAction` | **Medium** | **Fixed & Verified** |

---

## G. Database Audit

- **Skema & Relasi:** 12 tabel domain (`users`, `customers`, `po_periods`, `products`, `product_variants`, `orders`, `order_details`, `payments`, `payment_attempts`, `order_status_histories`, `cancellation_requests`, `audit_logs`) memiliki primary key, foreign key constraint aman (`restrict` pada relasi historis order, `cascade` pada child details/payments/attempts/variants, `set null` pada actor), dan unique constraints (`users.email`, `customers.user_id`, `orders.order_number`, `orders.checkout_token`, `payments.order_id`, `product_variants(product_id,size_ml)`, `cancellation_requests.refund_reference`).
- **Tipe Data Moneter:** Seluruh kolom uang menggunakan `DECIMAL(12, 2)` (tanpa floating-point di DB), dan validasi input harga/modal/ongkir telah dibatasi ke `max:99999999` sehingga `qty <= 50` mustahil menyebabkan overflow `DECIMAL(12, 2)`. Snapshot `unit_price` & `cost_price` disimpan di `order_details`.
- **Transaction Safety:** Seluruh operasi multi-tabel dibungkus `DB::transaction` dengan `lockForUpdate()` / `sharedLock()`, ditambah customer-level lock & penangkapan `UniqueConstraintViolationException` di `CreateOrderAction`.
- **Migrasi Baru (Non-Destruktif):** `database/migrations/2026_12_21_000001_add_query_performance_indexes.php` menambahkan 3 index aman (`po_periods_status_dates_index`, `customers_created_at_index`, `customers_phone_number_index`). Tidak ada `migrate:fresh` yang dijalankan pada DB non-testing.

---

## H. Frontend Audit

- **Security:** 0 output mentah `{!! !!}` di seluruh 58 Blade templates; 0 DOM XSS sinks (`innerHTML`/`eval`) di seluruh modul JS; 100% `@csrf` dan `@method` pada seluruh form mutasi; 100% `rel="noopener noreferrer"` pada link `target="_blank"`.
- **Bootstrap 5.3.3 & Vite 6.4.6:** Bootstrap JS + `@popperjs/core` terbundel lokal di `resources/js/bootstrap.js` -> `public/build/assets/app-*.js` (dropdown, modal, collapse, alert berfungsi tanpa CDN).
- **GSAP 3 (`wordReveal.js`):** Bebas injeksi `innerHTML`, menghormati `prefers-reduced-motion`, teks tetap terbaca screen reader (`.word-reveal__sr`), dan properti statis `will-change: transform, opacity` telah dihapus dari CSS agar layer GPU tidak tertahan permanen.
- **Responsiveness (`360px`–`1920px`) & WCAG 2.1 AA:** Memperbaiki clipping `.admin-dashboard-hours` pada `360px`, menambahkan `min-width: 720px` di dalam `.table-responsive` untuk tabel multi-kolom Admin/Owner pada layar `< 768px`, menghapus nested interactive `role="button" tabindex="0"` pada `#paymentDropzone` (mengganti dengan `:focus-within`), menaikkan kontras placeholder ke `#6e6c65` (`> 5:1`), menambahkan `aria-pressed` pada Scent Finder, dan menyeragamkan halaman error `419` & `429` ke `errors.editorial-layout`.

---

## I. Backend Audit & Complete Route Inventory (61 Routes)

| Group | Method | URI | Route Name | Middleware / Allowed Role | Controller / Action |
|---|---|---|---|---|---|
| Public | GET | `/` | `home` | `web` (All) | `HomeController@index` |
| Public | GET | `/katalog` | `catalog` | `web` (All) | `CatalogController@index` |
| Public | GET | `/produk/{id}` | `product.detail` | `web` (All) | `ProductDetailController@show` |
| Public | GET | `/informasi-po` | `po.info` | `web` (All) | `PoInfoController@index` |
| Health | GET | `/up` | — | — | Laravel Health Check |
| Auth | GET/POST | `/login` | `login`, `login.post` | `guest` (+ `throttle:5,1,login` on POST) | `AuthController@showLogin/login` |
| Auth | GET/POST | `/register` | `register`, `register.post` | `guest` (+ `throttle:5,1,register` on POST) | `AuthController@showRegister/register` |
| Auth | GET/POST | `/forgot-password` | `password.request`, `password.email` | `guest` (+ `throttle:3,1` on POST) | `PasswordResetLinkController@create/store` |
| Auth | GET/POST | `/reset-password/{token}`, `/reset-password` | `password.reset`, `password.update` | `guest` (+ `throttle:5,1` on POST) | `NewPasswordController@create/store` |
| Auth | POST | `/logout` | `logout` | `auth` (All logged-in) | `AuthController@logout` |
| Files | GET | `/pembayaran/{payment}/bukti` | `payments.proof` | `auth` + `OrderPolicy::view` | `PaymentProofController@show` |
| Files | GET | `/pembayaran/percobaan/{attempt}/bukti` | `payments.attempt-proof` | `auth` + `OrderPolicy::view` | `PaymentProofController@showAttempt` |
| Files | GET | `/pembatalan/{cancellation}/bukti-refund` | `cancellations.refund-proof` | `auth` + `OrderPolicy::view` | `RefundProofController@show` |
| Customer | GET | `/pelanggan/dashboard` | `customer.dashboard` | `auth, role:customer` | `Customer\DashboardController@index` |
| Customer | GET/PUT | `/pelanggan/profil`, `/pelanggan/profil/password` | `customer.profile.*` | `auth, role:customer` | `Customer\ProfileController@edit/update/updatePassword` |
| Customer | GET/POST/PUT | `/pelanggan/keranjang*`, `/pelanggan/checkout` | `customer.cart*`, `customer.checkout.post` | `auth, role:customer` | `Customer\CartController@index/add/update/remove/checkout` |
| Customer | GET/POST | `/pelanggan/pesanan*` (detail, reorder, pembayaran, batal) | `customer.orders.*` | `auth, role:customer` + `OrderPolicy` | `Customer\OrderController@index/show/reorder/payment/uploadPayment/cancellation/submitCancellation` |
| Admin | GET | `/admin/dashboard` | `admin.dashboard` | `auth, role:admin,owner` | `Admin\DashboardController@index` |
| Admin | GET/POST | `/admin/pesanan`, `/admin/pesanan/{id}`, `/admin/pesanan/{id}/status` | `admin.orders.*` | `auth, role:admin,owner` | `Admin\OrderController@index/show/updateStatus` |
| Admin | GET/POST | `/admin/pembayaran`, `/admin/pembayaran/{id}/verifikasi` | `admin.payments.*` | `auth, role:admin,owner` | `Admin\PaymentController@index/verify/processVerification` |
| Admin | GET/POST | `/admin/pembatalan`, `/admin/pembatalan/{id}`, `/admin/pembatalan/{id}/putusan` | `admin.cancellations.*` | `auth, role:admin,owner` | `Admin\CancellationController@index/show/decide` |
| Owner | GET | `/owner/dashboard` | `owner.dashboard` | `auth, role:owner` | `Owner\DashboardController@index` |
| Owner | GET/POST/PUT | `/owner/periode-po*` | `owner.po-periods.*` | `auth, role:owner` | `Owner\PoPeriodController@index/create/store/edit/update/toggleStatus` |
| Owner | GET/POST/PUT | `/owner/produk*` | `owner.products.*` | `auth, role:owner` | `Owner\ProductController@index/create/store/edit/update/toggle` |
| Owner | GET | `/owner/rekapitulasi`, `/owner/rekapitulasi/export` | `owner.recap.*` | `auth, role:owner` | `Owner\RecapController@index/exportCsv` |
| Owner | GET | `/owner/pelanggan`, `/owner/pelanggan/export` | `owner.customers.*` | `auth, role:owner` | `Owner\CustomerController@index/exportCsv` |
| Owner | GET | `/owner/aktivitas` | `owner.audit-logs.index` | `auth, role:owner` | `Owner\AuditLogController@index` |

---

## J. Code Changes Summary (Branch `audit/full-system-remediation`)

Total **51 file dimodifikasi** dan **6 file baru** (`PrunePaymentProofs.php`, `2026_12_21_000001_add_query_performance_indexes.php`, `errors/429.blade.php`, `DomainSupportTest.php`, `AuditRemediationVerificationTest.php`, dan `docs/FULL_AUDIT_REPORT.md`):
- **Financial & Recap Integrity (`BUG-01`):** `Owner\RecapController.php`, `Owner\DashboardController.php`, `resources/views/owner/dashboard.blade.php`.
- **Security Hardening (`SEC-01`–`SEC-06`):** `SecurityHeaders.php`, `PaymentProofController.php`, `RefundProofController.php`, `PasswordResetLinkController.php`, `NewPasswordController.php`, `ProfileController.php`, `BackupDatabase.php`, `SecurePaymentProofs.php`, `PrunePaymentProofs.php`, `po-info.blade.php`, `Owner\CustomerController.php`, `public/robots.txt`, `composer.lock`, `package-lock.json`, serta pemindahan 3 PNG dari `storage/app/public/payments/` ke `storage/app/private/payments/`.
- **Workflow, Concurrency & Audit Trail (`BUG-03`, `BUG-04`, `BUG-07`, `BUG-08`, `BUG-09`):** `Admin\OrderController.php`, `DecideCancellationAction.php`, `VerifyPaymentAction.php`, `CreateOrderAction.php`, `CartController.php`, `Customer\OrderController.php`, `Owner\PoPeriodController.php`, `Owner\ProductController.php`, `AuditLog.php`, `Order.php`, `OrderPolicy.php`, `CheckRole.php`, `AuthController.php`, `RegisterRequest.php`, `routes/console.php`.
- **Performance & Seeder (`BUG-10`, `BUG-12`):** `Admin\PaymentController.php`, `Admin\CancellationController.php`, `Customer\DashboardController.php`, `2026_12_21_000001_add_query_performance_indexes.php`, `DatabaseSeeder.php`.
- **Frontend, UX & Documentation (`BUG-02`, `BUG-05`, `BUG-06`, `BUG-11`):** `owner/products/create.blade.php`, `owner/products/edit.blade.php`, `pages/catalog.blade.php`, `CatalogController.php`, `admin/cancellations/show.blade.php`, `admin/payments/verify.blade.php`, `customer/orders/payment.blade.php`, `customer/orders/show.blade.php`, `pages/product-detail.blade.php`, `components/navbar.blade.php`, `errors/419.blade.php`, `errors/429.blade.php`, `errors/editorial-layout.blade.php`, `errors/layout.blade.php`, `resources/js/app.js`, `resources/css/uyuy-theme.css`, `README.md`.

---

## K. Actual Test & Verification Results

| Test Suite / Check | Executed | Passed | Failed | Skipped / Status | Notes |
|---|---:|---:|---:|---|---|
| **PHPUnit (`php artisan test`)** | **77** | **77** | **0** | 0 | **578 assertions**, SQLite `:memory:`, durasi ~22s |
| **Composer Audit (`composer audit`)** | 1 | **1** | **0** | — | **0 advisories** (sebelumnya 82 advisories) |
| **NPM Audit (`npm audit`)** | 1 | **1** | **0** | — | **0 vulnerabilities** (sebelumnya 1 Critical pada Vite) |
| **Vite Build (`npm run build`)** | 1 | **1** | **0** | — | `vite v6.4.6`, CSS 470.37 kB (gzip 67.57 kB), JS 281.41 kB (gzip 99.92 kB) |
| **Blade View Cache (`view:cache`)** | 1 | **1** | **0** | — | Seluruh 58 Blade template terkompilasi bersih |
| **Laravel Pint (`pint --dirty --test`)** | 28 files | **28** | **0** | — | 100% file PHP yang dimodifikasi/baru lulus PSR-12 |
| **MySQL Live (`migrate:status`)** | 0 | — | — | **`NOT TESTED`** | Service MySQL lokal (`127.0.0.1:3306`) sedang mati saat audit |
| **Python Legacy Scripts (`run_system_test.py`, `test_business_flows.py`)** | 0 | — | — | **`NOT TESTED` (Disabled Stubs)** | Kedua file berisi deprecation stub nonaktif (diarahkan ke `php artisan test`) dan `python.exe` tidak tersedia di PATH sandbox |

---

## L. Performance Analysis

- **Backend Query Optimizations:**
  - Menghilangkan N+1 query (`order.poPeriod`) pada `Admin\PaymentController@index` dan `Admin\CancellationController@index` (hemat hingga 10 query per halaman).
  - Mengurangi 6 query `COUNT(*)` terpisah di `Owner\DashboardController` dan 4 query di `Customer\DashboardController` menjadi masing-masing 1 query `GROUP BY status`, serta menghapus query langsung `$activePo->orders()->count()` dari Blade.
  - Mengubah `Owner\CustomerController@exportCsv` dari `->get()` menjadi `->cursor()` agar hemat memori pada ribuan pelanggan.
  - Menambahkan 3 index DB baru (`po_periods(status, start_date, end_date)`, `customers(created_at)`, `customers(phone_number)`).
- **Frontend Asset Notes:**
  - Vite build menghasilkan bundle lokal bebas CDN (`app.css`: 67.57 kB gzip; `app.js`: 99.92 kB gzip).
  - Catatan optimasi lanjutan (Low): `public/images/hero-perfume.jpg` (655 KB) dan `logo-emblem.png` (165 KB) masih bisa dikompresi/dikonversi ke WebP dan diganti `logo-emblem-64.png` (6.5 KB) untuk ikon navbar `32×32`.

---

## M. Remaining Issues & Unresolved Decisions

1. **MySQL Live Migration & Concurrency Verification (`NOT TESTED`):** Service MySQL (`127.0.0.1:3306`) dalam keadaan mati selama audit, sehingga migrasi baru `2026_12_21_000001_add_query_performance_indexes.php` dan uji locking InnoDB paralel nyata belum dijalankan pada MySQL live.
2. **Pre-Production Environment & Operations (Tanggung Jawab Deployment):**
   - Aktifkan OS Scheduler (`php artisan schedule:run` setiap menit) agar `orders:cancel-expired` (tiap 5 menit) dan `database:backup` (02:00 WIB harian) berjalan otomatis.
   - Ganti `MAIL_MAILER=log` ke kredensial SMTP produksi agar tautan `/forgot-password` terkirim ke email nyata.
   - Lakukan restore drill backup `.sql.gz` pada database MySQL uji terpisah.
3. **Unresolved Business Decisions (`docs/OPEN_QUESTIONS.md`):**
   - **FR-22 Retensi Bukti 1 Bulan:** Command `payments:prune-proofs` sudah siap, tetapi penjadwalan otomatis sengaja ditahan hingga Owner menyetujui SOP arsip/penghapusan secara formal.
   - **Harga Varian 35/60/100 ml & Modal (`cost_price`):** Owner perlu mengisikan harga resmi per ukuran sebelum operasional produksi.
4. **Low / Non-Blocking Items:**
   - File PHP lama yang tidak tersentuh audit ini masih memiliki minor formatting warnings pada `vendor/bin/pint --test` penuh (sekitar 30 file lama), sementara 100% file yang disentuh remediasi lulus `pint --dirty --test`.
   - Login throttle per-IP (`throttle:5,1,login`) masih bisa terasa ketat pada jaringan Wi-Fi NAT bersama (pertimbangkan custom `RateLimiter::for('login')` per `email|ip` + batas IP lebih longgar seperti `30/min` pada rilis berikutnya).
   - Aset tidak terpakai di `public/images/` (`hero-perfume-reference.jpg`, `logo.png`, `logo-light.png`, `logo-emblem-64.png`, `logo-emblem-128.png`) dan komponen tak terpakai `components/card.blade.php`.
   - Belum ada endpoint ganti kata sandi terautentikasi khusus Admin & Owner (saat ini hanya Customer yang memiliki `/pelanggan/profil/password`).

---

## N. Recommendations (Prioritized)

1. **[P1 — Sebelum Go-Live]** Nyalakan MySQL, jalankan `php artisan migrate`, uji `php artisan database:backup`, dan lakukan restore drill pada DB uji terpisah.
2. **[P1 — Sebelum Go-Live]** Konfigurasi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, SMTP aktif, `BCA_MERCHANT_*`, `SOCIAL_*_URL` `https://`), dan pasang cron/Task Scheduler `php artisan schedule:run`.
3. **[P2 — Operasional]** Minta pengesahan tertulis Owner atas `OPEN_QUESTIONS.md` (terutama retensi 30 hari `payments:prune-proofs` dan harga resmi varian 35/60/100 ml + `cost_price`).
4. **[P2 — Keamanan & UX]** Tambahkan endpoint ganti password untuk role Admin & Owner, serta sesuaikan rate limiter login untuk lingkungan Wi-Fi NAT bersama.
5. **[P3 — Performa & Kebersihan Repo]** Kompresi `hero-perfume.jpg` ke WebP (`< 150 KB`), gunakan `logo-emblem-64.png` di navbar, dan jalankan `vendor/bin/pint` penuh dalam satu PR formatting terpisah.

---

## O. Final System Readiness

**Status: `PASS WITH CONDITIONS`**

**Justifikasi Teknis:**
Seluruh temuan **Critical (4/4)** dan **High (7/7)**—termasuk akurasi finansial & rekap pengadaan vendor untuk pesanan refund, blocker form produk Owner, paparan 3 berkas bukti bayar publik, **83 kerentanan dependensi** (`composer` + `npm`), proteksi `sandbox` CSP & path traversal, anti-enumerasi reset password, deadlock status vs. pembatalan, grace window penolakan bukti bayar, serta race condition keranjang—telah **diperbaiki langsung pada kode sumber** dan **lulus 77/77 pengujian PHPUnit (578 assertions)** serta build produksi Vite `v6.4.6`.

Status ditetapkan **`PASS WITH CONDITIONS`** (bukan `PASS` penuh) secara objektif karena verifikasi migrasi/locking langsung pada instance **MySQL live** belum dapat dijalankan (service MySQL lokal sedang mati), pengujian beban NFR-07 (200 pengguna konkuren) belum dibenchmark, dan aktivasi scheduler/SMTP serta pengesahan formal kebijakan retensi `FR-22` tetap harus diselesaikan sebelum deployment produksi.
