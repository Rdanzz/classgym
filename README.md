# Hihu Gym — Gym Class Management System

Aplikasi web pengelolaan kelas, jadwal, membership, dan pembayaran untuk Hihu Gym. Dibangun dengan PHP Native (OOP, MVC) tanpa framework.

## Kebutuhan Sistem

| Komponen | Versi |
|---|---|
| PHP | 8.2 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `json`, `intl` |
| MySQL / MariaDB | MySQL 8.0+ atau MariaDB 10.6+ |
| Composer | 2.x |
| Node.js | 20+ (hanya untuk build aset frontend) |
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
   - Konfigurasi `MAIL_*` (disarankan Mailpit atau Mailtrap untuk development).
5. Buat database `hihugym` di MySQL dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
6. Jalankan migration dan seeder (tersedia mulai milestone M2):

   ```bash
   php bin/console migrate
   php bin/console db:seed
   ```

7. Pastikan document root virtual host mengarah ke folder `public`. Jika tidak memungkinkan, `.htaccess` di root project meneruskan request ke `public` dan memblokir folder sensitif.
8. Buka `APP_URL` di browser.

### Alternatif tanpa Laragon

```bash
php -S 127.0.0.1:8099 -t public public/index.php
```

Set `APP_URL=http://127.0.0.1:8099` di `.env` saat memakai cara ini.

## Menjalankan Test

1. Salin `.env.testing.example` menjadi `.env.testing` dan buat database `hihugym_testing` (dibutuhkan mulai milestone M2).
2. Jalankan:

   ```bash
   composer test
   ```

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

## Dokumentasi

Lihat folder `docs/` untuk PRD, desain database, desain teknis, dan rencana implementasi.
