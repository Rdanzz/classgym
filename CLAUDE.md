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
| `docs/DEPLOYMENT.md` | Shared hosting, VPS Apache/Nginx, cron, backup, checklist go-live |
| `docs/TESTING.md` | Test otomatis, skenario manual end-to-end, uji konkurensi dan performa |

Keputusan di dokumen tersebut sudah disetujui pemilik project. **Jangan mengubah keputusan arsitektur, business rule, atau scope tanpa persetujuan.**

## Status Milestone

| Milestone | Status |
|---|---|
| M0 Project Configuration dan Core | Selesai, disetujui |
| M1 UI Foundation dan Error Pages | Selesai, disetujui |
| M2 Database Migration dan Seeder | Selesai, disetujui |
| M3 Autentikasi | Selesai, disetujui |
| M4 Profil dan Akun Member | Selesai, disetujui |
| M5 Admin Shell dan Master Data | Selesai, disetujui |
| M6 Jadwal dan Sesi Kelas | Selesai, disetujui |
| M7 Website Publik | Selesai, disetujui |
| M8 Checkout dan Unggah Bukti | Selesai, disetujui |
| M9 Verifikasi Pembayaran dan Membership | Selesai, disetujui |
| M10 Pendaftaran Kelas | Selesai, disetujui |
| M11 Testimoni | Selesai, disetujui |
| M12 Notifikasi, Pengingat, dan Pemeliharaan | Selesai, disetujui |
| M13 Dashboard, Laporan, dan Activity Log | Selesai, disetujui |
| M14 Final Review dan Deployment | Selesai, disetujui |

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
| `php bin/console migrate` / `migrate:rollback` / `migrate:status` | Kelola migration |
| `php bin/console migrate:fresh --seed --demo` | Reset database lokal dengan data inti dan demo (ditolak di production; `--demo` hanya local) |
| `php bin/console db:seed [--demo]` | Isi data inti (idempoten) dan data demo |
| `php bin/console schedule:run [--force]` | Tugas harian (sesi, kedaluwarsa transaksi, pengingat, pembersihan); tanpa `--force` maksimal sekali per hari |
| `php bin/console reminders:send` / `payments:expire` / `sessions:generate` | Menjalankan satu tugas secara manual |
| `php bin/console storage:check` | Cek permission storage, `.htaccess` deny-all di folder sensitif, dan pengaturan produksi (exit 1 bila ada masalah) |
| `npm install` lalu `npm run build` | Build aset: salin vendor JS, font, sprite ikon Lucide, dan Tailwind CSS |
| `npm run dev` | Tailwind watch mode saat mengerjakan view |
| `php -S 127.0.0.1:8099 -t public public/index.php` | Server development alternatif tanpa Laragon (set `APP_URL` sesuai) |

## Testing

- PHPUnit 11; suite `Unit` dan `Integration` (`phpunit.xml`).
- Environment test memakai `SESSION_DRIVER=array`, `MAIL_MAILER=array`, dan log ke direktori temp.
- `Tests\Support\HttpTestCase` menjalankan Kernel in-process (`get`, `post`, `postWithToken`).
- `TestCase::freezeTime()` untuk skenario tanggal.
- Jalankan seluruh suite setelah setiap perubahan dan sebelum melaporkan milestone selesai.
- `tests/Integration/Http/RouteAuthorizationTest.php` memeriksa seluruh route: route baru di `/admin` atau `/member` wajib memakai `auth`, `role:*`, dan `no-cache`; route publik baru harus ditambahkan ke daftar `PUBLIC_ROUTES` secara sadar. Tambahkan nilai contoh parameter baru ke `PARAMETERS`.

## Frontend

