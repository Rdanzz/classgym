# Panduan Pengujian — Hihu Gym Class Management System

Dokumen ini berisi cara menjalankan test otomatis, skenario uji manual end-to-end (PRD Bagian 10), serta prosedur uji konkurensi dan performa.

## 1. Test Otomatis

### 1.1 Persiapan

1. Salin `.env.testing.example` menjadi `.env.testing`.
2. Buat database `hihugym_testing` (`utf8mb4`, `utf8mb4_unicode_ci`). Test menolak berjalan pada database yang namanya tidak diakhiri `_testing`.
3. Jalankan:

   ```bash
   composer test
   composer test:unit
   composer test:integration
   ```

Environment test memakai session array, email array (tidak mengirim email sungguhan), log ke direktori temp, dan setiap test berjalan di dalam transaction yang di-rollback.

### 1.2 Cakupan Utama

| Area | File test |
|---|---|
| Core (container, router, validator, view, query builder) | `tests/Unit/Core/*` |
| Kebersihan template (CSP, ikon, komentar) | `tests/Unit/Views/TemplateHygieneTest.php` |
| Matriks otorisasi seluruh route (role, CSRF, redirect tamu) | `tests/Integration/Http/RouteAuthorizationTest.php` |
| Header keamanan dan penanganan error | `tests/Integration/Http/*` |
| Autentikasi, cooldown, reset password, verifikasi email | `tests/Integration/Auth/*` |
| Profil, foto, upload berbahaya | `tests/Integration/Member/ProfilePhotoTest.php` dan test profil |
| Checkout, unggah bukti (gambar dan PDF), kedaluwarsa | `tests/Integration/Member/PaymentFlowTest.php` |
| Approve, reject, periode membership | `tests/Integration/Admin/PaymentVerificationTest.php`, `tests/Unit/Services/MembershipPeriodCalculatorTest.php` |
| Suspend, nonaktifkan member, catatan kesehatan | `tests/Integration/Admin/MembershipAndMemberAdminTest.php` |
| Pendaftaran kelas | `tests/Integration/Member/ClassRegistrationTest.php`, `tests/Unit/Services/RegistrationEligibilityCheckerTest.php` |
| Testimoni | `tests/Integration/Member/TestimonialTest.php` |
| Notifikasi, pengingat, pemeliharaan | `tests/Integration/Member/NotificationCenterTest.php`, `tests/Integration/System/MaintenanceTest.php` |
| Dashboard, laporan, export, activity log | `tests/Integration/Admin/ReportTest.php`, `tests/Integration/Member/MemberDashboardTest.php`, `tests/Unit/Services/ReportHelpersTest.php` |
| Website publik | `tests/Integration/Public/PublicSiteTest.php` |
| Migration dan seeder | `tests/Integration/Database/*` |

## 2. Data Uji Lokal

```bash
php bin/console migrate:fresh --seed --demo
```

| Akun | Kondisi |
|---|---|
| Admin dari `ADMIN_SEED_EMAIL` | Admin |
| `ayu@demo.hihugym.test` | Membership Yoga aktif, riwayat kelas, testimoni featured |
| `rizky@demo.hihugym.test` | Membership Gym Workout aktif, transaksi HIIT menunggu verifikasi |
| `melati@demo.hihugym.test` | Transaksi Pilates ditolak (dapat unggah ulang) |
| `dewi@demo.hihugym.test` | Transaksi Zumba menunggu pembayaran |
| `bima@demo.hihugym.test` | Membership Strength Training sudah berakhir, testimoni pending |
| `nanda@demo.hihugym.test` | Email belum diverifikasi, profil belum lengkap |

Password seluruh akun demo: `DemoMember2026!`. Email lokal (`MAIL_MAILER=log`) ditulis ke `storage/logs/mail-YYYY-MM-DD.log`.

## 3. Skenario Uji Manual End-to-End

Hasil yang diharapkan ditulis setelah tanda panah.

