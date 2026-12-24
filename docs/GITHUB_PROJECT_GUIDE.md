# GitHub Project Management Guide

## Uyuy Jastip — Capstone Development

Dokumen ini menjadi panduan pengelolaan pekerjaan, pencatatan progres, dan dokumentasi kontribusi pengembangan melalui GitHub. Dokumen ini melengkapi dokumentasi teknis yang sudah tersedia di direktori `docs/`; bukan pengganti proposal, SRS, hasil pengujian, atau bukti implementasi.

## 1. Tujuan

GitHub digunakan sebagai pusat kendali pekerjaan pengembangan untuk:

- memecah ruang lingkup sistem menjadi pekerjaan yang dapat ditindaklanjuti;
- menetapkan penanggung jawab dan prioritas;
- mencatat status, hambatan, keputusan, dan hasil setiap pekerjaan;
- menghubungkan issue dengan branch, commit, dan pull request;
- menyediakan jejak perubahan yang dapat ditelusuri saat evaluasi Capstone.

## 2. Sumber Kebenaran Dokumentasi

Gunakan dokumen berikut sesuai kebutuhan. Hindari menyalin isi yang sama ke banyak tempat.

| Kebutuhan | Dokumen utama |
|---|---|
| Ruang lingkup dan rencana proyek | [PROJECT_PLAN.md](PROJECT_PLAN.md) |
| Kebutuhan fungsional | [FUNCTIONAL_REQUIREMENTS.md](FUNCTIONAL_REQUIREMENTS.md) |
| Kebutuhan nonfungsional | [SYSTEM_REQUIREMENTS.md](SYSTEM_REQUIREMENTS.md) |
| Progres implementasi | [IMPLEMENTATION_PROGRESS.md](IMPLEMENTATION_PROGRESS.md) |
| Keterlacakan kebutuhan ke implementasi | [requirements-traceability-matrix.md](requirements-traceability-matrix.md) |
| Desain basis data | [DATABASE_DESIGN.md](DATABASE_DESIGN.md) |
| Standar UI/UX | [UI_UX_GUIDELINE.md](UI_UX_GUIDELINE.md) dan [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) |
| Keputusan dan pertanyaan terbuka | [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md) |
| Backup dan pemulihan | [BACKUP_AND_RECOVERY.md](BACKUP_AND_RECOVERY.md) |
| Hasil audit teknis | [FULL_AUDIT_REPORT.md](FULL_AUDIT_REPORT.md) |

GitHub Issues dan Project Board mencatat status pekerjaan. Dokumen teknis tetap menjadi sumber informasi rinci. Jika terjadi perbedaan, catat keputusan koreksi dan perbarui dokumen sumbernya.

## 3. Pengaturan GitHub Projects

Buat satu GitHub Project bernama:

**Uyuy Jastip — Capstone Development**

Deskripsi:
> Board pengelolaan analisis, desain, implementasi, pengujian, dokumentasi, dan evaluasi Sistem Informasi Pengelolaan Pre-Order Parfum Berbasis Web pada Uyuy Jastip.

### 3.1 Field yang disarankan

| Field | Tipe | Nilai / aturan |
|---|---|---|
| Status | Single select | Backlog, Ready, In Progress, In Review, Testing, Done, Blocked |
| Priority | Single select | P0 Critical, P1 High, P2 Medium, P3 Low |
| Workstream | Single select | Analysis, UI/UX, Backend, Frontend, Database, Security, QA/Testing, Documentation |
| Requirement ID | Text | Contoh: FR-07, NFR-03; isi jika relevan |
| Iteration | Iteration | Sprint/iterasi sesuai kalender tim |
| Target Date | Date | Tenggat yang disepakati |

Jangan menggunakan status Done hanya karena kode sudah ditulis. Gunakan Done setelah kriteria penerimaan terpenuhi, perubahan direview, pengujian yang relevan dijalankan, dan dokumentasi terkait diperbarui.

### 3.2 Views

Buat view berikut agar board mudah digunakan:

1. **Board — Workflow**: Board berdasarkan Status, dikelompokkan per Status.
2. **Table — All Work**: Seluruh issue dengan kolom Status, Priority, Workstream, Assignee, Requirement ID, Iteration, dan Target Date.
3. **Roadmap — Timeline**: Timeline berdasarkan Iteration atau Target Date.
4. **QA & Bugs**: Filter label `type:bug` atau Workstream = QA/Testing.
5. **Documentation**: Filter Workstream = Documentation.

Nama dan konfigurasi view dapat disesuaikan dengan fitur GitHub Projects yang tersedia pada repository/organisasi.

## 4. Alur Kerja (Workflow)

1. **Backlog** — pekerjaan sudah teridentifikasi, tetapi belum siap dikerjakan.
2. **Ready** — ruang lingkup, penanggung jawab, dan kriteria penerimaan sudah jelas.
3. **In Progress** — pekerjaan sedang dikerjakan pada branch tersendiri.
4. **In Review** — perubahan diajukan melalui Pull Request dan menunggu pemeriksaan.
5. **Testing** — perubahan sedang diverifikasi terhadap kriteria penerimaan.
6. **Done** — seluruh kriteria terpenuhi, bukti dicatat, PR digabungkan, dan dokumentasi diperbarui.
7. **Blocked** — pekerjaan terhambat; alasan, dampak, dan pihak/keputusan yang dibutuhkan wajib dicatat.

