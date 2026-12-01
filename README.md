# Hihu Gym — Gym Class Management System

Aplikasi web pengelolaan kelas, jadwal, membership, dan pembayaran untuk Hihu Gym. Dibangun dengan PHP Native (OOP, MVC) tanpa framework.

## Kebutuhan Sistem

| Komponen | Versi |
|---|---|
| PHP | 8.2 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `json`, `intl` |
| MySQL / MariaDB | MySQL 8.0+ atau MariaDB 10.6+ |
| Composer | 2.x |
| Node.js | 20+ (hanya untuk build aset frontend: `npm install` lalu `npm run build`) |
| Web server | Apache 2.4 dengan `mod_rewrite`, atau Nginx |

## Instalasi Lokal dengan Laragon

1. Letakkan project di folder `www` Laragon, atau buat virtual host yang mengarah ke folder project.
2. Install dependency PHP:

   ```bash
   composer install
   ```

3. Salin konfigurasi environment:

   ```bash
   cp .env.example .env
   ```

4. Sesuaikan `.env`:
   - `APP_URL` dengan alamat virtual host, misalnya `http://gymclass.test`.
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
   - Konfigurasi `MAIL_*`. Untuk development tanpa server SMTP, set `MAIL_MAILER=log`; email (termasuk tautan verifikasi dan reset password) ditulis ke `storage/logs/mail-YYYY-MM-DD.log`.
5. Buat database `hihugym` di MySQL dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
6. Isi `ADMIN_SEED_EMAIL` dan `ADMIN_SEED_PASSWORD` (minimal 12 karakter) di `.env`, lalu jalankan migration dan seeder:

   ```bash
   php bin/console migrate
   php bin/console db:seed
   ```

   Untuk development, tambahkan data demo:

   ```bash
   php bin/console migrate:fresh --seed --demo
   ```

   Akun demo memakai email `ayu@demo.hihugym.test` (dan `rizky`, `melati`, `dewi`, `bima`, `nanda`) dengan password `DemoMember2026!`. Data demo hanya bisa dibuat saat `APP_ENV=local`.

7. Pastikan document root virtual host mengarah ke folder `public`. Jika tidak memungkinkan, `.htaccess` di root project meneruskan request ke `public` dan memblokir folder sensitif.
8. Buka `APP_URL` di browser.

### Alternatif tanpa Laragon

```bash
php -S 127.0.0.1:8099 -t public public/index.php
```

Set `APP_URL=http://127.0.0.1:8099` di `.env` saat memakai cara ini.

## Perintah CLI

| Perintah | Fungsi |
|---|---|
| `php bin/console list` | Daftar seluruh perintah |
| `php bin/console migrate` / `migrate:status` / `migrate:rollback` | Kelola migration |
| `php bin/console db:seed [--demo]` | Data inti (idempoten) dan data demo (hanya local) |
| `php bin/console schedule:run [--force]` | Tugas harian: sesi 7 hari ke depan, transaksi kedaluwarsa, pengingat membership, pembersihan data lama |
| `php bin/console sessions:generate` / `payments:expire` / `reminders:send` | Menjalankan satu tugas secara manual |
| `php bin/console storage:check` | Memeriksa permission storage, proteksi folder, dan pengaturan produksi |

Tugas harian berjalan otomatis tanpa cron melalui request pertama setiap hari (`MAINTENANCE_PIGGYBACK=true`). Bila memakai cron, set `MAINTENANCE_PIGGYBACK=false` dan jalankan `schedule:run` setiap 15 menit. Detail di `docs/DEPLOYMENT.md`.

## Menjalankan Test

1. Salin `.env.testing.example` menjadi `.env.testing` dan buat database `hihugym_testing`. Test database menolak berjalan di database yang namanya tidak diakhiri `_testing`.
2. Jalankan:

   ```bash
   composer test
   ```

Skenario uji manual, uji konkurensi, dan uji performa ada di `docs/TESTING.md`.

## Struktur Folder Utama

| Folder | Isi |
|---|---|
| `app/` | Kode aplikasi: Core, Controllers, Services, Models, Middleware, Validators |
| `bootstrap/` | Pembuatan aplikasi, binding container, daftar middleware |
| `config/` | Konfigurasi yang membaca `.env` |
| `database/` | Migration dan seeder |
| `docs/` | PRD, desain database, desain teknis, rencana implementasi |
| `public/` | Satu-satunya folder yang diakses web |
| `resources/` | View, file bahasa, sumber CSS |
| `routes/` | Definisi route |
| `storage/` | Log, session, file upload (tidak dapat diakses langsung) |
| `tests/` | PHPUnit |

## Keamanan

- `.env` tidak boleh masuk repository.
- Set `APP_ENV=production` dan `APP_DEBUG=false` di server produksi. Aplikasi menolak berjalan jika debug aktif di produksi.
- Set `SESSION_SECURE_COOKIE=true` saat memakai HTTPS.
- Jalankan `php bin/console storage:check` sebelum go-live dan setiap kali memindahkan server.

## Dokumentasi

| Dokumen | Isi |
|---|---|
| `docs/PRD.md` | Kebutuhan produk, business rule, keamanan |
| `docs/DATABASE.md` | Skema, constraint, transaction, urutan lock |
| `docs/TECHNICAL-DESIGN.md` | Arsitektur dan standar kode |
| `docs/IMPLEMENTATION-PLAN.md` | Milestone dan Definition of Done |
| `docs/DEPLOYMENT.md` | Shared hosting, VPS Apache, VPS Nginx, cron, backup, checklist go-live |
| `docs/TESTING.md` | Test otomatis, skenario uji manual, uji konkurensi, uji performa |