- Tailwind CSS v4, sumber di `resources/css/app.css` (design token di `@theme`). Kelas Tailwind harus ditulis utuh (tidak dirangkai) agar terdeteksi saat build.
- Komponen view di `resources/views/components`. Pakai `$this->component('nama', [...])`, atau `$this->startComponent()` / `$this->endComponent()` untuk komponen dengan slot (`card`, `form`, `table`, `modal`).
- Ikon memakai helper `icon('nama-lucide', 'kelas')`. Setelah menambah ikon baru, jalankan `npm run build`.
- Tidak boleh ada atribut `style`, elemen `<style>`, atau event handler inline (`onclick`) di view browser karena CSP. Perilaku JS lewat atribut `data-*` dan modul di `public/assets/js`. Dicek oleh `TemplateHygieneTest`.
- Pesan flash sukses/error (`$this->flash('success'|'error', ...)`) tampil sebagai modal SweetAlert2 lewat `public/assets/js/flash.js`; komponen `flash-messages` hanya merender data tersembunyi dan fallback `<noscript>`. Modal flash ditampilkan lebih dulu, baru modal form yang berisi error validasi dibuka. Error validasi per field tetap tampil di bawah input.
- Aksi berisiko: tambahkan `data-confirm="pesan"` pada form. Tombol submit dengan `data-loading` otomatis menampilkan status loading.
- Aset hasil build di `public/assets` ikut di-commit.

## Database

- Migration di `database/migrations` (satu file per tabel, SQL eksplisit, mengembalikan `Migration`). Jangan mengubah migration yang sudah dijalankan di lingkungan lain; buat migration baru.
- Seeder di `database/seeders` (namespace `Database\Seeders`), idempoten lewat `BaseSeeder::insertIfMissing()`.
- Seeder admin membaca `ADMIN_SEED_EMAIL` dan `ADMIN_SEED_PASSWORD` (minimal 12 karakter) lewat `config/seeding.php`.
- Akun demo (`DemoSeeder`, hanya local): `ayu|rizky|melati|dewi|bima|nanda@demo.hihugym.test`, password `DemoMember2026!`. `nanda` belum verifikasi email dan profilnya belum lengkap.
- Status dan role memakai enum di `app/Enums` (`label()` dari `resources/lang/id/enums.php`, `tone()` untuk warna badge).
- Test database memakai `Tests\Support\DatabaseTestCase` (schema dibuat sekali per run, setiap test di dalam transaction yang di-rollback) dan `Tests\Support\Factory`. Database test wajib bernama `*_testing`.

## Autentikasi

- `App\Services\Auth\AuthService` (singleton) menyimpan user aktif per request; ambil lewat `user()`, `id()`, `role()`, `hasVerifiedEmail()`. Di controller pakai `$this->currentUserId()`.
- Data session login di kunci `auth`: `user_id`, `role`, `auth_version`, `logged_in_at`, `last_activity_at`. `EnforceSessionLifetime` memeriksa idle timeout, absolute timeout, `auth_version`, dan status akun di setiap request.
- Mengganti password harus menaikkan `users.auth_version` (lihat `UserModel::changePassword()`) agar session lain berakhir.
- Alias middleware: `auth`, `guest`, `role:member|admin`, `verified`, `throttle:<limiter>`, `no-cache`.
- Cooldown akun: akun terdaftar memakai `users.failed_login_count` dan `users.locked_until`; email yang tidak terdaftar memakai `rate_limits`, sehingga respons keduanya identik. Blokir IP memakai `login_attempts` dan `rate_limits`.
- Email dikirim lewat `MailService` setelah commit. `MAIL_MAILER=log` menulis email ke `storage/logs/mail-YYYY-MM-DD.log` (dipakai di local), `array` untuk test, `smtp` untuk production.
- Test autentikasi ada di `tests/Integration/Auth`, dengan `AuthTestCase` (helper `createMember`, `createAdmin`, `login`, `mailer`, `linkTokenFromLastMail`).

## File Upload

