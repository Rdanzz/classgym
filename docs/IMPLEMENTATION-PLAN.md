# Implementation Plan — Hihu Gym Class Management System

| Atribut | Nilai |
|---|---|
| Versi Dokumen | 1.0 (Draft untuk persetujuan) |
| Tanggal | 28 November 2026 |
| Status | Menunggu persetujuan |
| Fase | PHASE 5 — Implementation Planning |
| Referensi | `docs/PRD.md` 1.0, `docs/DATABASE.md` 1.0, `docs/TECHNICAL-DESIGN.md` 1.0 |

---

## Daftar Isi

1. [Prinsip Pelaksanaan](#1-prinsip-pelaksanaan)
2. [Peta Milestone](#2-peta-milestone)
3. [Definition of Done](#3-definition-of-done)
4. [Rincian Milestone](#4-rincian-milestone)
5. [Matriks Business Rule ke Milestone](#5-matriks-business-rule-ke-milestone)
6. [Risiko dan Mitigasi](#6-risiko-dan-mitigasi)
7. [Alur Kerja per Milestone](#7-alur-kerja-per-milestone)

---

## 1. Prinsip Pelaksanaan

| Prinsip | Penerapan |
|---|---|
| Satu milestone selesai sebelum berpindah | Milestone berikutnya dimulai setelah Definition of Done terpenuhi dan Anda menyetujui hasilnya |
| Fondasi lebih dulu | Core, keamanan dasar, dan database dibangun sebelum fitur bisnis |
| Vertical slice | Setiap milestone fitur mencakup migration yang dipakai (sudah ada), model, service, validator, controller, view, dan test |
| Test bersama kode | Test unit dan integration ditulis di milestone yang sama dengan fitur, bukan di akhir |
| Keamanan per fitur | Setiap milestone ditutup dengan checklist keamanan |
| Tanpa fitur di luar PRD | Kebutuhan baru yang muncul dicatat dan diajukan untuk persetujuan |

Ukuran relatif milestone: **S** (kecil), **M** (sedang), **L** (besar).

---

## 2. Peta Milestone

| Kode | Milestone | Fase | Ukuran | Bergantung pada |
|---|---|---|---|---|
| M0 | Project Configuration dan Core | PHASE 6 | L | — |
| M1 | UI Foundation dan Error Pages | PHASE 6 | M | M0 |
| M2 | Database Migration dan Seeder | PHASE 6 | M | M0 |
| M3 | Autentikasi | PHASE 7 | L | M1, M2 |
| M4 | Profil dan Akun Member | PHASE 7 | M | M3 |
| M5 | Admin Shell dan Master Data | PHASE 7 | L | M3 |
| M6 | Jadwal dan Sesi Kelas | PHASE 7 | M | M5 |
| M7 | Website Publik | PHASE 7 | M | M5, M6 |
| M8 | Checkout dan Unggah Bukti | PHASE 7 | M | M4, M5 |
| M9 | Verifikasi Pembayaran dan Membership | PHASE 7 | L | M8 |
| M10 | Pendaftaran Kelas | PHASE 7 | L | M6, M9 |
| M11 | Testimoni | PHASE 7 | S | M7, M9 |
| M12 | Notifikasi, Pengingat, dan Pemeliharaan | PHASE 7 | M | M9, M10 |
| M13 | Dashboard, Laporan, dan Activity Log | PHASE 7 | L | M9, M10 |
| M14 | Final Review dan Deployment | PHASE 8 | M | M0–M13 |

```mermaid
flowchart TD
    M0[M0 Core] --> M1[M1 UI Foundation]
    M0 --> M2[M2 Database]
    M1 --> M3[M3 Autentikasi]
    M2 --> M3
    M3 --> M4[M4 Profil Member]
    M3 --> M5[M5 Admin dan Master Data]
    M5 --> M6[M6 Jadwal dan Sesi]
    M5 --> M7[M7 Website Publik]
    M6 --> M7
    M4 --> M8[M8 Checkout]
    M5 --> M8
    M8 --> M9[M9 Verifikasi dan Membership]
    M6 --> M10[M10 Pendaftaran Kelas]
    M9 --> M10
    M7 --> M11[M11 Testimoni]
    M9 --> M11
    M9 --> M12[M12 Notifikasi dan Pemeliharaan]
    M10 --> M12
    M9 --> M13[M13 Dashboard dan Laporan]
    M10 --> M13
    M11 --> M14[M14 Final Review]
    M12 --> M14
    M13 --> M14
```

Urutan pengerjaan: **M0 → M1 → M2 → M3 → M4 → M5 → M6 → M7 → M8 → M9 → M10 → M11 → M12 → M13 → M14**.

---

## 3. Definition of Done

Berlaku untuk setiap milestone:

| No | Kriteria |
|---|---|
| 1 | Seluruh cakupan milestone terimplementasi sesuai PRD, DATABASE, dan TECHNICAL-DESIGN |
| 2 | Test unit dan integration untuk milestone ditulis dan **seluruh suite test lulus** |
| 3 | Checklist keamanan milestone diperiksa: validasi server, escape output, CSRF, otorisasi, ownership, prepared statement |
| 4 | Tidak ada komentar di source code, tidak ada emoji atau ikon bergaya Windows di UI |
| 5 | Teks antarmuka berada di file bahasa |
| 6 | Halaman diuji manual di browser pada lebar mobile dan desktop |
| 7 | Tidak ada error atau warning PHP di log selama uji manual |
| 8 | Dokumentasi diperbarui bila ada keputusan baru (melalui persetujuan) |
| 9 | Ringkasan hasil, cara menguji, dan hasil test dilaporkan kepada Anda |

---

## 4. Rincian Milestone

### M0 — Project Configuration dan Core

**Tujuan:** fondasi aplikasi yang aman dapat menerima request dan merender halaman.

| Cakupan | Detail |
|---|---|
| Struktur folder | Sesuai TECHNICAL-DESIGN Bagian 3, termasuk `.gitkeep` dan `.htaccess` penolak akses di folder sensitif |
| Composer | `composer.json` dengan PSR-4, `autoload.files` untuk helper, script `test` |
| Environment | `.env.example`, `.env.testing.example`, `.gitignore`, `config/*.php` |
| Core | `Application`, `Container`, `Config`, `Request`, `Response` dan turunannya, `UploadedFile`, `Kernel`, middleware pipeline |
| Routing | `Router`, `Route`, grup, nama route, constraint parameter, `UrlGenerator`, normalisasi trailing slash |
| Session | `SessionManager`, `FlashBag`, konfigurasi aman |
| Keamanan dasar | `CsrfTokenManager`, `VerifyCsrfToken`, `SecurityHeaders` dengan CSP nonce, deteksi IP dengan trusted proxies |
| Database | `Connection` (PDO, transaction, retry deadlock, `afterCommit`), `QueryBuilder`, basis `Model` |
| Validasi | `Validator` dan seluruh aturan di TECHNICAL-DESIGN 11.2, termasuk `plain_text` |
| View | `ViewRenderer` dengan layout, section, komponen; helper `e()` |
| Support | `Clock` (`SystemClock`, `FrozenClock`), `Logger`, `Translator` |
| Error | `ExceptionHandler`, exception HTTP, `BusinessRuleException`, ID referensi error |
| CLI | `bin/console` dengan `ConsoleKernel` |
| Entry point | `public/index.php`, `public/.htaccess`, `.htaccess` root untuk shared hosting |
| Testing | `phpunit.xml`, `tests/bootstrap.php`, `HttpTestCase` |
| Dokumentasi | `CLAUDE.md`, `README.md` (instalasi awal) |

**Test:**

- Router: pencocokan path, parameter dengan constraint, 404, method salah, nama route.
- Container: autowiring dan singleton.
- Validator: setiap aturan, terutama `plain_text` menolak `<script>`, `&lt;`, karakter kontrol, UTF-8 rusak.
- CSRF: POST tanpa token dan dengan token salah menghasilkan 419.
- Security headers hadir pada setiap response.
- ExceptionHandler: production tidak menampilkan detail exception.
- Escape helper.

**Keluaran yang dapat diuji:** halaman uji sementara yang merender layout dan form dengan CSRF; dihapus di akhir M1.

---

### M1 — UI Foundation dan Error Pages

**Tujuan:** sistem desain dan seluruh komponen tersedia sebelum halaman fitur dibangun.

| Cakupan | Detail |
|---|---|
| Build | `package.json`, Tailwind v4, skrip build yang menyalin vendor (SweetAlert2, Chart.js, sprite Lucide, font) |
| Design token | `resources/css/app.css` dengan `@theme` sesuai TECHNICAL-DESIGN 21.2, verifikasi kontras WCAG AA |
| Layout | `public`, `auth`, `member`, `admin`, `error`, `email`, `pdf` |
| Komponen | Seluruh komponen di TECHNICAL-DESIGN 12.4 |
| JavaScript | `app.js`, `confirm.js`, `navigation.js`, `upload-preview.js` |
| Error pages | 401, 403, 404, 419, 422, 429 (dengan sisa waktu), 500 (dengan ID referensi) |
| File bahasa | Struktur `resources/lang/id` dan teks umum |
| Helper format | `format_rupiah`, `format_date`, `format_datetime` |

**Test:**

- Setiap halaman error mengirim status code yang benar.
- Helper format menghasilkan `Rp 250.000` dan `Senin, 06 Januari 2026`.
- Komponen form menampilkan old input dan pesan error yang di-escape.

**Persetujuan khusus:** Anda meninjau tampilan layout dan komponen (halaman katalog komponen sementara) sebelum M3 dimulai, karena seluruh halaman berikutnya memakai sistem desain ini.

---

### M2 — Database Migration dan Seeder

**Tujuan:** skema database lengkap sesuai DATABASE.md.

| Cakupan | Detail |
|---|---|
| Migrator | `Migrator`, tabel `schema_migrations`, perintah `migrate`, `migrate:rollback`, `migrate:fresh` |
| Migration | 23 tabel sesuai urutan dependensi foreign key, termasuk constraint CHECK, generated column, dan index |
| Seeder | Admin dari `.env`, cabang, pengaturan gym, kategori, kelas, instruktur, jadwal, paket, rekening; seeder demo untuk local |
| Enum | `UserRole`, `Gender`, `PaymentStatus`, `PaymentProofStatus`, `RegistrationStatus`, `SessionStatus`, `TestimonialStatus`, `Difficulty`, `ActorRole` |

**Test:**

- `migrate:fresh` dan `migrate:rollback` berjalan bersih.
- Constraint database menolak data tidak valid: unique transaksi berjalan, unique pendaftaran aktif, CHECK kapasitas, CHECK durasi, unique periode.
- Seeder admin gagal bila `ADMIN_SEED_PASSWORD` kosong atau kurang dari 12 karakter.
- `migrate:fresh` ditolak saat `APP_ENV=production`.

---

### M3 — Autentikasi

**Tujuan:** pengguna dapat registrasi, verifikasi email, login, logout, dan reset password dengan aman.

| Cakupan | Detail |
|---|---|
| Service | `AuthService`, `LoginThrottleService`, `RegistrationService`, `EmailVerificationService`, `PasswordResetService`, `TokenGenerator`, `RateLimiter`, `ActivityLogger`, `MailService`, `NotificationService` (dasar) |
| Middleware | `StartSession`, `EnforceSessionLifetime`, `ShareViewData`, `Authenticate`, `RedirectIfAuthenticated`, `RequireRole`, `EnsureEmailVerified`, `ThrottleRequests`, `PreventCaching` |
| Halaman | Login, Register, Forgot Password, Reset Password, halaman hasil verifikasi email, banner verifikasi |
| Email | Verifikasi email, reset password, password berhasil diubah |
| Placeholder | Halaman dashboard member dan admin kosong sebagai tujuan redirect |

**Business rule:** R-01, R-06, BR-ACC-01, BR-ACC-04, SEC-AUTH-01 sampai SEC-AUTH-10, SEC-ADD-01.

**Test:**

- Registrasi valid membuat user role member, profil awal, dan token verifikasi; email terkirim.
- Registrasi dengan email duplikat (beda huruf besar) ditolak.
- Login berhasil meregenerasi session ID dan mengarahkan sesuai role.
- Login gagal menampilkan pesan generik yang sama untuk email salah dan password salah.
- 3 kali gagal memicu cooldown 3 menit; login berhasil setelah `FrozenClock` maju 3 menit.
- 10 kali gagal dari satu IP dalam 15 menit memicu 429 untuk akun mana pun.
- Rate limit register, forgot password, kirim ulang verifikasi.
- Token verifikasi dan reset: kedaluwarsa, sekali pakai, token lama tidak berlaku setelah token baru dibuat.
- Reset password mengakhiri session lain (`auth_version`).
- Idle timeout member 60 menit, admin 30 menit; absolute timeout 12 jam.
- Akun nonaktif tidak dapat login dan session aktifnya berakhir.
- Member mengakses `/admin/*` menghasilkan 403; pengunjung diarahkan ke login dengan intended URL.
- Logout melalui GET tidak diterima.

---

### M4 — Profil dan Akun Member

**Tujuan:** member dapat mengelola data pribadi dan akun.

| Cakupan | Detail |
|---|---|
| Service | `FileUploadService`, `StoragePathResolver`, `PasswordService`, perluasan `EmailVerificationService` untuk ubah email |
| Middleware | `EnsureProfileComplete` |
| Halaman | Profil, lengkapi profil, ubah password, ubah email, unggah foto |
| File | Penyajian foto profil privat |

**Business rule:** BR-ACC-02, BR-ACC-03, BR-ACC-06, SEC-UPL-01 sampai SEC-UPL-05.

**Test:**

- Lengkapi profil mengisi `profile_completed_at`; usia di bawah 15 tahun ditolak.
- Field teks dengan HTML ditolak.
- Upload: ekstensi tidak diizinkan, MIME palsu (file PHP berekstensi `.jpg`), ukuran berlebih, dan dimensi berlebih ditolak; gambar valid di-re-encode dan namanya acak.
- Foto profil member lain tidak dapat diakses (404).
- Ubah password tanpa password lama yang benar ditolak; berhasil mengakhiri session lain.
- Ubah email: email lama tetap aktif sampai email baru diverifikasi.
- Member tidak dapat mengubah jenis kelamin.

---

### M5 — Admin Shell dan Master Data

**Tujuan:** admin dapat mengelola seluruh data master dan pengaturan gym.

| Cakupan | Detail |
|---|---|
| Shell | Layout admin dengan sidebar lengkap, dashboard sementara, halaman akun admin |
| CRUD | Kategori, instruktur, kelas, paket membership, rekening bank |
| Pengaturan | Pengaturan gym dengan allowlist key, data cabang utama |
| Admin | Daftar, tambah, nonaktifkan, aktifkan, reset password admin |
| Media | `MediaController` untuk file publik |
| Service | `ClassCatalogService`, `GymSettingService`, layanan admin user |

**Business rule:** R-02 sampai R-05, BR-CLS-01, BR-CLS-02, BR-MEM-06, BR-MST-01 sampai BR-MST-06, BR-PUB-01.

**Test:**

- CRUD setiap entitas dengan validasi server.
- Data yang sudah direferensikan tidak dapat dihapus, hanya dinonaktifkan.
- Kombinasi paket kategori × durasi duplikat ditolak.
- Admin tidak dapat menonaktifkan dirinya sendiri; admin aktif terakhir tidak dapat dinonaktifkan.
- Key pengaturan di luar allowlist ditolak.
- `/media/{path}` menolak path traversal (`../`) dan file di luar storage publik.
- Setiap aksi tulis tercatat di activity log.

---

### M6 — Jadwal dan Sesi Kelas

**Tujuan:** pola jadwal menghasilkan sesi per tanggal yang dapat dikelola admin.

| Cakupan | Detail |
|---|---|
| Service | `ScheduleService`, `ClassSessionGenerator`, `ClassSessionService` |
| Halaman admin | CRUD jadwal, daftar sesi dengan filter tanggal, detail sesi dengan peserta, ganti instruktur, override kapasitas, batalkan sesi |
| CLI | `sessions:generate` |
| Lazy | Pemicu generator saat halaman jadwal dibuka, maksimal sekali per jam |

**Business rule:** BR-CLS-03 sampai BR-CLS-11.

**Test:**

- Generator membuat sesi 7 hari ke depan sesuai hari dan jam; dijalankan dua kali tidak menghasilkan duplikat.
- `effective_from` dan `effective_until` dihormati.
- Perubahan pola jadwal memperbarui sesi tanpa pendaftar dan tidak mengubah sesi yang memiliki pendaftar.
- Kapasitas tidak dapat diturunkan di bawah jumlah pendaftar.
- Ganti instruktur tidak mengubah pendaftaran.
- Pembatalan sesi mengubah seluruh pendaftaran menjadi Cancelled by Gym dan membuat notifikasi.
- Sesi yang lewat jam selesai tampil sebagai Completed.

---

### M7 — Website Publik

**Tujuan:** seluruh halaman publik tampil dinamis dari database.

| Cakupan | Detail |
|---|---|
| Halaman | Homepage, About Us, Class Catalog dengan filter kategori, Class Detail, Schedule dengan filter, Instructor, Membership Pricing, Contact Us |
| Service | `PopularClassService` |
| Perilaku | Tombol Join Class dan pilih paket sesuai PRD 5.3 |
| Konten | Section testimoni disiapkan dan tersembunyi bila belum ada testimoni featured |

**Business rule:** BR-PUB-01 sampai BR-PUB-03.

**Test:**

- Hanya data aktif yang tampil.
- Label Women Only tampil pada kelas yang ditandai.
- Popular Classes tersembunyi bila kurang dari 4 kelas memiliki pendaftaran; urutan benar bila data cukup.
- Join Class oleh pengunjung mengarah ke login lalu kembali ke halaman kelas.
- Join Class tidak tampil untuk admin.
- Slug yang tidak ada menghasilkan 404.

---

### M8 — Checkout dan Unggah Bukti

**Tujuan:** member dapat membuat transaksi dan mengunggah bukti transfer.

| Cakupan | Detail |
|---|---|
| Service | `CheckoutService`, `InvoiceNumberGenerator`, `PaymentProofService`, `PaymentExpiryService` |
| Halaman member | Membership (daftar paket per kategori), checkout dengan pilihan rekening, instruksi pembayaran, daftar transaksi, detail transaksi dengan riwayat unggahan, form unggah bukti, batalkan transaksi |
| File | Penyajian bukti transfer untuk member pemilik |
| CLI | `payments:expire` |
| Notifikasi | Instruksi pembayaran (in-app dan email) |

**Business rule:** BR-MEM-07, BR-PAY-01 sampai BR-PAY-09, BR-PAY-11 sampai BR-PAY-14, BR-PAY-19, BR-PAY-20.

**Test:**

- Checkout tanpa verifikasi email atau profil lengkap ditolak.
- Checkout oleh admin ditolak.
- Harga, durasi, dan data rekening disalin ke transaksi; perubahan harga paket sesudahnya tidak memengaruhi transaksi.
- Transaksi berjalan kedua pada kategori yang sama ditolak, termasuk pada request bersamaan.
- Transaksi Awaiting Upload menjadi Expired setelah 24 jam; Rejected menjadi Expired 24 jam setelah ditolak.
- Unggah bukti mengubah status menjadi Pending; unggahan keempat ditolak.
- Tanggal transfer di masa depan atau sebelum checkout ditolak.
- Member hanya dapat membatalkan transaksi Awaiting Upload dan Rejected.
- Member tidak dapat melihat transaksi atau bukti milik member lain (404).

---

### M9 — Verifikasi Pembayaran dan Membership

**Tujuan:** admin memverifikasi pembayaran dan membership aktif sesuai periode.

| Cakupan | Detail |
|---|---|
| Service | `PaymentVerificationService`, `MembershipPeriodCalculator`, `MembershipService` |
| Halaman admin | Daftar pembayaran dengan filter, detail dengan pratinjau bukti dan peringatan nominal, approve, reject dengan alasan; daftar dan detail membership, suspend, reactivate; daftar dan detail member, nonaktifkan, aktifkan, ubah jenis kelamin |
| Halaman member | Kartu membership dengan status dan periode, detail periode pada transaksi |
| Notifikasi | Disetujui, ditolak, ditolak final, suspend, reactivate |

**Business rule:** BR-MEM-01 sampai BR-MEM-16, BR-PAY-10, BR-PAY-12, BR-PAY-15 sampai BR-PAY-18, BR-ACC-03 sampai BR-ACC-06.

**Test (unit, `MembershipPeriodCalculator`):**

- Membership baru 1, 3, 6, 12 bulan dengan tanggal mulai biasa.
- Mulai tanggal 29, 30, 31 dan tahun kabisat.
- Perpanjangan saat aktif disambung; perpanjangan setelah expired dimulai tanggal approve.
- Pembagian nominal dengan sisa pembulatan; total periode sama dengan nominal transaksi.

**Test (integration):**

- Approve membuat N periode, membership baru atau diperbarui, notifikasi, activity log, dalam satu transaction.
- Approve dua kali (termasuk bersamaan) hanya menghasilkan satu set periode.
- Reject tanpa alasan ditolak; penolakan ketiga menjadi Rejected Final.
- Status membership Active, Expired, Suspended benar pada berbagai tanggal.
- Suspend membatalkan pendaftaran sesi mendatang pada kategori tersebut.
- Nonaktifkan member membatalkan pendaftaran sesi mendatang dan mengakhiri session.
- Akses catatan kesehatan oleh admin tercatat di activity log.

---

### M10 — Pendaftaran Kelas

**Tujuan:** member aktif dapat mendaftar dan membatalkan sesi tanpa overbooking.

| Cakupan | Detail |
|---|---|
| Service | `ClassRegistrationService`, `RegistrationEligibilityChecker` |
| Halaman member | Jadwal yang dapat didaftar dengan alasan tidak dapat didaftar, Kelas Saya (mendatang dan riwayat), batal daftar |
| Halaman publik | Join Class dari Class Detail langsung ke pemilihan sesi |
| Halaman admin | Daftar pendaftaran dengan filter, peserta per sesi |

**Business rule:** BR-REG-01 sampai BR-REG-15.

**Test:**

- Tanpa membership, kategori berbeda, membership suspended, atau tanggal sesi di luar periode ditolak.
- Sesi dalam periode perpanjangan yang sudah disetujui dapat didaftar.
- Kelas Women Only oleh member laki-laki ditolak.
- Lebih dari 7 hari ke depan atau kurang dari 1 jam sebelum mulai ditolak.
- Daftar sesi yang sama dua kali ditolak; daftar ulang setelah batal berhasil.
- Sesi bentrok dengan sesi lain ditolak, termasuk dua request bersamaan dari member yang sama.
- Dua member mendaftar slot terakhir secara bersamaan hanya menghasilkan satu pendaftaran.
- Batal lebih dari 12 jam sebelum mulai berhasil dan slot kembali; kurang dari 12 jam ditolak.
- Member tidak dapat membatalkan pendaftaran milik member lain (404).

---

### M11 — Testimoni

**Tujuan:** member menulis testimoni, admin memoderasi, homepage menampilkan yang featured.

| Cakupan | Detail |
|---|---|
| Service | `TestimonialService` |
| Halaman member | Tulis dan ubah testimoni, status moderasi |
| Halaman admin | Daftar dengan filter, approve, reject, featured |
| Publik | Section testimoni homepage, foto profil testimoni melalui route khusus |
| Notifikasi | Disetujui atau ditolak |

**Business rule:** BR-TST-01 sampai BR-TST-06.

**Test:**

- Member tanpa transaksi Approved tidak dapat menulis.
- Testimoni kedua ditolak; mengubah testimoni mengembalikan status ke Pending dan mencabut featured.
- Konten dengan HTML ditolak; panjang di luar 20–500 ditolak.
- Hanya testimoni Approved dan featured yang tampil di homepage dengan nama depan saja.
- Foto profil hanya dapat diakses publik melalui testimoni Approved.

---

### M12 — Notifikasi, Pengingat, dan Pemeliharaan

**Tujuan:** pusat notifikasi lengkap dan tugas berkala berjalan dengan atau tanpa cron.

| Cakupan | Detail |
|---|---|
| Halaman member | Lonceng dengan jumlah belum dibaca, daftar notifikasi, tandai dibaca, tandai semua dibaca |
| Service | `MembershipReminderService`, `MaintenanceRunner` |
| Middleware | `RunPiggybackMaintenance` |
| CLI | `reminders:send`, `schedule:run` |
| Pembersihan | Token kedaluwarsa, `login_attempts` lebih dari 90 hari, `rate_limits` lama, log lebih dari 30 hari |
| Audit | Seluruh notifikasi N-01 sampai N-14 terpasang di titik yang tepat |

**Business rule:** BR-MEM-17, PRD Bagian 12.

**Test:**

- Pengingat H-7 dan H-1 terkirim tepat sekali; tidak terkirim bila sudah ada perpanjangan yang disetujui.
- Pengingat terkirim ulang untuk tanggal berakhir baru setelah perpanjangan.
- Piggyback berjalan maksimal sekali per hari dan aman terhadap request bersamaan (lock).
- Member hanya dapat menandai notifikasi miliknya.
- Kegagalan email tidak membatalkan proses bisnis dan tercatat di log.

---

### M13 — Dashboard, Laporan, dan Activity Log

**Tujuan:** ringkasan operasional dan laporan bisnis yang akurat.

| Cakupan | Detail |
|---|---|
| Dashboard member | Ringkasan sesuai PRD 7.2 |
| Dashboard admin | Statistik dan grafik sesuai PRD 8.2 |
| Laporan | Pendapatan (Kas Diterima dan Per Periode), Member Aktif, Pendaftaran Kelas dengan filter dan grafik |
| Export | CSV (dengan proteksi CSV injection) dan PDF |
| Activity Log | Daftar dengan filter pelaku, aksi, dan tanggal |
| Service | `RevenueReportService`, `MemberReportService`, `RegistrationReportService`, `CsvExporter`, `PdfExporter` |

**Test:**

- Total Kas Diterima sama dengan total Pendapatan Per Periode untuk seluruh rentang.
- Filter tanggal dan kategori menghasilkan angka yang benar pada data uji.
- Export CSV berisi data sesuai filter, sel berawalan `=` diberi prefix.
- Export PDF berhasil dibuat tanpa memuat sumber eksternal.
- Laporan hanya dapat diakses admin.

---

### M14 — Final Review dan Deployment

**Tujuan:** aplikasi siap produksi (PHASE 8).

| Cakupan | Detail |
|---|---|
| Audit keamanan | Review seluruh route terhadap middleware, ownership, CSRF, validasi, escape; pengecekan header; uji upload berbahaya; pengecekan kebocoran error |
| Audit database | Constraint, index terhadap query nyata (`EXPLAIN`), transaction dan urutan lock |
| Audit UI | Konsistensi komponen, responsivitas, kontras, empty state dan loading state, tidak ada emoji |
| Audit otorisasi | Matriks role × route |
| Uji alur penuh | Skenario manual end-to-end PRD Bagian 10 |
| Performa | Data uji 1.000 member dan 10.000 pendaftaran, target NFR-11 |
| Dokumentasi | `docs/DEPLOYMENT.md` (shared hosting, VPS Apache, VPS Nginx, cron, checklist go-live), `docs/TESTING.md` (skenario manual), pembaruan `README.md` |

---

## 5. Matriks Business Rule ke Milestone

| Kelompok | Milestone |
|---|---|
| R-01 sampai R-08 | M3, M5 |
| BR-MEM-01 sampai BR-MEM-16 | M9 |
| BR-MEM-17 | M12 |
| BR-PAY-01 sampai BR-PAY-09, BR-PAY-11 sampai BR-PAY-14, BR-PAY-19, BR-PAY-20 | M8 |
| BR-PAY-10, BR-PAY-15 sampai BR-PAY-18 | M9 |
| BR-CLS-01, BR-CLS-02 | M5 |
| BR-CLS-03 sampai BR-CLS-11 | M6 |
| BR-REG-01 sampai BR-REG-15 | M10 |
| BR-ACC-01, BR-ACC-04 | M3 |
| BR-ACC-02, BR-ACC-03, BR-ACC-06 | M4, M9 |
| BR-ACC-05 | M9 |
| BR-PUB-01 sampai BR-PUB-03 | M5, M7 |
| BR-TST-01 sampai BR-TST-06 | M11 |
| BR-MST-01 sampai BR-MST-06 | M5 |
| SEC-AUTH | M0, M3 |
| SEC-AUTHZ | M3, setiap milestone fitur |
| SEC-INP | M0, setiap milestone fitur |
| SEC-UPL | M4 |
| SEC-ADD | M0, M3, M14 |

---

## 6. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Kesalahan perhitungan tanggal periode (akhir bulan, kabisat) | Masa aktif salah, keluhan member | `MembershipPeriodCalculator` murni dengan unit test menyeluruh dan `FrozenClock` |
| Race condition pada pendaftaran dan approve | Overbooking atau periode ganda | Row locking, urutan lock konsisten, constraint database, test konkurensi dengan dua koneksi |
| Core buatan sendiri membesar | Waktu pengembangan bertambah | Cakupan core dibatasi sesuai kebutuhan PRD; tidak membuat fitur framework yang tidak dipakai |
| CSP ketat merusak library pihak ketiga | Fitur JS tidak berjalan | Library di-host sendiri dan diuji di M1 sebelum dipakai halaman fitur |
| Email gagal terkirim di hosting | Member tidak menerima notifikasi | Notifikasi in-app tetap tersedia, kegagalan dicatat, konfigurasi SMTP diuji saat deployment |
| Hosting tanpa cron | Pengingat tidak terkirim | Piggyback maintenance |
| Hosting tidak dapat mengarahkan document root | Folder sensitif terekspos | `.htaccess` root dan per folder, perintah `storage:check` |
| Versi MySQL/MariaDB di hosting lama tidak mendukung CHECK atau generated column | Migration gagal atau constraint tidak berlaku | Versi minimum ditetapkan (MySQL 8.0, MariaDB 10.6) dan diperiksa saat `migrate` |

---

## 7. Alur Kerja per Milestone

1. Membaca ulang bagian PRD, DATABASE, dan TECHNICAL-DESIGN yang relevan.
2. Menyampaikan rencana singkat milestone bila ada detail yang perlu dikonfirmasi.
3. Implementasi beserta test.
4. Menjalankan seluruh suite test.
5. Checklist keamanan milestone.
6. Uji manual di browser.
7. Melaporkan hasil: yang dikerjakan, hasil test, cara mencoba, dan catatan.
8. Menunggu persetujuan Anda sebelum milestone berikutnya.
