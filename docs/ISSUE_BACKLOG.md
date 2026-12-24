# Initial Issue Backlog

## Uyuy Jastip Capstone

Backlog ini merupakan daftar awal tema pekerjaan yang disarankan berdasarkan struktur aplikasi dan dokumen kebutuhan di repository. Daftar ini **bukan pernyataan bahwa seluruh pekerjaan masih belum dikerjakan**. Sebelum membuat Issue, periksa kode, status implementasi, test, dan issue yang sudah ada agar tidak membuat duplikasi.

Gunakan [GitHub Project Management Guide](GITHUB_PROJECT_GUIDE.md) untuk alur kerja, field, dan Definition of Done.

## A. Analysis & Requirements

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| ANA-01 | Review konsistensi proses bisnis PO dengan implementasi | PROJECT_PLAN, OPEN_QUESTIONS | P1 |
| ANA-02 | Validasi keputusan bisnis yang masih menunggu Owner | OPEN_QUESTIONS | P1 |
| ANA-03 | Sinkronisasi SRS, functional requirements, dan traceability matrix | SYSTEM_REQUIREMENTS, FUNCTIONAL_REQUIREMENTS | P2 |

## B. UI/UX & Frontend

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| UI-01 | Regression check responsivitas storefront dan katalog | NFR-01, NFR-02, UI_UX_GUIDELINE | P1 |
| UI-02 | Regression check halaman Customer pada mobile dan desktop | NFR-01, NFR-02 | P1 |
| UI-03 | Regression check workspace Admin dan Owner | UI_UX_GUIDELINE, DESIGN_SYSTEM | P1 |
| UI-04 | Audit aksesibilitas form, navigasi keyboard, dan pesan validasi | NFR-01 | P2 |

## C. Backend & Business Logic

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| BE-01 | Verifikasi ulang aturan checkout dan periode PO | FR-07, CreateOrderAction | P1 |
| BE-02 | Verifikasi idempotensi checkout dan skenario request konkuren | FR-08, FR-09 | P1 |
| BE-03 | Regression test verifikasi pembayaran dan riwayat attempt | FR-10–FR-12 | P1 |
| BE-04 | Verifikasi transisi status pesanan dan pembatalan | FR-13–FR-16 | P1 |
| BE-05 | Review perhitungan harga dan varian parfum | FR-09, OPEN_QUESTIONS | P1 |
| BE-06 | Validasi alur refund manual dan bukti refund | OPEN_QUESTIONS | P1 |

## D. Database & Data Integrity

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| DB-01 | Cocokkan migration, model, dan ERD terkini | DATABASE_DESIGN | P1 |
| DB-02 | Review foreign key, unique constraint, dan indexing | NFR-05 | P1 |
| DB-03 | Uji konsistensi data transaksi checkout dan pembayaran | FR-08, NFR-05 | P1 |

## E. Security

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| SEC-01 | Uji pembatasan akses Customer terhadap pesanan pengguna lain | FR-20, NFR-04, NFR-10 | P0 |
| SEC-02 | Uji pembatasan hak Admin terhadap fitur Owner | FR-21, NFR-10 | P0 |
| SEC-03 | Audit akses file bukti pembayaran dan refund | FR-22, NFR-11 | P0 |
| SEC-04 | Review validasi input, CSRF, throttling, dan security headers | NFR-03 | P1 |
| SEC-05 | Review audit log dan potensi kebocoran informasi sensitif | FR-19, NFR-04 | P1 |

## F. QA, Testing & Operations

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| QA-01 | Jalankan dan catat hasil PHPUnit suite pada environment bersih | phpunit.xml, tests/ | P1 |
| QA-02 | Tambahkan regression coverage untuk critical business flows | FUNCTIONAL_REQUIREMENTS | P1 |
| QA-03 | Verifikasi backup dan restore drill | BACKUP_AND_RECOVERY | P1 |
| QA-04 | Susun UAT berdasarkan tiga aktor dan skenario bisnis | SYSTEM_REQUIREMENTS | P1 |
| QA-05 | Verifikasi scheduler dan command operasional pada host target | OPEN_QUESTIONS | P1 |

## G. Documentation & Delivery

| ID | Kandidat issue | Requirement / acuan | Prioritas awal |
|---|---|---|---|
| DOC-01 | Perbarui progress berdasarkan bukti implementasi terakhir | IMPLEMENTATION_PROGRESS | P1 |
| DOC-02 | Lengkapi diagram arsitektur dan alur bisnis | SYSTEM_REQUIREMENTS, DATABASE_DESIGN | P2 |
| DOC-03 | Susun panduan pengguna per role | README, FUNCTIONAL_REQUIREMENTS | P2 |
| DOC-04 | Siapkan release checklist dan catatan versi prototipe | README, FULL_AUDIT_REPORT | P2 |

## Cara Mengubah Kandidat Menjadi Issue

1. Periksa apakah pekerjaan sudah selesai atau telah memiliki issue aktif.
2. Buat issue menggunakan template yang sesuai.
3. Cantumkan Requirement ID, prioritas, workstream, kriteria penerimaan, dan bukti yang diharapkan.
4. Tambahkan issue ke GitHub Project dan tentukan assignee serta iteration.
5. Setelah diverifikasi, perbarui status backlog atau dokumentasi progres.

## Prioritas

- **P0 Critical**: risiko akses tidak sah, kebocoran data, integritas transaksi, atau hambatan kritis.
- **P1 High**: alur inti bisnis, validasi operasional, keamanan penting, dan pengujian utama.
- **P2 Medium**: peningkatan maintainability, UX, dokumentasi, serta perluasan test.
- **P3 Low**: penyempurnaan minor yang tidak menghambat alur utama.

Prioritas di atas merupakan prioritas awal untuk proses triase. Tim tetap harus menilai dampak dan urgensi aktual sebelum menetapkan issue.