- Semua upload lewat `App\Services\Storage\FileUploadService::store($file, $type, $field)`. Jenis upload dan batasnya di `config/storage.php` (`uploads.<type>`).
- Service memvalidasi ukuran, ekstensi, dan MIME asli (`finfo`), me-re-encode gambar dengan GD (metadata EXIF terhapus, gambar besar diperkecil sesuai `max_output_dimension`), memeriksa PDF, lalu menyimpan dengan nama acak di `storage/uploads/<visibility>/<directory>/YYYY/MM/`. Kegagalan dilempar sebagai `ValidationException` pada field form.
- Database hanya menyimpan path relatif. Ubah path menjadi absolut lewat `StoragePathResolver`. File privat disajikan dengan `FileResponse` dari controller setelah cek kepemilikan.
- Hapus file lama setelah commit (`Connection::afterCommit`), dan hapus file baru kalau transaction gagal (contoh: `ProfileService::updatePhoto`).
- Di test, ganti `StoragePathResolver` dengan direktori temp (lihat `ProfilePhotoTest`).

## Profil Member

- `ProfileService` mengelola data profil. `profile_completed_at` diisi otomatis saat empat field wajib checkout lengkap (tanggal lahir, alamat, nama dan nomor kontak darurat).
- Middleware `profile.complete` mengarahkan member ke halaman lengkapi profil, lalu kembali ke halaman semula. Dipakai pada route checkout (M8).
- Ganti password memanggil `AuthService::login()` ulang agar session saat ini tetap valid setelah `auth_version` naik.
- Ganti email memakai token verifikasi dengan email baru. Email baru baru aktif setelah tautan dibuka (`EmailVerificationService::verify()`).

## Admin dan Master Data

- Route CRUD admin didaftarkan dengan `$router->resource('/path', Controller::class, 'admin.nama')`, yang membuat route `index`, `create`, `store`, `edit`, `update`, `toggle`, dan `destroy`.
- Service master data (`app/Services/MasterData`) mewarisi `MasterDataService`, yang menangani toggle aktif, hapus dengan cek referensi (BR-MST-01), unggah gambar publik, slug unik, dan activity log. Controller mewarisi `MasterDataController`.
- Daftar tabel yang mereferensikan setiap entitas ada di method `references()` pada service-nya. Perbarui saat tabel baru mereferensikan data master.
- Data tidak ditemukan dilempar sebagai `App\Exceptions\RecordNotFoundException` dan dirender sebagai 404.
- Pengaturan gym hanya menerima key di `GymSettingService::FIELD_RULES` (nama field form memakai `_` sebagai pengganti `.`). Key `system.*` tidak dapat diubah admin.
- Gambar publik disajikan lewat `route('media.public')` atau helper `media_url($path)`.
- Helper `icon()` harus dipanggil dengan nama ikon literal, misalnya `icon('eye')`. Nama ikon dari ternary atau variabel tidak terdeteksi saat build sprite.
- Test admin ada di `tests/Integration/Admin` dengan `AdminTestCase` (login admin dan storage temp).

## Jadwal dan Sesi

- `class_schedules` adalah pola mingguan; `class_sessions` adalah sesi per tanggal yang dibuat `ClassSessionGenerator` untuk hari ini sampai 7 hari ke depan (`config/classes.php`). Pembuatan sesi idempoten (`INSERT IGNORE` pada unique `schedule_id` + `session_date`).
- `ClassSessionGenerator::ensureFresh()` menjalankan pembuatan sesi maksimal sekali per jam (penanda `system.sessions_generated_at`). Panggil di halaman yang menampilkan jadwal. CLI: `php bin/console sessions:generate`.
- Mengubah, menonaktifkan, atau menghapus jadwal hanya menghapus/membuat ulang sesi **yang belum memiliki baris pendaftaran**. Sesi yang sudah memiliki pendaftar tidak pernah diubah otomatis (BR-CLS-07).
- Status `completed` tidak disimpan: sesi dianggap selesai bila `status = scheduled` dan `ends_at` sudah lewat (`ClassSessionService::isCompleted()`). Sesi selesai atau dibatalkan tidak dapat diubah.
- Membatalkan sesi mengubah semua pendaftaran aktif menjadi `cancelled_by_gym`, mengirim notifikasi in-app dan email, dan mengosongkan `registered_count`.
- Notifikasi in-app dibuat lewat `App\Services\Notification\NotificationService::notify()`; email opsional dikirim setelah commit. Gunakan `dedupe_key` untuk notifikasi yang tidak boleh ganda.
- Di test admin yang memakai waktu beku, override `frozenAt()` pada `AdminTestCase` agar waktu dibekukan sebelum login (lihat `ScheduleAndSessionTest`).

