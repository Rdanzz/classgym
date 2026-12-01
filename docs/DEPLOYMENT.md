# Panduan Deployment — Hihu Gym Class Management System

Dokumen ini menjelaskan cara memasang aplikasi di shared hosting (cPanel), VPS dengan Apache, dan VPS dengan Nginx, beserta penjadwalan tugas berkala dan checklist go-live.

## 1. Kebutuhan Server

| Komponen | Ketentuan |
|---|---|
| PHP | 8.2 atau lebih baru (diuji di 8.3) |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `json`, `intl` |
| Database | MySQL 8.0.16+ atau MariaDB 10.6+ (dicek otomatis saat `migrate`) |
| Web server | Apache 2.4 dengan `mod_rewrite`, atau Nginx dengan PHP-FPM |
| HTTPS | Wajib di produksi |
| Composer | 2.x, hanya bila menjalankan `composer install` di server |
| Node.js | Tidak diperlukan di server; aset hasil build (`public/assets`) sudah ikut di repository |

Batas upload PHP minimal: `upload_max_filesize = 4M` dan `post_max_size = 8M` (file upload aplikasi maksimal 1 MB sampai 2 MB per jenis, lihat `config/storage.php`).

## 2. Persiapan Paket Aplikasi

Jalankan di komputer lokal sebelum mengunggah:

```bash
composer install --no-dev --optimize-autoloader
npm install
npm run build
composer test
```

File dan folder yang **tidak** diunggah: `.env`, `.env.testing`, `node_modules/`, `tests/` (opsional), `.git/`, `storage/logs/*`, `storage/framework/sessions/*`, `storage/uploads/*`.

## 3. Konfigurasi Environment Produksi

Salin `.env.example` menjadi `.env` di server, lalu isi:

| Kunci | Nilai produksi |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (aplikasi menolak berjalan bila `true` di produksi) |
| `APP_URL` | `https://domain-anda` tanpa garis miring di akhir |
| `DB_*` | Kredensial database produksi (user khusus aplikasi, bukan root) |
| `SESSION_SECURE_COOKIE` | `true` |
| `TRUSTED_PROXIES` | IP reverse proxy atau load balancer, dipisah koma; kosongkan bila tidak ada |
| `MAIL_MAILER` | `smtp` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Kredensial SMTP |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Alamat pengirim yang terverifikasi di layanan email |
| `ADMIN_SEED_NAME`, `ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD` | Akun admin pertama (password minimal 12 karakter); kosongkan kembali setelah seeding |
| `MAINTENANCE_PIGGYBACK` | `true` bila tanpa cron, `false` bila memakai cron |

Permission file `.env` sebaiknya `600` atau `640`, dimiliki user yang menjalankan PHP.

## 4. Database

1. Buat database dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
2. Buat user database khusus dengan hak `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES` pada database tersebut.
3. Jalankan:

   ```bash
   php bin/console migrate
   php bin/console db:seed
   ```

   `db:seed` membuat data inti (cabang, kategori, kelas, jadwal, paket, rekening contoh, pengaturan, dan akun admin dari `ADMIN_SEED_*`). Seeder bersifat idempoten. Data demo (`--demo`) ditolak di produksi.

4. Login sebagai admin, lalu sesuaikan **Pengaturan Gym**, **Rekening Bank**, **Paket Membership**, **Kelas**, dan **Jadwal** dengan data sebenarnya. Hapus atau nonaktifkan rekening contoh.

## 5. Shared Hosting (cPanel)

### 5.1 Document root dapat diarahkan ke `public` (disarankan)

1. Unggah seluruh project ke folder di luar `public_html`, misalnya `/home/akun/hihugym`.
2. Di cPanel, buat atau ubah domain/subdomain dengan document root `/home/akun/hihugym/public`.
3. Pilih versi PHP 8.2+ melalui **MultiPHP Manager** atau **Select PHP Version**, aktifkan ekstensi di bagian 1.
4. Buat database dan user di **MySQL Databases**, isi `.env`.
5. Jalankan migration lewat **Terminal** cPanel (bila tersedia). Tanpa Terminal, jalankan migration dan seeder di lokal terhadap database produksi melalui koneksi remote yang diizinkan sementara, atau impor dump hasil `migrate` dan `db:seed` dari lokal.