### 3.1 Pendaftaran Member hingga Mengikuti Kelas (PRD 10.1)

1. Buka `/register`, isi data dengan jenis kelamin perempuan → diarahkan ke dashboard, banner verifikasi email tampil.
2. Buka tautan verifikasi dari email → email terverifikasi, banner hilang.
3. Buka **Membership**, pilih Yoga 1 bulan → diarahkan ke halaman lengkapi profil.
4. Isi tanggal lahir, alamat, kontak darurat → kembali ke halaman checkout.
5. Pilih rekening, klik **Buat Transaksi**, konfirmasi → halaman transaksi dengan nomor invoice, rekening tujuan, nominal, batas unggah 24 jam; notifikasi dan email instruksi pembayaran diterima.
6. Unggah bukti transfer (JPG/PNG/PDF) dengan data pengirim → status **Menunggu Verifikasi**; membership **belum** aktif; jadwal member belum menampilkan tombol daftar.
7. Login sebagai admin, buka **Pembayaran**, buka transaksi, periksa pratinjau bukti, klik **Setujui Pembayaran** → status Disetujui, periode membership terbentuk.
8. Login kembali sebagai member → notifikasi persetujuan, kartu membership **Aktif** dengan sisa hari.
9. Buka **Jadwal**, klik **Daftar** pada sebuah sesi → sesi tampil di **Kelas Saya**, sisa slot berkurang.
10. Klik **Batalkan** (lebih dari 12 jam sebelum mulai) → status Dibatalkan, slot kembali.
11. Buka **Testimoni**, kirim rating dan isi → status Menunggu Moderasi.

### 3.2 Verifikasi Pembayaran oleh Admin (PRD 10.2)

1. Login sebagai `melati`, unggah ulang bukti pada transaksi Pilates yang ditolak → status Menunggu Verifikasi, unggahan ke-2.
2. Sebagai admin, **Tolak Bukti** tanpa alasan → ditolak dengan pesan validasi, modal terbuka kembali.
3. Tolak dengan alasan minimal 10 karakter → member menerima notifikasi dan email beserta alasan; batas unggah ulang 24 jam.
4. Ulangi sampai unggahan ke-3 ditolak → status **Ditolak Final**, tombol unggah hilang.
5. Masukkan nominal transfer yang berbeda dari tagihan → admin melihat peringatan **Nominal berbeda** di daftar dan detail.
6. Setujui transaksi perpanjangan untuk member yang masih aktif → periode baru dimulai sehari setelah periode terakhir.

### 3.3 Pendaftaran Sesi (PRD 10.3)

1. Sebagai `ayu` (perempuan, membership Yoga), buka **Jadwal** → hanya sesi kategori Yoga tampil; sesi yang tidak dapat didaftar menampilkan alasannya.
2. Daftar sesi yang waktunya bentrok dengan sesi lain yang sudah didaftar → ditolak "Bentrok dengan sesi lain".
3. Sebagai admin, ubah jenis kelamin `ayu` menjadi laki-laki, lalu sebagai `ayu` coba daftar kelas Women Only → ditolak "Khusus member perempuan". Kembalikan jenis kelamin.
4. Sebagai admin, kurangi kapasitas sesi sampai penuh → member melihat "Sesi penuh".
5. Sesi yang mulai kurang dari 1 jam lagi → "Pendaftaran ditutup 1 jam sebelum mulai".
6. Sebagai admin, batalkan sesi yang memiliki pendaftar dengan alasan → pendaftaran berubah menjadi Dibatalkan oleh Gym, member menerima notifikasi dan email.
7. Sebagai admin, **Tangguhkan** membership `ayu` → pendaftaran sesi mendatang kategori itu dibatalkan; jadwal menampilkan "Membership ditangguhkan". **Aktifkan Kembali** → dapat mendaftar lagi.

### 3.4 Keamanan