## Website Publik

- Query halaman publik ada di `App\Models\PublicCatalogModel` (read model, hanya data aktif). Penyusunan data tampilan di `PublicSiteService` (profil gym dari pengaturan, harga per kategori) dan `PopularClassService` (BR-PUB-02: minimal 4 kelas, maksimal 6, 30 hari terakhir).
- Helper `gym_profile()` dipakai navbar dan footer publik untuk nama, logo, kontak, jam operasional, dan media sosial.
- Halaman About, Instructors, Pricing, dan Contact ditangani `PageController`; katalog dan detail kelas oleh `ClassCatalogController`; jadwal oleh `ScheduleController`.
- Tombol Join Class (`classes.join`) memakai middleware `auth`, `role:member`, `verified`, `profile.complete`, lalu mengarahkan ke harga kategori (belum punya membership) atau jadwal kategori (sudah punya).
- Iframe Google Maps hanya dirender bila URL diawali `https://www.google.com/maps/embed` (dicek saat simpan dan saat render).

## Checkout dan Pembayaran

- `CheckoutService::checkout()` menyalin harga, durasi, dan data rekening ke `payments` (BR-PAY-03), membuat invoice acak lewat `InvoiceNumberGenerator` (`HG-YYYYMM-XXXXXX`), dan mengirim instruksi pembayaran in-app serta email setelah commit.
- Satu transaksi berjalan per kategori dicek di service dan dijaga unique `(user_id, category_id, running_marker)`; pelanggaran unique saat request bersamaan diubah menjadi `BusinessRuleException` BR-PAY-05.
- `PaymentProofService` menangani unggah bukti (maksimal 3, status menjadi `pending`, `upload_deadline_at` dikosongkan), pembatalan (hanya `awaiting_upload` dan `rejected`), dan penyajian file bukti setelah cek kepemilikan. File disimpan dulu, lalu dihapus bila transaction gagal.
- `PaymentExpiryService` mengubah transaksi `awaiting_upload` atau `rejected` yang lewat `upload_deadline_at` menjadi `expired`. Dijalankan saat member membuka halaman membership atau pembayaran, sebelum checkout atau unggah, dan lewat CLI `php bin/console payments:expire`.
- Route pembayaran memakai invoice (`{invoice:[A-Z0-9-]+}`), dan query selalu menyertakan `user_id` dari session; invoice milik member lain menghasilkan 404.
- Test alur pembayaran ada di `tests/Integration/Member/PaymentFlowTest.php`.

## Verifikasi Pembayaran dan Membership

- `PaymentVerificationService::approve()` mengunci `payments` lalu `memberships`, menghitung periode lewat `MembershipPeriodCalculator` (BR-MEM-08 sampai BR-MEM-10, BR-PAY-17), membuat atau memperbarui membership, menyimpan periode, dan mengirim notifikasi dalam satu transaction. Approve kedua ditolak karena status sudah bukan `pending`.
- `reject()` mewajibkan alasan; penolakan unggahan ketiga menjadi `rejected_final`, selain itu `rejected` dengan `upload_deadline_at` = waktu tolak + 24 jam (BR-PAY-13 dijalankan `PaymentExpiryService`).
- Status membership tidak disimpan. Pakai `MembershipService::statusOf()` (enum `MembershipStatus`): `suspended` bila `suspended_at` terisi, `active` bila ada periode yang mencakup hari ini, selain itu `expired`. Akses selalu dicek terhadap `membership_periods`.
- Admin tidak dapat mengubah tanggal membership; hanya approve pembayaran yang menambah periode (BR-MEM-16).
- Suspend membership dan nonaktifkan member membatalkan pendaftaran sesi mendatang lewat `RegistrationCancellationService::cancelFutureByGym()` (harus dipanggil di dalam transaction; mengunci `class_sessions` dan mengurangi `registered_count`).
- Nonaktifkan member menaikkan `auth_version` sehingga session aktif berakhir. Membuka detail member yang memiliki catatan kesehatan dicatat sebagai `member.health_notes_viewed`.
- Email pemberitahuan umum memakai template `emails/notice` (`heading`, `body`, `reason` opsional, `url`, `actionLabel`).
- Modal yang berisi field dengan error validasi terbuka otomatis setelah reload (`public/assets/js/app.js`).
- Test: `tests/Unit/Services/MembershipPeriodCalculatorTest.php`, `tests/Integration/Admin/PaymentVerificationTest.php`, `tests/Integration/Admin/MembershipAndMemberAdminTest.php`.