### 5.2 Document root tidak dapat diubah

Bila project harus berada langsung di `public_html`:

1. Unggah isi project ke `public_html`.
2. `.htaccess` di root project meneruskan seluruh request ke `public/` dan menolak akses ke `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`, `node_modules/`, `docs/`, `bin/`, file tersembunyi (`.env`, `.git`), `composer.*`, `package*.json`, `phpunit.xml`, dan `*.md`.
3. Setiap folder sensitif juga memiliki `.htaccess` berisi `Require all denied` sebagai lapisan kedua.
4. Verifikasi dengan membuka `https://domain-anda/.env`, `https://domain-anda/storage/logs/`, dan `https://domain-anda/composer.json`; ketiganya harus menghasilkan 403 atau 404.

### 5.3 Permission folder

```text
storage/                  775
storage/framework/        775
storage/logs/             775
storage/uploads/          775
file lain                 644
folder lain               755
```

Jalankan `php bin/console storage:check` setelah upload.

## 6. VPS dengan Apache

Contoh virtual host (`/etc/apache2/sites-available/hihugym.conf`):

```apache
<VirtualHost *:80>
    ServerName hihugym.example.com
    Redirect permanent / https://hihugym.example.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName hihugym.example.com
    DocumentRoot /var/www/hihugym/public

    <Directory /var/www/hihugym/public>
        AllowOverride All
        Require all granted
        Options -Indexes -MultiViews
    </Directory>

    <Directory /var/www/hihugym>
        AllowOverride All
    </Directory>

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/hihugym.example.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/hihugym.example.com/privkey.pem

    ErrorLog ${APACHE_LOG_DIR}/hihugym-error.log
    CustomLog ${APACHE_LOG_DIR}/hihugym-access.log combined
</VirtualHost>
```

```bash
sudo a2enmod rewrite ssl headers
sudo a2ensite hihugym
sudo chown -R www-data:www-data /var/www/hihugym/storage
sudo find /var/www/hihugym/storage -type d -exec chmod 775 {} \;
sudo systemctl reload apache2
```

## 7. VPS dengan Nginx dan PHP-FPM

Contoh konfigurasi (`/etc/nginx/sites-available/hihugym`):

```nginx
server {
    listen 80;
    server_name hihugym.example.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name hihugym.example.com;
    root /var/www/hihugym/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/hihugym.example.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/hihugym.example.com/privkey.pem;

    client_max_body_size 8m;
    server_tokens off;
    charset utf-8;

    location ~ /\.(?!well-known) {
        deny all;
    }

    location /assets/ {
        try_files $uri =404;
        expires 7d;
        add_header Cache-Control "public";
        access_log off;
    }

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ \.php$ {
        return 404;
    }
}
```

Catatan:

- Hanya `index.php` yang dieksekusi; file PHP lain di `public` ditolak.
- Header keamanan (CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS di HTTPS) sudah dikirim aplikasi, sehingga tidak perlu ditambahkan di Nginx.
- PHP-FPM menyediakan `fastcgi_finish_request`, sehingga maintenance piggyback berjalan setelah response terkirim tanpa menambah waktu tunggu pengunjung.

```bash
sudo ln -s /etc/nginx/sites-available/hihugym /etc/nginx/sites-enabled/
sudo chown -R www-data:www-data /var/www/hihugym/storage
sudo nginx -t && sudo systemctl reload nginx
```

## 8. Tugas Berkala

Aplikasi berjalan **tanpa cron** (NFR-06). Tugas harian (membuat sesi 7 hari ke depan, menandai transaksi kedaluwarsa, pengingat membership H-7 dan H-1, pembersihan data lama) dijalankan otomatis oleh request pertama setiap hari bila `MAINTENANCE_PIGGYBACK=true`. Pembuatan sesi dan kedaluwarsa transaksi juga dijalankan saat halaman terkait dibuka.

Bila hosting mendukung cron, gunakan cron agar tidak bergantung pada kunjungan:

