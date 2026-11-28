# CLAUDE.md — Hihu Gym Class Management System

Panduan kerja untuk agen AI dan developer di repository ini.

## Konteks Project

Aplikasi web pengelolaan kelas gym untuk **Hihu Gym** dengan dua role (Member dan Admin), dibangun dengan **PHP Native OOP + MVC tanpa framework**, MySQL, Tailwind CSS, dan JavaScript vanilla.

## Dokumen Wajib Dibaca Sebelum Bekerja

| Dokumen | Isi |
|---|---|
| `docs/PRD.md` | Fitur, business rules (kode BR-*), alur, keamanan (SEC-*) |
| `docs/DATABASE.md` | Skema, constraint, transaction, urutan lock |
| `docs/TECHNICAL-DESIGN.md` | Arsitektur, folder, routing, middleware, service, standar kode |
| `docs/IMPLEMENTATION-PLAN.md` | Milestone M0–M14, Definition of Done, skenario test |

Keputusan di dokumen tersebut sudah disetujui pemilik project. **Jangan mengubah keputusan arsitektur, business rule, atau scope tanpa persetujuan.**

## Status Milestone

| Milestone | Status |
|---|---|
| M0 Project Configuration dan Core | Selesai, menunggu persetujuan |
| M1 UI Foundation dan Error Pages | Belum dimulai |
| M2 – M14 | Belum dimulai |

Perbarui tabel ini setiap milestone selesai.

## Aturan Kerja

1. Kerjakan satu milestone sampai Definition of Done terpenuhi dan disetujui sebelum lanjut.
2. Jangan membuat fitur di luar PRD tanpa persetujuan.
3. **Tidak ada komentar** di source code (termasuk docblock). Penamaan harus menjelaskan maksud.
4. Nama class, method, variabel, kolom dalam bahasa Inggris. Dokumentasi dalam bahasa Indonesia.
5. Tidak ada emoji atau ikon bergaya Windows di UI. Ikon memakai Lucide.
6. Teks antarmuka berada di `resources/lang/id/*.php`, diakses dengan `__()`.
7. Upload bukti transfer **tidak pernah** dianggap pembayaran berhasil; membership aktif hanya setelah approve admin.
8. Member tidak boleh mengakses data member lain. Query data member selalu memakai ID user dari session.

## Arsitektur Singkat

```
Request -> public/index.php -> Kernel -> middleware global -> Router -> middleware route -> Controller -> Service -> Model -> Database
```

| Lapisan | Lokasi | Aturan |
|---|---|---|
| Core | `app/Core` | Infrastruktur buatan sendiri (container, router, session, validator, view, database) |
| Controller | `app/Controllers/{Public,Auth,Member,Admin}` | Tipis; tidak ada SQL; operasi tulis lewat Service |
| Service | `app/Services/<Domain>` | Business rule, transaction, tidak menyentuh `$_POST`/`$_SESSION` |
| Model | `app/Models` | Table gateway, mengembalikan array, `$fillable` wajib |
| Validator | `app/Validators` | Aturan per form |
| View | `resources/views` | Template PHP; semua output dinamis memakai `e()` |
| Middleware | `app/Middleware`, daftar di `bootstrap/middleware.php` | |
| Binding container | `bootstrap/providers.php` | |
| Route | `routes/web.php`, `routes/member.php`, `routes/admin.php` | Hanya GET dan POST, setiap route wajib bernama |

## Konvensi Kode

- `declare(strict_types=1);` di setiap file PHP, PSR-12.
- Kelas `final` secara default; dependency lewat constructor (autowiring container).
- Waktu selalu dari `App\Core\Support\Clock`, bukan `date()`/`new DateTime()` di logika bisnis.
- Pelanggaran business rule dilempar sebagai `App\Exceptions\BusinessRuleException` dengan kode BR dan kunci pesan.
- Error HTTP memakai exception di `App\Core\Exceptions` (`NotFoundHttpException`, dan seterusnya).
- Resource bukan milik user menghasilkan 404, bukan 403.
- Operasi multi-tabel memakai `Connection::transaction()`; efek eksternal (email) lewat `Connection::afterCommit()`.
- Field teks biasa memakai aturan validasi `plain_text` (menolak markup, bukan membersihkan).
- Password memakai aturan `password` agar tidak di-trim.
- Superglobal hanya diakses di `Request` dan `NativeSessionStore`.
- Dilarang: `eval`, `extract` pada input pengguna, `unserialize` data pengguna, `exec`/`shell_exec`, `md5`/`sha1` untuk keamanan, `rand`/`mt_rand` untuk token.

## Perintah

| Perintah | Fungsi |
|---|---|
| `composer install` | Install dependency PHP |
| `composer test` | Menjalankan seluruh test |
| `composer test:unit` / `composer test:integration` | Menjalankan satu suite |
| `php bin/console list` | Daftar perintah CLI |
| `php -S 127.0.0.1:8099 -t public public/index.php` | Server development alternatif tanpa Laragon (set `APP_URL` sesuai) |

## Testing

- PHPUnit 11; suite `Unit` dan `Integration` (`phpunit.xml`).
- Environment test memakai `SESSION_DRIVER=array`, `MAIL_MAILER=array`, dan log ke direktori temp.
- `Tests\Support\HttpTestCase` menjalankan Kernel in-process (`get`, `post`, `postWithToken`).
- `TestCase::freezeTime()` untuk skenario tanggal.
- Jalankan seluruh suite setelah setiap perubahan dan sebelum melaporkan milestone selesai.

## Catatan Sementara

- Route `/_dev/*` dan `FoundationCheckController`, view `dev/*`, `layouts/minimal`, serta `resources/lang/id/dev.php` adalah halaman uji M0 yang hanya aktif saat `APP_ENV=local`. **Hapus di akhir M1.**