## Pendaftaran Kelas

- `RegistrationEligibilityChecker::reason()` (tanpa akses database) mengembalikan kode alasan sesi tidak dapat didaftar atau `null`. Kode dan aturan BR ada di konstanta `RULES`; teksnya di `registrations.reasons.*`. Konstanta jendela waktu: `OPEN_DAYS_AHEAD` (7 hari), `CLOSE_MINUTES_BEFORE` (60 menit), `CANCEL_HOURS_BEFORE` (12 jam).
- `ClassRegistrationService::register()` mengunci `users` (mencegah bentrok dari request bersamaan member yang sama) lalu `class_sessions` (kapasitas), memeriksa ulang kelayakan di dalam lock, menyimpan pendaftaran dengan `membership_id` kategori, dan menaikkan `registered_count`. Pelanggaran unique diubah menjadi alasan `already_registered`.
- `cancel()` mengunci `class_sessions` lalu pendaftaran milik user dari session; pendaftaran milik member lain menghasilkan 404.
- Status Selesai tidak disimpan: `ClassRegistrationService::displayStatus()` mengembalikan `completed` untuk pendaftaran `registered` yang sesinya sudah berakhir; `statusTone()` untuk warna badge.
- Jadwal member (`member.schedule`) hanya menampilkan kategori yang dimiliki member, mendukung filter `category`, `class`, dan `date`. Join Class mengarah ke `member.schedule?class=<slug>`.
- Uji konkurensi nyata (beberapa proses PHP paralel) tidak dapat dijalankan di PHPUnit karena setiap test memakai satu transaction; dijalankan manual saat M10 (5 member merebut 1 slot hanya menghasilkan 1 pendaftaran; 2 sesi bentrok dari member yang sama hanya 1 yang tersimpan).
- Test: `tests/Unit/Services/RegistrationEligibilityCheckerTest.php`, `tests/Integration/Member/ClassRegistrationTest.php`.

## Testimoni

- `TestimonialService` (`app/Services/Content`): `canWrite()` mensyaratkan minimal satu pembayaran `approved` (BR-TST-01); `save()` membuat atau mengubah satu-satunya testimoni member (unique `user_id`) dan setiap perubahan mengembalikan status ke `pending`, mencabut featured, serta mengosongkan data review.
- Moderasi admin hanya untuk testimoni `pending` (approve atau reject dengan alasan); featured hanya untuk testimoni `approved`. Member menerima notifikasi in-app saja (N-13).
- Homepage memakai `PublicCatalogModel::featuredTestimonials()` (approved, featured, akun aktif) dan menampilkan nama depan saja.
- Foto profil privat hanya disajikan publik lewat `route('media.testimonial', ['testimonialId' => ...])`, dan hanya bila testimoni `approved` dan akun aktif.
- Hanya modal pertama yang berisi field error yang terbuka otomatis (beberapa modal di satu halaman dapat memakai nama field yang sama).
- Test: `tests/Integration/Member/TestimonialTest.php`.

## Notifikasi dan Pemeliharaan