1. Set `MAINTENANCE_PIGGYBACK=false`.
2. Tambahkan cron setiap 15 menit:

   ```cron
   */15 * * * * cd /var/www/hihugym && php bin/console schedule:run >> /dev/null 2>&1
   ```

   Di cPanel: **Cron Jobs**, interval `*/15 * * * *`, perintah `cd /home/akun/hihugym && /usr/local/bin/php bin/console schedule:run`.

`schedule:run` hanya menjalankan tugas sekali per hari (penanda `storage/framework/maintenance.last` dengan file lock). Untuk menjalankan ulang secara manual: `php bin/console schedule:run --force`.

Perintah tunggal yang tersedia: `sessions:generate`, `payments:expire`, `reminders:send`.

## 9. Pembaruan Versi

```bash
cd /var/www/hihugym
git pull
composer install --no-dev --optimize-autoloader
php bin/console migrate
php bin/console storage:check
```

Migration yang sudah berjalan tidak boleh diubah; perubahan skema selalu berupa migration baru.

## 10. Backup

| Data | Cara |
|---|---|
| Database | `mysqldump --single-transaction --routines hihugym > hihugym-YYYYMMDD.sql`, harian, simpan minimal 14 hari di lokasi terpisah |
| File upload | Salin `storage/uploads/` (bukti transfer, foto profil, gambar publik), harian |
| Konfigurasi | Simpan `.env` di password manager atau vault, bukan di repository |

Uji pemulihan backup minimal sekali sebelum go-live.

## 11. Checklist Go-Live

| No | Pemeriksaan |
|---|---|
| 1 | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` memakai `https://` |
| 2 | `SESSION_SECURE_COOKIE=true`, sertifikat HTTPS valid, HTTP diarahkan ke HTTPS |
| 3 | `php bin/console storage:check` tidak melaporkan masalah |
| 4 | `https://domain/.env`, `/composer.json`, `/storage/logs/`, `/vendor/` menghasilkan 403/404 |
| 5 | `php bin/console migrate:status` menunjukkan seluruh migration sudah berjalan |
| 6 | Akun admin dapat login; `ADMIN_SEED_PASSWORD` sudah dikosongkan dari `.env` |
| 7 | Rekening bank, paket, kelas, jadwal, dan pengaturan gym sudah berisi data sebenarnya; data contoh dinonaktifkan |
| 8 | Email uji terkirim: registrasi akun baru menerima tautan verifikasi; lupa password menerima tautan reset |
| 9 | Alur uji coba lengkap berhasil: registrasi, verifikasi, lengkapi profil, checkout, unggah bukti, approve admin, daftar sesi, batal sesi (lihat `docs/TESTING.md`) |
| 10 | Tugas berkala aktif: cron `schedule:run` atau `MAINTENANCE_PIGGYBACK=true`, dan `storage/framework/maintenance.last` berisi tanggal hari ini setelah ada kunjungan |
| 11 | Upload bukti transfer dan foto berfungsi (batas upload PHP sesuai bagian 1) |
| 12 | Header keamanan tampil di response (`Content-Security-Policy`, `Strict-Transport-Security`, `X-Content-Type-Options`) |
| 13 | Backup database dan `storage/uploads/` terjadwal dan sudah diuji pemulihannya |
| 14 | Log aplikasi (`storage/logs/app-*.log`) tidak berisi error setelah uji coba |

## 12. Pemecahan Masalah

| Gejala | Penyebab umum |
|---|---|
| Halaman 500 tanpa detail | Lihat `storage/logs/app-YYYY-MM-DD.log`; nomor referensi di halaman error sama dengan `request_id` di log |
| Semua halaman selain beranda 404 | `mod_rewrite` belum aktif atau `AllowOverride` bukan `All` (Apache), atau `try_files` belum benar (Nginx) |
| Login selalu kembali ke halaman login | `SESSION_SECURE_COOKIE=true` di situs yang belum HTTPS, atau folder `storage/framework/sessions` tidak dapat ditulis |
| Email tidak terkirim | Cek kredensial SMTP; kegagalan tercatat di log sebagai `Failed to send email.` dan notifikasi in-app tetap dibuat |
| Migration gagal dengan pesan versi database | Server database di bawah MySQL 8.0.16 / MariaDB 10.6 |
| Pengingat membership tidak terkirim | Tidak ada cron dan tidak ada kunjungan; cek `storage/framework/maintenance.last` |