Issue tidak boleh ditutup hanya karena PR dibuat. Tutup issue setelah perubahan selesai dan tervalidasi.

## 5. Workstream yang Direkomendasikan

| Workstream | Cakupan |
|---|---|
| Analysis | Validasi proses bisnis, kebutuhan, aturan PO, dan keputusan Owner |
| UI/UX | Desain antarmuka, responsivitas, aksesibilitas, design system |
| Backend | Controller, Action, Model, Policy, Middleware, validasi, business rules |
| Frontend | Blade, komponen, JavaScript, Vite, interaksi pengguna |
| Database | Migration, relasi, constraint, indexing, seeder |
| Security | Authentication, RBAC, authorization, file privacy, CSRF, rate limiting, audit trail |
| QA/Testing | Unit, feature, integration, regression, UAT, bug verification |
| Documentation | SRS, diagram, panduan pengguna, technical documentation, laporan Capstone |

## 6. Konvensi Branch dan Commit

### Branch

Gunakan pola:

`<type>/<issue-number>-<short-description>`

Contoh:

- `feature/123-payment-verification`
- `fix/124-customer-order-authorization`
- `docs/125-update-installation-guide`
- `test/126-order-checkout-regression`

### Commit

Gunakan pola Conventional Commits:

- `feat: add customer order tracking`
- `fix: prevent unauthorized order access`
- `docs: update database design notes`
- `test: cover payment verification flow`
- `refactor: extract checkout business action`
- `chore: update development dependencies`

Jika terkait issue, sertakan nomor issue pada deskripsi/commit atau PR agar perubahan dapat ditelusuri.

## 7. Aturan Pull Request

Setiap PR sebaiknya:

- merujuk issue yang dikerjakan;
- menjelaskan masalah dan solusi;
- menyebut area/fitur yang terdampak;
- mencantumkan pengujian yang benar-benar dijalankan;
- melampirkan screenshot/video untuk perubahan UI;
- menjelaskan perubahan database atau konfigurasi;
- menyebut risiko, batasan, dan tindak lanjut;
- memperbarui dokumentasi jika perilaku sistem atau keputusan berubah.

Gunakan `Closes #<issue-number>` hanya jika PR memang menyelesaikan issue tersebut. Jangan menyatakan test passed apabila test belum dijalankan.

## 8. Bukti Pengerjaan

Untuk setiap pekerjaan yang relevan, catat bukti dengan format:

| Jenis bukti | Contoh |
|---|---|
| Requirement | FR-07 / NFR-03 |
| Issue | Nomor dan URL issue |
| Implementasi | File/folder yang berubah |
| Commit | SHA atau URL commit |
| Review | URL Pull Request dan hasil review |
| Pengujian | Perintah, skenario, hasil aktual |
| Visual | Screenshot sebelum/sesudah atau hasil UI |
| Dokumentasi | File dokumentasi yang diperbarui |

Jangan memasukkan kredensial, token, data pribadi pelanggan, bukti transfer asli, atau data produksi ke issue, commit, screenshot, maupun repository publik. Gunakan data sintetis yang aman.

## 9. Definition of Ready (DoR)

Issue dapat dipindahkan ke Ready bila:

- masalah atau tujuan pekerjaan jelas;
- ruang lingkup dan batasan disebutkan;
- requirement terkait diidentifikasi bila tersedia;
- kriteria penerimaan dapat diuji;
- dependency dan risiko diketahui;
- penanggung jawab dan prioritas ditentukan.

## 10. Definition of Done (DoD)

Issue dapat dipindahkan ke Done bila:

- implementasi sesuai ruang lingkup dan kriteria penerimaan;
- otorisasi dan validasi sisi server diperiksa untuk fitur terkait;
- pengujian relevan dijalankan dan hasil aktual dicatat;
- tidak ada regresi yang diketahui pada alur terkait;
- perubahan direview dan PR digabungkan sesuai kebijakan tim;
- dokumentasi serta traceability matrix diperbarui jika relevan;
- bukti pengerjaan dapat ditelusuri.

## 11. Ritme Pembaruan

- Setiap anggota memperbarui issue saat mulai, saat terhambat, dan setelah pekerjaan selesai.
- Catat keputusan teknis atau keputusan Owner di [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md), lalu tautkan dari issue.
- Setelah satu iterasi, tinjau issue Done, Blocked, dan yang belum selesai.
- Perbarui [IMPLEMENTATION_PROGRESS.md](IMPLEMENTATION_PROGRESS.md) berdasarkan kondisi aktual, bukan perkiraan.
- Jangan mengubah tanggal historis atau status menjadi selesai tanpa bukti.

## 12. Catatan Status Proyek

Dokumen ini hanya menetapkan cara kerja GitHub. Dokumen ini tidak menyatakan bahwa seluruh modul aplikasi telah lulus UAT, siap produksi, atau sudah dideploy. Status implementasi dan hasil pengujian harus merujuk pada bukti terkini di repository.
