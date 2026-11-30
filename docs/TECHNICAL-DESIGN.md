# Technical Design — Hihu Gym Class Management System

| Atribut | Nilai |
|---|---|
| Versi Dokumen | 1.0 (Draft untuk persetujuan) |
| Tanggal | 28 November 2026 |
| Status | Menunggu persetujuan |
| Fase | PHASE 4 — Technical Design |
| Referensi | `docs/PRD.md` 1.0, `docs/DATABASE.md` 1.0 |

---

## Daftar Isi

1. [Prinsip Arsitektur](#1-prinsip-arsitektur)
2. [Stack dan Dependency](#2-stack-dan-dependency)
3. [Struktur Folder](#3-struktur-folder)
4. [Siklus Request](#4-siklus-request)
5. [Core Framework](#5-core-framework)
6. [Routing](#6-routing)
7. [Middleware](#7-middleware)
8. [Controller](#8-controller)
9. [Service](#9-service)
10. [Model dan Akses Database](#10-model-dan-akses-database)
11. [Validasi](#11-validasi)
12. [View, Layout, dan Komponen](#12-view-layout-dan-komponen)
13. [Helper](#13-helper)
14. [Konfigurasi dan Environment](#14-konfigurasi-dan-environment)
15. [Standar Keamanan](#15-standar-keamanan)
16. [Error Handling dan Logging](#16-error-handling-dan-logging)
17. [File Storage](#17-file-storage)
18. [Email dan PDF](#18-email-dan-pdf)
19. [Proses Berbasis Waktu](#19-proses-berbasis-waktu)
20. [CLI, Migration, dan Seeder](#20-cli-migration-dan-seeder)
21. [Frontend Assets](#21-frontend-assets)
22. [Testing](#22-testing)
23. [Deployment](#23-deployment)
24. [Standar Kode](#24-standar-kode)
25. [Daftar Route](#25-daftar-route)
26. [Keputusan Teknis yang Perlu Disetujui](#26-keputusan-teknis-yang-perlu-disetujui)

---

## 1. Prinsip Arsitektur

| Prinsip | Penerapan |
|---|---|
| MVC dengan Service Layer | Controller tipis; business rule berada di Service; Model hanya akses data |
| Single entry point | Seluruh request HTTP masuk melalui `public/index.php` |
| Dependency Injection | Container sederhana dengan autowiring constructor; tidak ada static facade untuk logika bisnis |
| Secure by default | Escape output otomatis di helper view, CSRF wajib pada POST, middleware auth pada grup route |
| Fail closed | Akses yang tidak dapat diverifikasi ditolak; resource tanpa ownership menghasilkan 404 |
| Waktu dapat diuji | Seluruh logika tanggal memakai `Clock`, bukan `date()` atau `new DateTime()` langsung |
| Tanpa framework | Core ditulis sendiri; library Composer hanya untuk kebutuhan spesifik (env, email, PDF, testing) |

### 1.1 Lapisan dan Arah Dependensi

```mermaid
flowchart LR
    R[Router] --> M[Middleware]
    M --> C[Controller]
    C --> V[Validator]
    C --> S[Service]
    C --> W[View]
    S --> MD[Model]
    S --> S2[Service lain]
    MD --> DB[(Database)]
```

| Lapisan | Boleh Memanggil | Tidak Boleh |
|---|---|---|
| Controller | Validator, Service, View, Response | Query SQL langsung, Model untuk operasi tulis |
| Service | Model, Service lain, Clock, Logger | `$_POST`, `$_SESSION`, echo HTML |
| Model | Database | Service, Session, Request |
| View | Helper view | Model, Service, query |

Controller boleh memanggil Model secara langsung **hanya untuk operasi baca sederhana** (misalnya menampilkan daftar kategori). Semua operasi tulis dan semua yang melibatkan business rule melalui Service.

---

## 2. Stack dan Dependency

### 2.1 Runtime

| Komponen | Versi |
|---|---|
| PHP | 8.2 atau lebih baru |
| Ekstensi PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `gd` (dengan dukungan JPEG, PNG, WEBP), `openssl`, `json`, `intl` |
| Database | MySQL 8.0+ atau MariaDB 10.6+ |
| Web server | Apache 2.4 (`mod_rewrite`) atau Nginx |
| Development | Laragon (Windows) |
| Build frontend | Node.js 20+ (hanya development dan build) |

### 2.2 Dependency Composer

| Paket | Jenis | Kegunaan |
|---|---|---|
| `vlucas/phpdotenv` | Produksi | Membaca `.env` |
| `phpmailer/phpmailer` | Produksi | Pengiriman email SMTP |
| `dompdf/dompdf` | Produksi | Export laporan PDF |
| `phpunit/phpunit` | Development | Unit dan integration test |

### 2.3 Dependency npm (Development)

| Paket | Kegunaan |
|---|---|
| `tailwindcss`, `@tailwindcss/cli` | Build CSS |
| `sweetalert2` | Dialog konfirmasi dan toast |
| `chart.js` | Grafik dashboard dan laporan |
| `lucide` | Ikon SVG |
| `@fontsource/plus-jakarta-sans`, `@fontsource/inter` | Font self-hosted |

Library JavaScript dan font **tidak dimuat dari CDN**. File distribusinya disalin ke `public/assets/vendor` saat build agar Content Security Policy tetap ketat dan tidak ada data pengunjung yang terkirim ke pihak ketiga.

---

## 3. Struktur Folder

```
gymclass/
├── app/
│   ├── Console/
│   │   ├── Commands/
│   │   └── ConsoleKernel.php
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Auth/
│   │   ├── Member/
│   │   ├── Public/
│   │   └── Controller.php
│   ├── Core/
│   │   ├── Database/
│   │   ├── Exceptions/
│   │   ├── Http/
│   │   ├── Routing/
│   │   ├── Security/
│   │   ├── Session/
│   │   ├── Support/
│   │   ├── Validation/
│   │   ├── View/
│   │   ├── Application.php
│   │   └── Container.php
│   ├── Enums/
│   ├── Exceptions/
│   ├── Helpers/
│   ├── Middleware/
│   ├── Models/
│   ├── Services/
│   │   ├── Auth/
│   │   ├── Classes/
│   │   ├── Content/
│   │   ├── Membership/
│   │   ├── Notification/
│   │   ├── Payment/
│   │   ├── Report/
│   │   ├── Storage/
│   │   └── System/
│   └── Validators/
│       ├── Admin/
│       ├── Auth/
│       └── Member/
├── bin/
│   └── console
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
│   ├── app.php
│   ├── database.php
│   ├── mail.php
│   ├── security.php
│   ├── session.php
│   └── storage.php
├── database/
│   ├── migrations/
│   └── seeders/
├── docs/
├── public/
│   ├── assets/
│   │   ├── css/
│   │   ├── fonts/
│   │   ├── images/
│   │   ├── js/
│   │   └── vendor/
│   ├── .htaccess
│   ├── favicon.ico
│   ├── index.php
│   └── robots.txt
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── lang/
│   │   └── id/
│   └── views/
│       ├── admin/
│       ├── auth/
│       ├── components/
│       ├── emails/
│       ├── errors/
│       ├── layouts/
│       ├── member/
│       ├── pdf/
│       └── public/
├── routes/
│   ├── admin.php
│   ├── member.php
│   └── web.php
├── storage/
│   ├── framework/
│   ├── logs/
│   └── uploads/
│       ├── private/
│       │   ├── payment-proofs/
│       │   └── profile-photos/
│       └── public/
│           ├── categories/
│           ├── classes/
│           ├── gym/
│           └── instructors/
├── tests/
│   ├── Integration/
│   ├── Support/
│   ├── Unit/
│   └── bootstrap.php
├── .env
├── .env.example
├── .env.testing.example
├── .gitignore
├── .htaccess
├── CLAUDE.md
├── README.md
├── composer.json
├── package.json
└── phpunit.xml
```

### 3.1 Penjelasan Folder

| Folder | Isi |
|---|---|
| `app/Core` | Kode infrastruktur yang setara dengan "framework": container, router, request/response, session, database, view, validasi, exception handler |
| `app/Controllers` | Controller per area: `Public`, `Auth`, `Member`, `Admin` |
| `app/Services` | Business logic per domain |
| `app/Models` | Table gateway per tabel |
| `app/Middleware` | Middleware aplikasi |
| `app/Validators` | Aturan validasi per form |
| `app/Enums` | Backed enum untuk status dan role (`PaymentStatus`, `UserRole`, dan lainnya) |
| `app/Exceptions` | Exception domain (`BusinessRuleException` dan turunannya) |
| `app/Helpers` | Fungsi global tipis untuk view dan utilitas |
| `app/Console` | Perintah CLI |
| `bootstrap` | Pembuatan `Application`, registrasi binding container |
| `config` | Konfigurasi yang membaca nilai `.env` |
| `database` | Migration dan seeder |
| `resources/views` | Template PHP |
| `resources/lang/id` | File teks antarmuka |
| `resources/css` | Sumber Tailwind |
| `routes` | Definisi route |
| `storage` | Log, cache framework, upload; tidak dapat diakses langsung dari browser |
| `public` | Satu-satunya direktori yang terekspos ke web |
| `tests` | PHPUnit |

Perbedaan dari struktur di brief: penambahan `app/Enums`, `app/Exceptions`, `app/Console`, `bootstrap`, `bin`, `resources/lang`, `resources/css`, dan `tests`. Folder `storage/cache` digantikan `storage/framework` yang menampung file lock dan cache internal.

---

## 4. Siklus Request

```mermaid
sequenceDiagram
    participant B as Browser
    participant I as public/index.php
    participant A as Application
    participant R as Router
    participant M as Middleware Pipeline
    participant C as Controller
    participant S as Service
    participant V as View
    participant H as ExceptionHandler

    B->>I: HTTP Request
    I->>A: bootstrap/app.php
    A->>A: Load .env, config, container, error handler
    A->>R: dispatch(Request)
    R->>R: Cocokkan method dan path
    R->>M: Global + route middleware
    M->>C: Request lolos
    C->>S: Panggil business logic
    S-->>C: Hasil atau BusinessRuleException
    C->>V: Render view
    V-->>C: HTML
    C-->>M: Response
    M-->>A: Response + security headers
    A-->>B: Kirim response
    Note over A,H: Exception di titik mana pun ditangkap ExceptionHandler dan diubah menjadi Response error
```

### 4.1 Urutan Middleware Global

1. `SecurityHeaders`
2. `StartSession`
3. `EnforceSessionLifetime`
4. `ShareViewData` (user saat ini, flash message, CSRF token, jumlah notifikasi)
5. `VerifyCsrfToken`
6. `RunPiggybackMaintenance` (lihat Bagian 19)

Middleware route dijalankan setelah middleware global.

---

## 5. Core Framework

### 5.1 Komponen

| Kelas | Tanggung Jawab |
|---|---|
| `Application` | Memuat env dan config, membuat container, mendaftarkan error handler, menjalankan kernel HTTP |
| `Container` | Registrasi `bind`, `singleton`, `instance`; autowiring constructor dengan Reflection |
| `Http\Request` | Abstraksi immutable atas superglobal: method, path, query, input, file, header, IP klien, atribut route |
| `Http\Response` | Status, header, body |
| `Http\RedirectResponse` | Redirect dengan flash data, `back()` dengan old input dan error |
| `Http\JsonResponse` | Response JSON untuk endpoint AJAX |
| `Http\FileResponse` | Streaming file privat dengan header aman |
| `Http\UploadedFile` | Pembungkus `$_FILES` dengan informasi error upload |
| `Http\Kernel` | Menjalankan middleware pipeline dan router |
| `Routing\Router` | Registrasi route, grup, nama route, dispatch |
| `Routing\Route` | Method, pola path, handler, middleware, nama |
| `Routing\UrlGenerator` | Membuat URL dari nama route |
| `Session\SessionManager` | Konfigurasi dan siklus hidup session native PHP |
| `Session\FlashBag` | Flash message, old input, error validasi |
| `Database\Connection` | Pembungkus PDO: query, transaction, retry deadlock |
| `Database\QueryBuilder` | Builder sederhana untuk SELECT/INSERT/UPDATE dengan binding parameter |
| `Database\Migrator` | Menjalankan migration |
| `View\ViewRenderer` | Render template, layout, section, komponen |
| `Validation\Validator` | Mesin validasi berbasis aturan |
| `Security\CsrfTokenManager` | Pembuatan dan verifikasi CSRF token |
| `Security\ContentSecurityPolicy` | Pembuatan nonce dan header CSP |
| `Support\Clock` | Interface waktu; `SystemClock` untuk produksi, `FrozenClock` untuk test |
| `Support\Config` | Akses konfigurasi dengan notasi titik |
| `Support\Logger` | Logger file harian |
| `Support\Translator` | Teks antarmuka dari `resources/lang/id` |
| `Exceptions\ExceptionHandler` | Mengubah exception menjadi response dan mencatat log |
| `Exceptions\HttpException` | Basis exception HTTP dengan turunan per status code |

### 5.2 Exception HTTP

| Kelas | Status |
|---|---|
| `UnauthorizedHttpException` | 401 |
| `ForbiddenHttpException` | 403 |
| `NotFoundHttpException` | 404 |
| `MethodNotAllowedHttpException` | 405 (ditampilkan dengan halaman 404) |
| `TokenMismatchException` | 419 |
| `ValidationException` | 422 |
| `TooManyRequestsHttpException` | 429 (membawa sisa detik) |

### 5.3 Exception Domain

`BusinessRuleException` dilempar Service ketika business rule dilanggar, dengan kode aturan (misalnya `BR-REG-07`) dan kunci pesan. Controller tidak menangkapnya secara manual; `ExceptionHandler` mengubahnya menjadi redirect kembali dengan flash error (form biasa) atau response 422 (AJAX).

Turunan yang dipakai: `SessionFullException`, `MembershipRequiredException`, `RegistrationWindowClosedException`, `ScheduleConflictException`, `RunningPaymentExistsException`, `UploadLimitReachedException`, `InvalidPaymentStateException`.

---

## 6. Routing

### 6.1 Definisi

Route didefinisikan di `routes/*.php` dengan API berikut:

```php
$router->get('/classes/{slug}', [ClassCatalogController::class, 'show'])->name('classes.show');

$router->group(['prefix' => '/member', 'middleware' => ['auth', 'role:member']], function (Router $router): void {
    $router->get('/payments/{invoice}', [PaymentController::class, 'show'])->name('member.payments.show');
    $router->post('/payments/{invoice}/proofs', [PaymentProofController::class, 'store'])
        ->middleware(['verified', 'throttle:upload'])
        ->name('member.payments.proofs.store');
});
```

### 6.2 Ketentuan

| Aspek | Ketentuan |
|---|---|
| Method | Hanya `GET` untuk membaca dan `POST` untuk mengubah state (SEC-INP-06); tidak memakai method spoofing |
| Penamaan path aksi | `POST /resource`, `POST /resource/{id}/update`, `POST /resource/{id}/delete`, `POST /resource/{id}/<aksi>` |
| Parameter | Pola dengan constraint, contoh `{id:\d+}`, `{slug:[a-z0-9-]+}`, `{invoice:HG-\d{6}-[A-Z0-9]{6}}` |
| Nama route | Wajib untuk semua route; view dan redirect memakai `route('nama')`, bukan path literal |
| Trailing slash | Dinormalisasi; `/classes/` diarahkan permanen ke `/classes` |
| 404 dan 405 | Path tidak cocok menghasilkan 404; path cocok dengan method salah juga ditampilkan sebagai 404 |
| File route | `web.php` (publik dan auth), `member.php`, `admin.php` |

### 6.3 Resolusi Parameter

Router menyuntikkan `Request` dan parameter route ke method controller berdasarkan nama parameter. Parameter route selalu berupa string; konversi dan pengecekan keberadaan data dilakukan controller atau Service, bukan otomatis oleh router, agar pengecekan ownership tidak terlewat.

---

## 7. Middleware

| Alias | Kelas | Fungsi |
|---|---|---|
| (global) | `SecurityHeaders` | Menambahkan security headers dan CSP dengan nonce per request |
| (global) | `StartSession` | Memulai session dengan konfigurasi aman |
| (global) | `EnforceSessionLifetime` | Idle timeout per role, absolute timeout, validasi `auth_version`, status akun aktif |
| (global) | `ShareViewData` | Data bersama untuk view |
| (global) | `VerifyCsrfToken` | Verifikasi token pada semua POST |
| (global) | `RunPiggybackMaintenance` | Pemeliharaan berkala tanpa cron |
| `auth` | `Authenticate` | Mewajibkan login; request halaman diarahkan ke login dengan `intended URL`, request AJAX menghasilkan 401 |
| `guest` | `RedirectIfAuthenticated` | Halaman login dan register untuk pengguna yang belum login |
| `role:admin`, `role:member` | `RequireRole` | Menolak role yang tidak sesuai dengan 403 |
| `verified` | `EnsureEmailVerified` | Mengunci checkout dan pendaftaran kelas sampai email terverifikasi (BR-PAY-04, BR-REG-02) |
| `profile.complete` | `EnsureProfileComplete` | Mengarahkan ke halaman lengkapi profil sebelum checkout (BR-ACC-02) |
| `throttle:<limiter>` | `ThrottleRequests` | Rate limit per IP sesuai konfigurasi limiter |
| `no-cache` | `PreventCaching` | Header `Cache-Control: no-store` untuk halaman berisi data pribadi |

### 7.1 Konfigurasi Limiter

| Limiter | Batas | Dipakai di |
|---|---|---|
| `login` | Ditangani `LoginThrottleService` (per akun dan per IP) | Login |
| `register` | 5 per 15 menit per IP | Registrasi |
| `password-reset` | 5 per 15 menit per IP | Forgot password |
| `verification` | 5 per 15 menit per IP | Kirim ulang verifikasi |
| `upload` | 20 per 15 menit per user | Unggah bukti, foto |

Seluruh grup route member dan admin memakai `no-cache`.

---

## 8. Controller

### 8.1 Basis Controller

`Controller` menyediakan method protected: `view()`, `redirect()`, `redirectToRoute()`, `back()`, `json()`, `validate()`, dan `currentUserId()`.

### 8.2 Daftar Controller

| Area | Controller |
|---|---|
| Public | `HomeController`, `AboutController`, `ClassCatalogController`, `ScheduleController`, `InstructorController`, `PricingController`, `ContactController`, `MediaController` |
| Auth | `LoginController`, `RegisterController`, `LogoutController`, `EmailVerificationController`, `ForgotPasswordController`, `ResetPasswordController` |
| Member | `DashboardController`, `ProfileController`, `PasswordController`, `EmailChangeController`, `MembershipController`, `CheckoutController`, `PaymentController`, `PaymentProofController`, `ClassRegistrationController`, `MemberScheduleController`, `TestimonialController`, `NotificationController` |
| Admin | `DashboardController`, `PaymentController`, `PaymentProofFileController`, `MembershipController`, `MemberController`, `ClassCategoryController`, `GymClassController`, `ClassScheduleController`, `ClassSessionController`, `InstructorController`, `MembershipPlanController`, `BankAccountController`, `TestimonialController`, `AdminUserController`, `GymSettingController`, `ReportController`, `ActivityLogController` |

### 8.3 Pola Ownership di Controller Member

Controller member tidak pernah mengambil data dengan ID dari URL saja. Pengambilan selalu menyertakan ID user dari session:

```php
$payment = $this->payments->findForUserByInvoice($this->currentUserId(), $invoice)
    ?? throw new NotFoundHttpException();
```

---

## 9. Service

### 9.1 Daftar Service

| Domain | Service | Tanggung Jawab |
|---|---|---|
| Auth | `AuthService` | Login, logout, regenerasi session, penyimpanan identitas di session |
| Auth | `LoginThrottleService` | Cooldown per akun dan blokir per IP |
| Auth | `RegistrationService` | Registrasi member dan profil awal |
| Auth | `EmailVerificationService` | Pembuatan, pengiriman, dan verifikasi token; perubahan email |
| Auth | `PasswordResetService` | Token reset dan penggantian password |
| Auth | `PasswordService` | Ubah password dan invalidasi session lain |
| Auth | `TokenGenerator` | Token acak dan hash SHA-256 |
| System | `RateLimiter` | Fixed window per kunci |
| System | `ActivityLogger` | Pencatatan activity log |
| System | `MaintenanceRunner` | Menjalankan tugas berkala (Bagian 19) |
| Content | `GymSettingService` | Baca dan tulis pengaturan dengan allowlist key |
| Content | `TestimonialService` | Penulisan dan moderasi testimoni |
| Content | `PopularClassService` | Perhitungan Popular Classes |
| Classes | `ClassCatalogService` | CRUD kategori dan kelas dengan aturan nonaktif/hapus |
| Classes | `ScheduleService` | CRUD pola jadwal dan sinkronisasi sesi tanpa pendaftar |
| Classes | `ClassSessionGenerator` | Pembuatan sesi idempoten untuk 7 hari ke depan |
| Classes | `ClassSessionService` | Ganti instruktur, override kapasitas, batalkan sesi |
| Classes | `ClassRegistrationService` | Pendaftaran dan pembatalan dengan seluruh validasi BR-REG |
| Classes | `RegistrationEligibilityChecker` | Menghasilkan alasan sesi tidak dapat didaftar untuk ditampilkan di UI |
| Membership | `MembershipService` | Status, akses pada tanggal tertentu, suspend, reactivate |
| Membership | `MembershipPeriodCalculator` | Perhitungan tanggal periode (BR-MEM-08 sampai BR-MEM-10) dan pembagian nominal (BR-PAY-17); murni tanpa database |
| Membership | `MembershipReminderService` | Pengingat H-7 dan H-1 |
| Payment | `CheckoutService` | Pembuatan transaksi dengan snapshot |
| Payment | `PaymentProofService` | Unggah dan unggah ulang bukti |
| Payment | `PaymentVerificationService` | Approve dan reject |
| Payment | `PaymentExpiryService` | Mengubah transaksi melewati batas unggah menjadi Expired |
| Payment | `InvoiceNumberGenerator` | Nomor invoice acak unik |
| Notification | `NotificationService` | Notifikasi in-app dan pemicu email |
| Notification | `MailService` | Pengiriman email dengan PHPMailer |
| Report | `RevenueReportService`, `MemberReportService`, `RegistrationReportService` | Query laporan |
| Report | `CsvExporter`, `PdfExporter` | Export laporan |
| Storage | `FileUploadService` | Validasi, re-encode, penyimpanan file |
| Storage | `StoragePathResolver` | Pemetaan path relatif ke path absolut yang aman |

### 9.2 Aturan Service

- Service menerima data yang sudah divalidasi formatnya dan **tetap memverifikasi business rule** sendiri.
- Operasi multi-tabel dibungkus `Connection::transaction(callable)` dengan urutan lock sesuai `DATABASE.md` Bagian 8.
- Email dan efek eksternal lain dijalankan setelah commit melalui `Connection::afterCommit(callable)`.
- Service tidak bergantung pada Request atau Session; ID user diberikan sebagai parameter.

---

## 10. Model dan Akses Database

### 10.1 Connection

| Opsi PDO | Nilai |
|---|---|
| `ATTR_ERRMODE` | `ERRMODE_EXCEPTION` |
| `ATTR_DEFAULT_FETCH_MODE` | `FETCH_ASSOC` |
| `ATTR_EMULATE_PREPARES` | `false` (prepared statement asli) |
| `ATTR_STRINGIFY_FETCHES` | `false` |
| Charset DSN | `utf8mb4` |
| Init command | `SET time_zone = '+07:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'` |

`Connection::transaction()` mendukung nested call (savepoint tidak dipakai; nested call bergabung dengan transaction luar) dan mencoba ulang maksimal 3 kali bila terjadi deadlock (SQLSTATE `40001`).

### 10.2 Model

Model adalah **table gateway**: satu kelas per tabel yang berisi query bernama. Model mengembalikan array asosiatif atau `null`.

```php
final class PaymentModel extends Model
{
    protected string $table = 'payments';

    public function findForUserByInvoice(int $userId, string $invoice): ?array { }
    public function lockById(int $id): ?array { }
    public function hasRunningForCategory(int $userId, int $categoryId): bool { }
}
```

Basis `Model` menyediakan `find`, `insert`, `update`, `delete`, `exists`, `paginate` dengan nama kolom dari allowlist (`$fillable`) agar mass assignment tidak dapat mengubah kolom sensitif seperti `role` atau `status`.

Tidak memakai ORM dan tidak memakai entity object; pertimbangannya ada di Bagian 26.

### 10.3 Pagination

`paginate($query, $page, $perPage)` dengan `perPage` default 15, maksimal 100; nomor halaman divalidasi sebagai integer positif.

---

## 11. Validasi

### 11.1 Mesin Validasi

`Validator::make(array $data, array $rules, array $labels)` mengembalikan data yang sudah divalidasi dan dinormalisasi, atau melempar `ValidationException` berisi pesan per field.

Field yang tidak tercantum dalam aturan **dibuang** dari hasil validasi.

### 11.2 Aturan

| Aturan | Keterangan |
|---|---|
| `required`, `nullable` | Kehadiran nilai |
| `string`, `integer`, `numeric`, `boolean` | Tipe |
| `min:n`, `max:n`, `between:a,b` | Panjang string (`mb_strlen`), nilai angka, atau ukuran file (KB) |
| `in:a,b,c` | Allowlist nilai |
| `email` | `filter_var` dengan `FILTER_VALIDATE_EMAIL`, maksimal 150, dinormalisasi huruf kecil |
| `phone_id` | Nomor Indonesia, dinormalisasi ke `+628...` |
| `date`, `date_format:Y-m-d`, `before_or_equal:today`, `after_or_equal:<field>` | Tanggal |
| `time` | Format `H:i` |
| `confirmed` | Cocok dengan `<field>_confirmation` |
| `unique:table,column[,ignoreId]` | Keunikan di database |
| `exists:table,column` | Keberadaan referensi |
| `person_name` | Huruf Unicode, spasi, titik, apostrof, tanda hubung |
| `plain_text` | Menolak markup (lihat 11.3) |
| `slug` | `[a-z0-9-]` |
| `digits` | Hanya angka |
| `file`, `mimes:jpg,png,pdf`, `max_kb:n` | File upload (detail di Bagian 17) |

### 11.3 Aturan `plain_text`

Input ditolak (bukan dibersihkan) bila mengandung:

- Karakter `<` atau `>`.
- Pola entity HTML seperti `&lt;`, `&#60;`, `&#x3c;`.
- Karakter kontrol selain baris baru dan tab.
- Byte UTF-8 tidak valid (`mb_check_encoding`).

Seluruh string di-*trim* dan baris baru dinormalisasi ke `\n`. Output tetap di-escape saat ditampilkan, sehingga keduanya menjadi lapisan pertahanan berlapis.

### 11.4 Validator per Form

Setiap form memiliki kelas di `app/Validators`, contoh `Auth\RegisterValidator`, `Member\PaymentProofValidator`, `Admin\GymClassValidator`. Kelas ini hanya mendefinisikan aturan, label, dan pesan khusus.

---

## 12. View, Layout, dan Komponen

### 12.1 Template

Template adalah file PHP biasa di `resources/views` dengan ekstensi `.php`. Variabel diakses lewat `$this` (instance `ViewRenderer`) dan variabel yang diberikan controller.

```php
<?php $this->layout('layouts/public', ['title' => $class['name']]) ?>

<?php $this->start('content') ?>
    <h1 class="text-4xl font-display"><?= e($class['name']) ?></h1>
    <?= $this->component('button', ['label' => __('classes.join'), 'href' => route('classes.join', ['slug' => $class['slug']])]) ?>
<?php $this->end() ?>
```

### 12.2 Aturan Escaping

- Setiap output dinamis memakai `e()` (pembungkus `htmlspecialchars` dengan `ENT_QUOTES | ENT_SUBSTITUTE`, UTF-8).
- Atribut URL memakai `e()` pada hasil `route()` atau `asset()`.
- Data untuk JavaScript dikirim melalui atribut `data-*` yang di-escape atau `<script type="application/json">` dengan `json_encode` flag `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
- Tidak ada `<?= $variabel ?>` tanpa `e()`, kecuali hasil `component()` dan `section()` yang sudah di-escape di dalamnya.

### 12.3 Layout

| Layout | Pemakaian |
|---|---|
| `layouts/public` | Website publik (tema gelap) |
| `layouts/auth` | Login, register, forgot password, reset password, verifikasi |
| `layouts/member` | Dashboard member (tema terang, navigasi atas di desktop dan navigasi bawah di mobile) |
| `layouts/admin` | Dashboard admin (tema terang, sidebar) |
| `layouts/error` | Halaman error |
| `layouts/email` | Template email |
| `layouts/pdf` | Laporan PDF |

### 12.4 Komponen

| Komponen | Varian |
|---|---|
| `button` | `primary`, `secondary`, `ghost`, `danger`; ukuran `sm`, `md`, `lg`; sebagai `<button>` atau `<a>` |
| `input`, `textarea`, `select`, `file-input`, `checkbox` | Label, hint, pesan error, old input |
| `form` | Otomatis menyertakan CSRF token |
| `card`, `stat-card` | Kartu konten dan statistik |
| `table` | Header, baris, empty state, pagination |
| `badge` | Warna per status (memetakan enum ke varian) |
| `alert` | `success`, `error`, `warning`, `info` |
| `modal` | Dialog dengan fokus terkunci dan tombol tutup |
| `breadcrumb` | Navigasi dashboard |
| `empty-state` | Ikon, judul, deskripsi, aksi |
| `icon` | Diimplementasikan sebagai helper `icon()` (lebih ringan daripada render view per ikon) |
| `page-header`, `flash-messages`, `error-panel` | Judul halaman dashboard, pesan flash, isi halaman error |
| `pagination` | Navigasi halaman |
| `navbar`, `sidebar`, `footer` | Navigasi |
| `class-card`, `session-row`, `pricing-card`, `instructor-card`, `testimonial-card` | Komponen domain |

### 12.5 Teks Antarmuka

Seluruh teks antarmuka berada di `resources/lang/id/*.php` (misalnya `auth.php`, `payments.php`, `validation.php`) dan diakses dengan `__('payments.status.pending')`. Teks tidak ditulis langsung di template.

---

## 13. Helper

Helper global di `app/Helpers/functions.php` didaftarkan melalui `autoload.files` Composer. Helper hanya membungkus layanan container dan tidak berisi business logic.

| Helper | Fungsi |
|---|---|
| `e(?string $value)` | Escape HTML |
| `__(string $key, array $replace = [])` | Teks antarmuka |
| `route(string $name, array $params = [])` | URL dari nama route |
| `asset(string $path)` | URL aset publik dengan versi cache-busting |
| `media_url(?string $path)` | URL file upload publik |
| `csrf_field()` | Input hidden CSRF |
| `csrf_token()` | Nilai token |
| `old(string $field, mixed $default = null)` | Old input |
| `errors(string $field)` | Pesan error field |
| `config(string $key, mixed $default = null)` | Nilai konfigurasi |
| `format_rupiah(int $amount)` | `Rp 250.000` |
| `format_date(string $date)` | `Senin, 06 Januari 2026` |
| `format_datetime(string $datetime)` | `Senin, 06 Januari 2026 07:00 WIB` |
| `nonce()` | Nonce CSP untuk tag `<script>` |

---

## 14. Konfigurasi dan Environment

### 14.1 File Konfigurasi

| File | Isi |
|---|---|
| `config/app.php` | Nama, environment, debug, URL, timezone, locale |
| `config/database.php` | Host, port, nama database, user, password, charset |
| `config/session.php` | Nama cookie, idle timeout per role, absolute timeout, secure, same-site |
| `config/security.php` | Limiter, cooldown login, masa berlaku token, CSP tambahan, trusted proxies |
| `config/mail.php` | SMTP host, port, enkripsi, user, password, alamat pengirim |
| `config/storage.php` | Path storage, batas ukuran dan MIME per jenis upload |

### 14.2 Variabel `.env`

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_NAME` | `Hihu Gym` | |
| `APP_ENV` | `local` / `production` / `testing` | |
| `APP_DEBUG` | `true` / `false` | Wajib `false` di production; aplikasi menolak start bila `APP_ENV=production` dan `APP_DEBUG=true` |
| `APP_URL` | `http://hihugym.test` | Dipakai untuk tautan email |
| `APP_TIMEZONE` | `Asia/Jakarta` | |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | | |
| `SESSION_SECURE_COOKIE` | `true` | `true` di production (HTTPS) |
| `TRUSTED_PROXIES` | kosong | Daftar IP proxy tepercaya untuk membaca `X-Forwarded-For` |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | | |
| `ADMIN_SEED_NAME`, `ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD` | | Hanya dipakai seeder admin |
| `MAINTENANCE_PIGGYBACK` | `true` | Aktifkan pemeliharaan tanpa cron |

Kode tidak membaca `$_ENV` atau `getenv()` di luar folder `config`.

### 14.3 `.gitignore`

`.env`, `.env.testing`, `/vendor`, `/node_modules`, `/storage/logs/*`, `/storage/framework/*`, `/storage/uploads/private/**`, `/storage/uploads/public/**` (kecuali `.gitkeep`), `.phpunit.cache`, file IDE dan OS.

---

## 15. Standar Keamanan

### 15.1 Session

| Pengaturan | Nilai |
|---|---|
| `session.name` | `hihu_session` |
| `session.use_strict_mode` | `1` |
| `session.use_only_cookies` | `1` |
| `session.use_trans_sid` | `0` |
| `session.cookie_httponly` | `1` |
| `session.cookie_samesite` | `Lax` |
| `session.cookie_secure` | Dari `SESSION_SECURE_COOKIE` |
| `session.sid_length` / `sid_bits_per_character` | `48` / `6` (PHP < 8.4); default aman pada PHP 8.4 |
| `session.gc_maxlifetime` | 43200 detik (12 jam) |
| Lokasi file | `storage/framework/sessions` |

Data yang disimpan di session setelah login: `user_id`, `role`, `auth_version`, `logged_in_at`, `last_activity_at`, `csrf_token`.

`EnforceSessionLifetime` mengakhiri session bila:

1. `now - last_activity_at` melebihi 60 menit (member) atau 30 menit (admin).
2. `now - logged_in_at` melebihi 12 jam.
3. `auth_version` di session berbeda dengan nilai di database.
4. Akun dinonaktifkan.

Pengecekan poin 3 dan 4 memakai satu query ringan per request terautentikasi.

### 15.2 Login

```mermaid
flowchart TD
    A[POST login] --> B{IP diblokir? 10 gagal dalam 15 menit}
    B -->|Ya| X[429 dengan sisa waktu]
    B -->|Tidak| C{Akun ada dan locked_until > now?}
    C -->|Ya| X
    C -->|Tidak| D{Akun ada, aktif, dan password_verify berhasil?}
    D -->|Tidak| E[Catat gagal; bila akun ada, naikkan counter; counter 3 maka locked_until = now + 3 menit]
    E --> F[Pesan generik]
    D -->|Ya| G[Reset counter; password_needs_rehash; regenerasi session]
    G --> H[Catat berhasil dan arahkan sesuai role]
```

Bila email tidak terdaftar, aplikasi tetap menjalankan `password_verify` terhadap hash dummy agar waktu respons tidak membocorkan keberadaan akun.

Cooldown juga berlaku untuk email yang tidak terdaftar (penghitungnya disimpan di `rate_limits`), sehingga pesan cooldown tidak dapat dipakai untuk menebak email mana yang terdaftar. Akun terdaftar memakai `users.failed_login_count` dan `users.locked_until`.

### 15.3 Password

- `password_hash($password, PASSWORD_DEFAULT)`; `password_needs_rehash` diperiksa saat login.
- Panjang 8–72 karakter (batas bcrypt).
- Tidak ada aturan komposisi karakter tambahan, mengikuti keputusan PRD.

### 15.4 Token

- `TokenGenerator` membuat 32 byte `random_bytes`, dikodekan base64url untuk URL.
- Database menyimpan `hash('sha256', $token)`; perbandingan dengan `hash_equals`.
- Token bersifat sekali pakai dan memiliki masa berlaku (24 jam verifikasi, 60 menit reset).

### 15.5 CSRF

- Satu token per session (32 byte acak), dibuat ulang setelah login dan logout.
- Diterima dari field `_token` atau header `X-CSRF-TOKEN`.
- Diverifikasi dengan `hash_equals`; gagal menghasilkan 419.
- Semua POST diverifikasi tanpa pengecualian.

### 15.6 Security Headers

| Header | Nilai |
|---|---|
| `Content-Security-Policy` | `default-src 'self'; script-src 'self' 'nonce-{nonce}'; style-src 'self'; img-src 'self' data:; font-src 'self'; frame-src https://www.google.com https://maps.google.com; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'` |
| `X-Content-Type-Options` | `nosniff` |
| `X-Frame-Options` | `DENY` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=(), payment=()` |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (hanya HTTPS di production) |
| `Cross-Origin-Opener-Policy` | `same-origin` |

Tidak ada inline style maupun inline event handler (`onclick`), sehingga CSP tidak memerlukan `'unsafe-inline'`. JavaScript dipasang melalui `addEventListener` dari file eksternal.

### 15.7 Otorisasi dan IDOR

| Lapisan | Penerapan |
|---|---|
| Route | Grup `/member/*` memakai `auth` + `role:member`; grup `/admin/*` memakai `auth` + `role:admin` |
| Query | Model member memiliki method `...ForUser(int $userId, ...)`; ID user selalu dari session |
| Respons | Data tidak ditemukan atau bukan milik user menghasilkan 404 |
| Identifier publik | URL transaksi memakai `invoice_number` acak; tetap diverifikasi ownership |
| File privat | Disajikan oleh controller setelah pengecekan ownership atau role admin |
| Admin | Seluruh aksi admin diverifikasi role di middleware dan ditulis ke activity log |

### 15.8 Alamat IP Klien

IP diambil dari `REMOTE_ADDR`. Header `X-Forwarded-For` hanya dipakai bila `REMOTE_ADDR` termasuk `TRUSTED_PROXIES`, agar penyerang tidak dapat memalsukan IP untuk menghindari rate limit.

---

## 16. Error Handling dan Logging

### 16.1 Alur

1. `set_error_handler` mengubah warning dan notice menjadi `ErrorException`.
2. `set_exception_handler` dan `register_shutdown_function` menangkap exception dan fatal error.
3. `ExceptionHandler` mencatat log, lalu memilih response:

| Exception | Request Halaman | Request AJAX |
|---|---|---|
| `ValidationException` | Redirect kembali dengan error dan old input | 422 JSON berisi error per field |
| `BusinessRuleException` | Redirect kembali dengan flash error | 422 JSON |
| `UnauthorizedHttpException` | Redirect ke login | 401 JSON |
| `TokenMismatchException` | Halaman 419 | 419 JSON |
| `HttpException` lain | Halaman error sesuai status | JSON sesuai status |
| Exception lain | Halaman 500 | 500 JSON |

4. Mode `APP_DEBUG=true` menampilkan detail exception **hanya di environment `local`**.
5. Mode production hanya menampilkan pesan umum dan **ID referensi** yang juga tercatat di log, sehingga admin dapat melacak masalah tanpa membocorkan detail.

### 16.2 Logging

| Aspek | Ketentuan |
|---|---|
| Lokasi | `storage/logs/app-YYYY-MM-DD.log` |
| Format | Satu baris JSON per entri: waktu, level, request ID, user ID, method, path, pesan, konteks |
| Level | `debug`, `info`, `warning`, `error`, `critical` |
| Request ID | 16 karakter hex acak per request, juga dikirim sebagai header `X-Request-Id` |
| Data terlarang | Password, token, isi `$_POST` mentah, catatan kesehatan, isi file |
| Retensi | File lebih dari 30 hari dihapus oleh `MaintenanceRunner` |

Log aplikasi (`storage/logs`) untuk debugging teknis; `activity_logs` di database untuk audit bisnis yang dapat dibaca admin.

---

## 17. File Storage

### 17.1 Alur Upload

```mermaid
flowchart TD
    A[UploadedFile] --> B{Error upload PHP = OK dan is_uploaded_file?}
    B -->|Tidak| X[Tolak]
    B -->|Ya| C{Ukuran <= batas?}
    C -->|Tidak| X
    C -->|Ya| D{Ekstensi dalam allowlist?}
    D -->|Tidak| X
    D -->|Ya| E{MIME dari finfo cocok dengan ekstensi?}
    E -->|Tidak| X
    E -->|Ya| F{Gambar?}
    F -->|Ya| G[getimagesize, batas dimensi 6000x6000, re-encode dengan GD]
    F -->|PDF| H[Cek header %PDF- dan tolak bila mengandung /JavaScript atau /JS]
    G --> I[Nama acak 32 hex + ekstensi kanonik]
    H --> I
    I --> J[Simpan di subfolder per tahun/bulan dengan permission 0640]
    J --> K[Kembalikan path relatif]
```

### 17.2 Penyajian File

| Jenis | Route | Kontrol |
|---|---|---|
| Publik (kelas, kategori, instruktur, logo) | `GET /media/{path}` | Path dinormalisasi, hanya dari `storage/uploads/public`, tanpa `..`; header cache 7 hari |
| Bukti transfer (member) | `GET /member/payments/{invoice}/proofs/{attempt}` | Ownership transaksi |
| Bukti transfer (admin) | `GET /admin/payments/{id}/proofs/{attempt}` | Role admin |
| Foto profil | `GET /member/profile/photo`, `GET /admin/members/{id}/photo`, foto testimoni melalui `GET /media/testimonials/{testimonialId}` | Ownership, role admin, atau testimoni Approved |

Header file privat: `Content-Type` dari MIME tersimpan, `Content-Disposition: inline` dengan nama generik, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, dan CSP `default-src 'none'`.

Penyajian melalui route PHP dipilih agar tidak memerlukan symlink, sehingga kompatibel dengan shared hosting.

---

## 18. Email dan PDF

### 18.1 Email

- `MailService` membungkus PHPMailer dengan SMTP dari `config/mail.php`.
- Template email berupa view di `resources/views/emails` dengan layout `layouts/email`; versi teks biasa dibuat otomatis.
- Pengiriman dilakukan setelah commit; kegagalan dicatat di log tanpa membatalkan proses bisnis (PRD Bagian 12).
- Environment `local` disarankan memakai Mailtrap atau Mailpit; environment `testing` memakai `ArrayMailTransport` yang menyimpan email di memori.

### 18.2 PDF

- `PdfExporter` membungkus Dompdf dengan `isRemoteEnabled = false` dan `isPhpEnabled = false`.
- Template PDF di `resources/views/pdf`, font Inter disertakan secara lokal.
- Export CSV memakai `fputcsv` ke stream output dengan BOM UTF-8 agar terbaca benar di Excel; nilai yang diawali `=`, `+`, `-`, `@` diberi prefix `'` untuk mencegah CSV injection.

---

## 19. Proses Berbasis Waktu

| Tugas | Lazy (saat diakses) | Piggyback / Cron |
|---|---|---|
| Transaksi melewati batas unggah menjadi Expired | Dijalankan untuk member terkait sebelum membaca atau membuat transaksi; untuk admin sebelum membuka daftar pembayaran | Seluruh transaksi |
| Pembuatan sesi 7 hari ke depan | Dijalankan saat halaman jadwal atau detail kelas dibuka, maksimal sekali per jam (penanda di `gym_settings`) | Seluruh jadwal |
| Pengingat membership H-7 dan H-1 | — | Dikirim setiap hari |
| Pembersihan token kedaluwarsa, `login_attempts` lebih dari 90 hari, `rate_limits` lama, log lebih dari 30 hari | — | Harian |
| Status sesi Completed dan status membership | Dihitung saat dibaca (status turunan) | Tidak diperlukan |

### 19.1 Piggyback Maintenance

Agar pengingat tetap terkirim di hosting tanpa cron:

- Middleware `RunPiggybackMaintenance` memeriksa file `storage/framework/maintenance.last`.
- Bila tugas harian belum berjalan hari ini dan lock `flock` berhasil didapat, tugas dijalankan **setelah response dikirim** (`fastcgi_finish_request` bila tersedia), sehingga pengunjung tidak menunggu.
- Bila cron tersedia, `MAINTENANCE_PIGGYBACK=false` dan cron menjalankan `php bin/console schedule:run` setiap 15 menit.
- Seluruh tugas idempoten (pengingat memakai `reminder_h7_sent_for`, `reminder_h1_sent_for`, dan `notifications.dedupe_key`).

---

## 20. CLI, Migration, dan Seeder

### 20.1 Perintah

| Perintah | Fungsi |
|---|---|
| `php bin/console migrate` | Menjalankan migration yang belum dijalankan |
| `php bin/console migrate:rollback` | Membatalkan batch terakhir |
| `php bin/console migrate:fresh --seed` | Menghapus seluruh tabel, migration ulang, dan seed (ditolak di production) |
| `php bin/console db:seed [--demo]` | Menjalankan seeder; `--demo` hanya di local |
| `php bin/console schedule:run` | Menjalankan tugas berkala |
| `php bin/console sessions:generate` | Membuat sesi 7 hari ke depan |
| `php bin/console payments:expire` | Mengubah transaksi kedaluwarsa |
| `php bin/console reminders:send` | Mengirim pengingat membership |
| `php bin/console storage:check` | Memeriksa permission folder storage dan proteksi direktori |

`bin/console` menolak dijalankan melalui web server (`PHP_SAPI !== 'cli'`).

### 20.2 Migration

- File PHP di `database/migrations` dengan nama `YYYY_MM_DD_HHMMSS_create_users_table.php`.
- Setiap file mengembalikan objek dengan method `up(Connection $db)` dan `down(Connection $db)` berisi SQL DDL eksplisit.
- Urutan migration mengikuti dependensi foreign key di `DATABASE.md`.

### 20.3 Seeder

Kelas di `database/seeders` sesuai `DATABASE.md` Bagian 10, dipanggil oleh `DatabaseSeeder`. Seeder admin membaca `ADMIN_SEED_*` dan gagal bila kosong atau password kurang dari 12 karakter.

---

## 21. Frontend Assets

### 21.1 CSS

- Tailwind CSS v4 dengan `@tailwindcss/cli`.
- Sumber: `resources/css/app.css` berisi `@theme` untuk design token (warna, font, radius, shadow) dan `@source` ke `resources/views` serta `public/assets/js`.
- Output: `public/assets/css/app.css` (minified).
- Perintah: `npm run dev` (watch) dan `npm run build`.

### 21.2 Design Token

| Token | Nilai | Pemakaian | Kontras |
|---|---|---|---|
| `--color-ink-950` | `#0B0B0F` | Latar website publik | |
| `--color-ink-900` | `#14141A` | Permukaan kartu gelap | |
| `--color-ink-700` | `#2A2A33` | Border gelap | |
| `--color-ink-500` | `#8A8A94` | Teks sekunder di kartu gelap | 5,37 terhadap ink-900 |
| `--color-coral-500` | `#FF5A5F` | Aksen, ikon, dan teks di latar gelap | 6,44 terhadap ink-950 |
| `--color-coral-600` | `#D9343A` | Latar tombol primer dengan teks putih | 4,66 |
| `--color-coral-700` | `#B4232A` | Hover tombol primer, teks link di latar terang | 6,53 terhadap putih |
| `--color-rose-300` | `#FDA4AF` | Aksen sekunder di latar gelap | 10,39 terhadap ink-950 |
| `--color-surface` | `#FAFAF9` | Latar dashboard | |
| `--color-line` | `#E7E5E4` | Border dashboard | |
| `--font-display` | Plus Jakarta Sans | Heading | |
| `--font-sans` | Inter | Body | |
| `--radius-card` | `1rem` | Kartu | |
| `--radius-control` | `0.625rem` | Input dan tombol | |

Nilai awal coral-600 (`#E8474D`) hanya mencapai kontras sekitar 3,9 dengan teks putih, sehingga diganti `#D9343A` agar tombol primer memenuhi WCAG AA. Coral-500 tidak dipakai sebagai warna teks di latar terang (kontras 3,05).

Ikon dirender oleh helper `icon('nama', 'kelas')` yang menghasilkan `<svg><use>` ke sprite. Sprite hanya berisi ikon yang dipakai; `npm run build` memindai `icon('...')`, `'icon' => '...'`, dan `$...Icon ?? '...'` di `resources/views` dan `app`. Test `TemplateHygieneTest` gagal bila ada ikon yang belum masuk sprite.

### 21.3 JavaScript

- ES module vanilla tanpa bundler di `public/assets/js`: `app.js` (inisialisasi), `confirm.js` (SweetAlert2 untuk aksi berisiko), `charts.js`, `upload-preview.js`, `navigation.js`.
- Library vendor (`sweetalert2`, `chart.js`) dan sprite ikon Lucide disalin ke `public/assets/vendor` oleh skrip `npm run build`.
- Semua form tetap berfungsi tanpa JavaScript (progressive enhancement), kecuali grafik.

### 21.4 Aset Hasil Build

Aset hasil build (`public/assets/css/app.css`, `public/assets/vendor/*`, `public/assets/fonts/*`) **ikut di-commit** agar deployment ke shared hosting tidak memerlukan Node.js.

---

## 22. Testing

| Aspek | Ketentuan |
|---|---|
| Framework | PHPUnit 11 |
| Konfigurasi | `phpunit.xml` dengan suite `Unit` dan `Integration` |
| Environment | `.env.testing` dengan database terpisah `hihugym_testing` |
| Isolasi | Setiap integration test berjalan di dalam transaction yang di-rollback, kecuali test konkurensi |
| Waktu | `FrozenClock` untuk skenario tanggal (periode, expired, batas 12 jam) |
| Email | `ArrayMailTransport` untuk memeriksa email terkirim |
| HTTP | `tests/Support/HttpTestCase` menjalankan `Http\Kernel` secara in-process dengan `Request` buatan untuk menguji middleware, CSRF, otorisasi, dan IDOR |
| Konkurensi | Test overbooking memakai dua koneksi PDO terpisah untuk mensimulasikan pendaftaran bersamaan |
| Perintah | `composer test`, `composer test:unit`, `composer test:integration` |

Skenario uji mengikuti PRD Bagian 18.2 dan dirinci per milestone di `IMPLEMENTATION-PLAN.md`.

---

## 23. Deployment

### 23.1 Document Root ke `public` (Disarankan)

Apache virtual host atau Nginx diarahkan ke `gymclass/public`. `public/.htaccess` meneruskan seluruh request yang bukan file nyata ke `index.php`.

### 23.2 Shared Hosting tanpa Pengaturan Document Root

`.htaccess` di root project:

- Menolak akses ke seluruh path yang dimulai dengan `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `tests/`, `vendor/`, `node_modules/`, `docs/`, `bin/`.
- Menolak file tersembunyi (`.env`, `.git`) dan file `composer.*`, `package*.json`, `phpunit.xml`, `*.md`.
- Menulis ulang seluruh request lain ke `public/`.

Setiap folder sensitif juga memiliki `.htaccess` berisi `Require all denied` sebagai lapisan kedua. Perintah `storage:check` memverifikasi konfigurasi ini.

### 23.3 Nginx

Contoh konfigurasi Nginx disertakan di dokumentasi deployment (PHASE 8), termasuk blok `location` yang menolak file tersembunyi dan meneruskan PHP hanya untuk `index.php`.

---

## 24. Standar Kode

| Aspek | Ketentuan |
|---|---|
| Gaya | PSR-12 |
| Strict types | `declare(strict_types=1);` di setiap file PHP |
| Namespace | `App\` → `app/` (PSR-4); `Database\Seeders\` → `database/seeders/`; `Tests\` → `tests/` |
| Kelas | `final` secara default; `readonly` property untuk dependency yang disuntikkan |
| Tipe | Seluruh parameter, return type, dan property bertipe |
| Status | Memakai backed enum PHP 8.1 (`PaymentStatus::Pending->value`), tidak memakai string literal tersebar |
| Komentar | **Tidak ada komentar** di source code; penamaan harus menjelaskan maksud |
| Bahasa | Nama kelas, method, variabel, dan kolom dalam bahasa Inggris |
| Ukuran | Method idealnya di bawah 30 baris; Service yang membesar dipecah per kasus penggunaan |
| Duplikasi | Logika yang dipakai lebih dari satu tempat dipindah ke Service atau komponen view |
| Superglobal | Hanya diakses di `Http\Request` dan `SessionManager` |
| Fungsi terlarang | `eval`, `extract` pada input, `unserialize` pada data pengguna, `exec`/`shell_exec`, `md5`/`sha1` untuk keamanan, `rand`/`mt_rand` untuk token |

---

## 25. Daftar Route

### 25.1 Publik dan Autentikasi (`routes/web.php`)

| Method | Path | Nama | Middleware |
|---|---|---|---|
| GET | `/` | `home` | |
| GET | `/about` | `about` | |
| GET | `/classes` | `classes.index` | |
| GET | `/classes/{slug}` | `classes.show` | |
| GET | `/classes/{slug}/join` | `classes.join` | `auth`, `role:member` |
| GET | `/schedule` | `schedule` | |
| GET | `/instructors` | `instructors` | |
| GET | `/pricing` | `pricing` | |
| GET | `/contact` | `contact` | |
| GET | `/media/{path}` | `media.public` | |
| GET | `/login` | `login` | `guest` |
| POST | `/login` | `login.attempt` | `guest` |
| GET | `/register` | `register` | `guest` |
| POST | `/register` | `register.store` | `guest`, `throttle:register` |
| POST | `/logout` | `logout` | `auth` |
| GET | `/forgot-password` | `password.request` | `guest` |
| POST | `/forgot-password` | `password.email` | `guest`, `throttle:password-reset` |
| GET | `/reset-password/{token}` | `password.reset` | `guest` |
| POST | `/reset-password` | `password.update` | `guest` |
| GET | `/email/verify/{token}` | `verification.verify` | |
| POST | `/email/verification-notification` | `verification.send` | `auth`, `throttle:verification` |

### 25.2 Member (`routes/member.php`, prefix `/member`, middleware `auth`, `role:member`, `no-cache`)

| Method | Path | Nama | Middleware Tambahan |
|---|---|---|---|
| GET | `/dashboard` | `member.dashboard` | |
| GET | `/profile` | `member.profile` | |
| POST | `/profile` | `member.profile.update` | |
| POST | `/profile/photo` | `member.profile.photo` | `throttle:upload` |
| GET | `/profile/photo` | `member.profile.photo.show` | |
| GET | `/profile/complete` | `member.profile.complete` | |
| POST | `/profile/complete` | `member.profile.complete.store` | |
| POST | `/password` | `member.password.update` | |
| POST | `/email` | `member.email.update` | `throttle:verification` |
| GET | `/memberships` | `member.memberships` | |
| GET | `/checkout/{planId}` | `member.checkout` | `verified`, `profile.complete` |
| POST | `/checkout/{planId}` | `member.checkout.store` | `verified`, `profile.complete` |
| GET | `/payments` | `member.payments` | |
| GET | `/payments/{invoice}` | `member.payments.show` | |
| POST | `/payments/{invoice}/proofs` | `member.payments.proofs.store` | `verified`, `throttle:upload` |
| GET | `/payments/{invoice}/proofs/{attempt}` | `member.payments.proofs.show` | |
| POST | `/payments/{invoice}/cancel` | `member.payments.cancel` | |
| GET | `/schedule` | `member.schedule` | |
| POST | `/sessions/{sessionId}/register` | `member.sessions.register` | `verified` |
| GET | `/classes` | `member.classes` | |
| POST | `/registrations/{registrationId}/cancel` | `member.registrations.cancel` | |
| GET | `/testimonial` | `member.testimonial` | |
| POST | `/testimonial` | `member.testimonial.save` | |
| GET | `/notifications` | `member.notifications` | |
| POST | `/notifications/{notificationId}/read` | `member.notifications.read` | |
| POST | `/notifications/read-all` | `member.notifications.read-all` | |

### 25.3 Admin (`routes/admin.php`, prefix `/admin`, middleware `auth`, `role:admin`, `no-cache`)

| Grup | Route |
|---|---|
| Dashboard | `GET /dashboard` |
| Pembayaran | `GET /payments`, `GET /payments/{id}`, `GET /payments/{id}/proofs/{attempt}`, `POST /payments/{id}/approve`, `POST /payments/{id}/reject` |
| Membership | `GET /memberships`, `GET /memberships/{id}`, `POST /memberships/{id}/suspend`, `POST /memberships/{id}/reactivate` |
| Member | `GET /members`, `GET /members/{id}`, `GET /members/{id}/photo`, `POST /members/{id}/deactivate`, `POST /members/{id}/activate`, `POST /members/{id}/gender` |
| Kategori | `GET /categories`, `GET /categories/create`, `POST /categories`, `GET /categories/{id}/edit`, `POST /categories/{id}/update`, `POST /categories/{id}/toggle`, `POST /categories/{id}/delete` |
| Kelas | Pola CRUD yang sama di `/classes` |
| Jadwal | Pola CRUD yang sama di `/schedules` |
| Sesi | `GET /sessions`, `GET /sessions/{id}`, `POST /sessions/{id}/instructor`, `POST /sessions/{id}/capacity`, `POST /sessions/{id}/cancel` |
| Instruktur | Pola CRUD yang sama di `/instructors` |
| Paket | Pola CRUD yang sama di `/plans` |
| Rekening | Pola CRUD yang sama di `/bank-accounts` |
| Pendaftaran | `GET /registrations` |
| Testimoni | `GET /testimonials`, `POST /testimonials/{id}/approve`, `POST /testimonials/{id}/reject`, `POST /testimonials/{id}/feature` |
| Admin | `GET /admins`, `GET /admins/create`, `POST /admins`, `POST /admins/{id}/deactivate`, `POST /admins/{id}/activate`, `POST /admins/{id}/reset-password` |
| Pengaturan | `GET /settings`, `POST /settings` |
| Laporan | `GET /reports/revenue`, `GET /reports/members`, `GET /reports/registrations`, masing-masing dengan `GET .../export?format=csv|pdf` |
| Activity Log | `GET /activity-logs` |
| Profil Admin | `GET /account`, `POST /account/password` |

---

## 26. Keputusan Teknis yang Perlu Disetujui

| No | Keputusan | Alternatif yang Tidak Dipilih | Alasan |
|---|---|---|---|
| T-01 | Service layer menampung business logic; controller tipis | Logika di controller atau model | Business rule dapat diuji tanpa HTTP dan dipakai ulang oleh CLI |
| T-02 | Model sebagai table gateway yang mengembalikan array | ORM Active Record buatan sendiri, atau entity object | Lebih sederhana dan eksplisit; query penting (lock, agregasi laporan) tetap ditulis jelas; mengurangi kode core yang perlu dirawat |
| T-03 | Container DI dengan autowiring | Instansiasi manual atau service locator statis | Dependency eksplisit di constructor, memudahkan test |
| T-04 | Hanya GET dan POST, aksi dengan path eksplisit | Method spoofing PUT/PATCH/DELETE | Sesuai SEC-INP-06, lebih sederhana untuk form HTML |
| T-05 | Template PHP native dengan layout dan komponen | Template engine pihak ketiga (Twig, Plates) | Tanpa dependency tambahan; escaping dijaga lewat helper `e()` dan review |
| T-06 | Library JS dan font self-hosted | CDN | CSP ketat tanpa domain pihak ketiga, privasi pengunjung, dapat berjalan offline di development |
| T-07 | Aset hasil build di-commit | Build di server | Shared hosting umumnya tidak memiliki Node.js |
| T-08 | File upload publik disajikan melalui route PHP | Symlink `public/storage` | Symlink sering tidak didukung shared hosting |
| T-09 | Piggyback maintenance sebagai fallback cron | Wajib cron | Pengingat H-7/H-1 tetap terkirim di hosting tanpa cron |
| T-10 | Migration berupa file PHP berisi SQL eksplisit | File `.sql` murni, atau schema builder | Dapat menjalankan `up`/`down` dan dicatat per batch, tetapi DDL tetap terlihat jelas |
| T-11 | Tailwind CSS v4 dengan `@tailwindcss/cli` | Tailwind v3 dengan `tailwind.config.js` | Versi stabil terbaru dengan konfigurasi berbasis CSS |
| T-12 | Session file PHP native dengan `auth_version` | Session di database | Sesuai D-08; tidak menambah beban database |
| T-13 | Akses resource bukan milik user menghasilkan 404 | 403 | Tidak membocorkan keberadaan data (disetujui di PRD) |
| T-14 | Detail error hanya tampil di `local` dengan `APP_DEBUG=true` | Debug berdasarkan flag saja | Mencegah kebocoran bila flag lupa dimatikan di server |