- Kanal setiap notifikasi mengikuti PRD Bagian 12 (N-01 sampai N-14). Contoh: N-07 kedaluwarsa, N-12 ganti instruktur, dan N-13 testimoni hanya in-app; jangan menambah email tanpa persetujuan.
- Pusat notifikasi member: `member.notifications` (filter `unread`), `member.notifications.read` (menandai lalu mengarahkan hanya ke `link_path` internal), `member.notifications.read-all`. Jumlah belum dibaca dibagikan ke view sebagai `unreadNotifications` oleh `ShareViewData`.
- `MembershipReminderService::sendDue()` mengirim H-7 (sisa 2 sampai 7 hari) dan H-1 (sisa 0 sampai 1 hari) berdasarkan `memberships.ends_on`. Pengiriman diklaim secara atomik dengan `UPDATE ... reminder_h7_sent_for/reminder_h1_sent_for`, sehingga tepat sekali per tanggal berakhir; perpanjangan memindahkan `ends_on` sehingga pengingat lama tidak terkirim dan tanggal baru mendapat pengingat sendiri.
- `MaintenanceRunner::runIfDue()` menjalankan tugas harian maksimal sekali per hari (penanda `storage/framework/maintenance.last`, lock `flock` di `maintenance.lock` lewat `MaintenanceState`). Kegagalan satu tugas dicatat di log dan tidak menghentikan tugas lain.
- Middleware global `RunPiggybackMaintenance` (aktif bila `MAINTENANCE_PIGGYBACK=true`) menaruh tugas ke `App\Core\Http\TerminationQueue`, yang dijalankan `Application` setelah response dikirim (`fastcgi_finish_request` bila tersedia). Bila memakai cron, set `MAINTENANCE_PIGGYBACK=false` dan jalankan `schedule:run` setiap 15 menit.
- Retensi pembersihan diatur di `config/maintenance.php` (token, `login_attempts` 90 hari, `rate_limits`, file log 30 hari).
- Di test, ganti `MaintenanceState` dengan direktori temp dan ubah `maintenance.piggyback` lewat `Config::set()` (lihat `tests/Integration/System/MaintenanceTest.php`).

## Dashboard, Laporan, dan Activity Log

- Dashboard admin dari `AdminDashboardService`, dashboard member dari `MemberDashboardService` (aktivitas terbaru hanya dari `activity_logs` milik member sendiri dengan daftar aksi tertentu).
- Laporan di `app/Services/Report`: `RevenueReportService` (Kas Diterima berdasarkan `payments.approved_at`; Pendapatan Per Periode berdasarkan `membership_periods.starts_on`), `MemberReportService`, `RegistrationReportService`. Total keduanya untuk seluruh rentang selalu sama (`allTimeTotals()`).
- `ReportFilter::fromInput()` memvalidasi tanggal (`Y-m-d`), menukar rentang terbalik, membatasi maksimal 24 bulan, default 6 bulan terakhir.
- Export lewat `admin.reports.export` (`?format=csv|pdf`) dan dicatat sebagai `report.exported`. `CsvExporter` menulis BOM UTF-8 dan memberi prefix `'` pada teks berawalan `=`, `+`, `-`, `@`, tab, atau carriage return. `PdfExporter` membungkus Dompdf dengan remote, PHP, dan JavaScript nonaktif, font DejaVu bawaan Dompdf, cache di `storage/framework/dompdf`.
- Grafik memakai komponen `chart` (atribut `data-chart` berisi JSON) dan `public/assets/js/charts.js`. Halaman yang memakai grafik menambahkan `$this->component('chart-scripts')` di section `scripts` layout admin.
- Activity log admin (`admin.activity-logs.index`) hanya baca, dengan filter pelaku, peran, aksi, dan tanggal.
- Test: `tests/Integration/Admin/ReportTest.php`, `tests/Integration/Member/MemberDashboardTest.php`, `tests/Unit/Services/ReportHelpersTest.php`.

## Catatan Sementara

- Navigasi publik, `member-nav`, dan `admin-sidebar` sudah memakai route bernama untuk semua halaman.
- `DemoSeeder` membuat riwayat kelas 14 hari terakhir (hanya pada tanggal yang tercakup periode membership, sebagian dibatalkan member) dan satu pendaftaran mendatang untuk `ayu`.