1. Login dengan password salah 3 kali → akun dikunci 3 menit dengan pesan yang sama untuk email terdaftar maupun tidak.
2. Sebagai member, buka `/admin/dashboard` → 403.
3. Sebagai member A, buka `/member/payments/<invoice member B>` → 404.
4. Unggah file `.php` yang diganti nama menjadi `.jpg` atau PDF berisi JavaScript → ditolak.
5. Isi nama atau testimoni dengan `<script>` → ditolak oleh validasi `plain_text`.
6. Buka `/.env` dan `/storage/logs/` → 403/404.
7. Matikan koneksi database sementara di produksi uji → halaman error umum dengan nomor referensi, tanpa detail teknis.

### 3.5 Website Publik

1. Homepage menampilkan featured classes, jadwal 7 hari, instruktur, harga, testimoni featured (nama depan saja).
2. Popular Classes hanya tampil bila minimal 4 kelas memiliki pendaftaran 30 hari terakhir.
3. **Join Class** sebagai tamu → login, lalu kembali ke alur join.

### 3.6 Laporan

1. Buka **Laporan Pendapatan** rentang seluruh data → total Kas Diterima sama dengan total Pendapatan Per Periode.
2. Export CSV, buka di Excel → huruf Indonesia tampil benar; nama yang diawali `=` tampil sebagai teks.
3. Export PDF → terbuka tanpa error, tanpa gambar atau font dari internet.

## 4. Uji Konkurensi

Test PHPUnit berjalan dalam satu koneksi dan satu transaction, sehingga perebutan lock tidak dapat disimulasikan di sana. Uji konkurensi dilakukan dengan beberapa proses PHP paralel terhadap database `*_testing` dengan data yang di-commit, lalu dibersihkan:

| Skenario | Hasil yang diharapkan | Hasil terakhir (M10) |
|---|---|---|
| 5 member mendaftar slot terakhir sesi berkapasitas 1 pada detik yang sama | 1 berhasil, 4 ditolak "Sesi penuh", `registered_count = 1` | Sesuai |
| 1 member mendaftar dua sesi yang bentrok pada detik yang sama | 1 berhasil, 1 ditolak "Bentrok" | Sesuai |

Jaminan di level database: unique `class_registrations (session_id, user_id, active_marker)`, CHECK `registered_count <= capacity`, unique transaksi berjalan per kategori, dan unique periode per membership.

## 5. Uji Performa (NFR-11)

Target: halaman publik dan dashboard dimuat di bawah 2 detik pada 1.000 member dan 10.000 pendaftaran.

Prosedur:

1. Buat database terpisah (misalnya `hihugym_perf`), jalankan `migrate:fresh --seed` dengan `DB_DATABASE` diarahkan ke database tersebut.
2. Isi 1.000 member dengan membership, pembayaran, dan periode, serta sesi 180 hari terakhir dan 10.000 pendaftaran.
3. Jalankan server dengan database perf, ukur waktu response tiap halaman (3 kali).

Hasil terakhir (M14, PHP 8.3 built-in server, MySQL 8.0.30, Windows 11):

| Halaman | Waktu |
|---|---|
| Homepage | 0,08–0,15 detik |
| Halaman publik lain | 0,01–0,05 detik |
| Dashboard admin | 0,06–0,07 detik |
| Daftar pendaftaran admin (10.000 baris) | 0,18–0,20 detik |
| Laporan pendapatan, member, pendaftaran | 0,04–0,18 detik |
| Dashboard dan halaman member | 0,01–0,04 detik |
| Export PDF laporan pendaftaran | 1,3–1,6 detik |

`EXPLAIN` untuk query utama memakai index yang sesuai (`payments_approved_at_index`, `membership_periods_starts_on_index`, `class_registrations_user_id_status_index`, `class_sessions_starts_at_status_index`, `notifications_user_id_read_at_index`). Query agregasi yang mencakup hampir seluruh baris memilih full scan karena lebih murah pada rentang lebar.
