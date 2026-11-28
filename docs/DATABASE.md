# Database Design — Hihu Gym Class Management System

| Atribut | Nilai |
|---|---|
| Versi Dokumen | 1.0 (Draft untuk persetujuan) |
| Tanggal | 28 November 2026 |
| Status | Menunggu persetujuan |
| Fase | PHASE 3 — Database Design |
| Referensi | `docs/PRD.md` versi 1.0 |

---

## Daftar Isi

1. [Konvensi](#1-konvensi)
2. [Evaluasi Kandidat Tabel](#2-evaluasi-kandidat-tabel)
3. [ERD](#3-erd)
4. [Struktur Tabel](#4-struktur-tabel)
5. [Relasi dan Aturan Foreign Key](#5-relasi-dan-aturan-foreign-key)
6. [Business Rules di Level Database](#6-business-rules-di-level-database)
7. [Status Turunan](#7-status-turunan)
8. [Operasi dengan Database Transaction](#8-operasi-dengan-database-transaction)
9. [Index](#9-index)
10. [Data Awal (Seeder)](#10-data-awal-seeder)
11. [Keputusan Desain yang Perlu Disetujui](#11-keputusan-desain-yang-perlu-disetujui)

---

## 1. Konvensi

| Aspek | Ketentuan |
|---|---|
| Engine | InnoDB (wajib untuk foreign key, transaction, dan row locking) |
| Charset | `utf8mb4` dengan collation `utf8mb4_unicode_ci` |
| Kompatibilitas | MySQL 8.0+ atau MariaDB 10.6+ |
| Nama tabel | `snake_case`, jamak |
| Nama kolom | `snake_case`, bahasa Inggris |
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT`, kecuali tabel referensi kecil memakai `INT UNSIGNED` dan tabel satu-satu memakai FK sebagai PK |
| Foreign key | `<entitas_tunggal>_id` |
| Boolean | `TINYINT(1) NOT NULL DEFAULT 0`, prefix `is_` |
| Waktu | `DATETIME`, disimpan dalam zona waktu aplikasi **Asia/Jakarta**; koneksi PDO menjalankan `SET time_zone = '+07:00'` |
| Tanggal saja | `DATE` |
| Nominal uang | `INT UNSIGNED` dalam satuan Rupiah utuh (Rupiah tidak memakai desimal; maksimal sekitar Rp 4,29 miliar per nilai) |
| Status | `ENUM` dengan nilai `snake_case` bahasa Inggris |
| Timestamp | `created_at` dan `updated_at` pada tabel yang datanya dapat berubah; tabel append-only hanya memakai `created_at` |
| Penghapusan | Tidak ada soft delete; data master yang sudah dipakai dinonaktifkan melalui `is_active` (BR-MST-01) |
| Email | Disimpan dalam huruf kecil; collation `_ci` membuat unique index tidak membedakan huruf besar dan kecil (BR-ACC-01) |
| Path file | Hanya menyimpan path relatif terhadap direktori storage, tidak pernah path absolut server |

---

## 2. Evaluasi Kandidat Tabel

### 2.1 Kandidat dari Brief

| Kandidat | Keputusan | Alasan |
|---|---|---|
| `users` | Dipakai | Akun login untuk member dan admin |
| `member_profiles` | Dipakai | Memisahkan data pribadi member dari data autentikasi; admin tidak memiliki profil |
| `class_categories` | Dipakai | Unit pembelian membership |
| `gym_classes` | Dipakai | Nama `classes` dihindari karena `class` adalah kata kunci PHP |
| `instructors` | Dipakai | Data instruktur tanpa akun login |
| `class_schedules` | Dipakai | Pola mingguan berulang |
| `class_registrations` | Dipakai | Pendaftaran per sesi |
| `membership_plans` | Dipakai | Harga per kategori × durasi |
| `memberships` | Dipakai | Satu baris per member per kategori |
| `payments` | Dipakai | Transaksi pembayaran |
| `payment_methods` / `gym_bank_accounts` | Dipakai sebagai `bank_accounts` | Hanya ada satu metode (transfer); yang perlu dikelola adalah daftar rekening |
| `notifications` | Dipakai | Notifikasi in-app |
| `activity_logs` | Dipakai | Audit log |

### 2.2 Tabel Tambahan

| Tabel | Alasan |
|---|---|
| `branches` | Kesiapan multi cabang (keputusan Pertanyaan 2) |
| `class_sessions` | Sesi per tanggal sebagai unit pendaftaran dan kapasitas (BR-CLS-04) |
| `membership_periods` | Pemecahan transaksi menjadi periode bulanan (BR-PAY-16) |
| `payment_proofs` | Riwayat unggahan dan penolakan per transaksi (BR-PAY-11) |
| `testimonials` | Testimoni member dengan moderasi |
| `email_verification_tokens` | Verifikasi email saat registrasi dan perubahan email |
| `password_reset_tokens` | Reset password |
| `login_attempts` | Pencatatan percobaan login untuk audit dan blokir IP |
| `rate_limits` | Rate limit per aksi per IP |
| `gym_settings` | Konten dan informasi gym yang dikelola admin |
| `schema_migrations` | Pencatatan migration yang sudah dijalankan (dipakai oleh migration runner) |

### 2.3 Tabel yang Tidak Diperlukan

| Tabel | Alasan |
|---|---|
| `roles`, `permissions` | Hanya dua role tetap tanpa hak akses bertingkat; cukup kolom `role` pada `users` |
| `sessions` | Session memakai mekanisme PHP; invalidasi session lain dilakukan dengan `users.auth_version` |
| `payment_methods` | Hanya transfer bank |
| `waitlists`, `attendances` | Di luar scope MVP |
| `membership_suspensions` | Riwayat suspend dicatat di `activity_logs`; status saat ini disimpan pada `memberships` |
| `email_queue` | Email dikirim setelah commit; kegagalan dicatat di log aplikasi (PRD Bagian 12) |

Total: **22 tabel aplikasi** dan 1 tabel `schema_migrations`.

---

## 3. ERD

### 3.1 Domain Akun dan Keamanan

```mermaid
erDiagram
    users ||--o| member_profiles : "memiliki"
    users ||--o{ email_verification_tokens : "memiliki"
    users ||--o{ password_reset_tokens : "memiliki"
    users ||--o{ login_attempts : "tercatat"
    users ||--o{ notifications : "menerima"
    users ||--o{ activity_logs : "melakukan"
    users ||--o| testimonials : "menulis"

    users {
        bigint id PK
        enum role
        varchar name
        varchar email UK
        varchar password_hash
        datetime email_verified_at
        tinyint is_active
        int auth_version
        tinyint failed_login_count
        datetime locked_until
    }
    member_profiles {
        bigint user_id PK,FK
        varchar phone
        enum gender
        date birth_date
        varchar address
        varchar emergency_contact_name
        varchar emergency_contact_phone
        varchar photo_path
        text health_notes
        datetime profile_completed_at
    }
    email_verification_tokens {
        bigint id PK
        bigint user_id FK
        varchar email
        char token_hash UK
        datetime expires_at
        datetime used_at
    }
    password_reset_tokens {
        bigint id PK
        bigint user_id FK
        char token_hash UK
        datetime expires_at
        datetime used_at
    }
    login_attempts {
        bigint id PK
        bigint user_id FK
        varchar email
        varchar ip_address
        tinyint is_successful
        datetime attempted_at
    }
    rate_limits {
        bigint id PK
        char limiter_key UK
        int hits
        datetime window_started_at
        datetime blocked_until
    }
    notifications {
        bigint id PK
        bigint user_id FK
        varchar type
        varchar title
        datetime read_at
        varchar dedupe_key UK
    }
    activity_logs {
        bigint id PK
        bigint actor_id FK
        varchar action
        varchar subject_type
        bigint subject_id
        json metadata
    }
    testimonials {
        bigint id PK
        bigint user_id FK,UK
        tinyint rating
        enum status
        tinyint is_featured
    }
```

### 3.2 Domain Kelas dan Jadwal

```mermaid
erDiagram
    branches ||--o{ class_schedules : "menjadi lokasi"
    branches ||--o{ class_sessions : "menjadi lokasi"
    class_categories ||--o{ gym_classes : "mengelompokkan"
    instructors ||--o{ gym_classes : "instruktur default"
    instructors ||--o{ class_schedules : "mengajar"
    instructors ||--o{ class_sessions : "mengajar"
    gym_classes ||--o{ class_schedules : "memiliki"
    gym_classes ||--o{ class_sessions : "memiliki"
    class_schedules ||--o{ class_sessions : "menghasilkan"
    class_sessions ||--o{ class_registrations : "menampung"
    users ||--o{ class_registrations : "mendaftar"
    memberships ||--o{ class_registrations : "mengizinkan"

    branches {
        int id PK
        varchar name
        varchar slug UK
        tinyint is_active
    }
    class_categories {
        int id PK
        varchar name
        varchar slug UK
        tinyint is_active
    }
    instructors {
        int id PK
        varchar name
        varchar slug UK
        tinyint is_active
    }
    gym_classes {
        int id PK
        int category_id FK
        int default_instructor_id FK
        varchar name
        varchar slug UK
        smallint duration_minutes
        smallint default_capacity
        tinyint is_women_only
        tinyint is_featured
        tinyint is_active
    }
    class_schedules {
        int id PK
        int class_id FK
        int branch_id FK
        int instructor_id FK
        tinyint day_of_week
        time start_time
        time end_time
        smallint capacity
        date effective_from
        date effective_until
    }
    class_sessions {
        bigint id PK
        int schedule_id FK
        int class_id FK
        int branch_id FK
        int instructor_id FK
        date session_date
        datetime starts_at
        datetime ends_at
        smallint capacity
        smallint registered_count
        enum status
    }
    class_registrations {
        bigint id PK
        bigint session_id FK
        bigint user_id FK
        bigint membership_id FK
        enum status
        tinyint active_marker
    }
    memberships {
        bigint id PK
    }
    users {
        bigint id PK
    }
```

### 3.3 Domain Membership dan Pembayaran

```mermaid
erDiagram
    users ||--o{ memberships : "memiliki"
    class_categories ||--o{ memberships : "diakses melalui"
    class_categories ||--o{ membership_plans : "dijual sebagai"
    users ||--o{ payments : "membuat"
    membership_plans ||--o{ payments : "dibeli melalui"
    bank_accounts ||--o{ payments : "menjadi tujuan"
    memberships ||--o{ payments : "diperpanjang oleh"
    payments ||--|{ payment_proofs : "memiliki"
    payments ||--o{ membership_periods : "menghasilkan"
    memberships ||--o{ membership_periods : "terdiri dari"

    memberships {
        bigint id PK
        bigint user_id FK
        int category_id FK
        date starts_on
        date ends_on
        datetime suspended_at
        varchar suspension_reason
    }
    membership_plans {
        int id PK
        int category_id FK
        tinyint duration_months
        int price
        tinyint is_active
    }
    bank_accounts {
        int id PK
        varchar bank_name
        varchar account_number
        varchar account_holder
        tinyint is_active
    }
    payments {
        bigint id PK
        varchar invoice_number UK
        bigint user_id FK
        int plan_id FK
        int category_id FK
        int bank_account_id FK
        bigint membership_id FK
        tinyint duration_months
        int amount
        enum status
        tinyint upload_count
        datetime upload_deadline_at
        datetime approved_at
        tinyint running_marker
    }
    payment_proofs {
        bigint id PK
        bigint payment_id FK
        tinyint attempt_number
        varchar file_path
        varchar sender_name
        date transfer_date
        int transfer_amount
        enum status
        varchar rejection_reason
    }
    membership_periods {
        bigint id PK
        bigint membership_id FK
        bigint payment_id FK
        tinyint period_number
        date starts_on
        date ends_on
        int amount
    }
    users {
        bigint id PK
    }
    class_categories {
        int id PK
    }
```

### 3.4 Tabel Mandiri

`gym_settings` (key-value pengaturan gym) dan `rate_limits` tidak memiliki foreign key ke tabel lain. `gym_settings.updated_by` merujuk ke `users`.

---

## 4. Struktur Tabel

Keterangan kolom: **N** = nullable, **D** = default.

### 4.1 `branches`

Lokasi cabang gym. MVP hanya memiliki satu baris aktif.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| name | VARCHAR(100) | | | Nama cabang |
| slug | VARCHAR(120) | | | Unique |
| address | VARCHAR(255) | | | |
| phone | VARCHAR(20) | Ya | NULL | |
| is_active | TINYINT(1) | | 1 | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.2 `users`

Akun login. Hanya berisi data autentikasi dan otorisasi.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| role | ENUM('member','admin') | | 'member' | R-01 |
| name | VARCHAR(100) | | | Nama lengkap |
| email | VARCHAR(150) | | | Unique, huruf kecil |
| password_hash | VARCHAR(255) | | | Hasil `password_hash()` |
| email_verified_at | DATETIME | Ya | NULL | NULL = belum terverifikasi |
| is_active | TINYINT(1) | | 1 | BR-ACC-04 |
| deactivated_at | DATETIME | Ya | NULL | |
| deactivation_reason | VARCHAR(255) | Ya | NULL | |
| auth_version | INT UNSIGNED | | 1 | Dinaikkan saat ganti password, reset password, atau nonaktif; session dengan versi lama dianggap tidak valid (SEC-AUTH-08) |
| failed_login_count | TINYINT UNSIGNED | | 0 | Counter gagal berturut-turut |
| locked_until | DATETIME | Ya | NULL | Akhir cooldown 3 menit |
| last_login_at | DATETIME | Ya | NULL | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.3 `member_profiles`

Data pribadi member, relasi satu-satu dengan `users`. Baris dibuat saat registrasi.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| user_id | BIGINT UNSIGNED | | | PK, FK `users.id` |
| phone | VARCHAR(20) | | | Format dinormalisasi `+628...` |
| gender | ENUM('female','male') | | | BR-REG-05 |
| birth_date | DATE | Ya | NULL | Wajib sebelum checkout |
| address | VARCHAR(255) | Ya | NULL | Wajib sebelum checkout |
| emergency_contact_name | VARCHAR(100) | Ya | NULL | Wajib sebelum checkout |
| emergency_contact_phone | VARCHAR(20) | Ya | NULL | Wajib sebelum checkout |
| photo_path | VARCHAR(255) | Ya | NULL | Path relatif storage privat |
| health_notes | TEXT | Ya | NULL | Data sensitif (BR-ACC-06) |
| profile_completed_at | DATETIME | Ya | NULL | Diisi saat seluruh field wajib checkout lengkap (BR-ACC-02) |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.4 `email_verification_tokens`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| email | VARCHAR(150) | | | Email yang diverifikasi; berbeda dari `users.email` saat proses ubah email |
| token_hash | CHAR(64) | | | Unique, SHA-256 dari token acak |
| expires_at | DATETIME | | | 24 jam |
| used_at | DATETIME | Ya | NULL | Sekali pakai |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |

Saat token baru dibuat, token lama milik user yang belum dipakai ditandai `used_at` agar hanya satu token yang berlaku.

### 4.5 `password_reset_tokens`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| token_hash | CHAR(64) | | | Unique |
| requested_ip | VARCHAR(45) | | | IPv4 atau IPv6 |
| expires_at | DATETIME | | | 60 menit |
| used_at | DATETIME | Ya | NULL | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |

### 4.6 `login_attempts`

Append-only. Dipakai untuk audit dan perhitungan blokir per IP.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | Ya | NULL | FK `users.id`; NULL bila email tidak terdaftar |
| email | VARCHAR(150) | | | Email yang dicoba |
| ip_address | VARCHAR(45) | | | |
| user_agent | VARCHAR(255) | Ya | NULL | Dipotong 255 karakter |
| is_successful | TINYINT(1) | | 0 | |
| attempted_at | DATETIME | | CURRENT_TIMESTAMP | |

Blokir IP dihitung dari `COUNT(*)` percobaan gagal per `ip_address` dalam 15 menit terakhir.

### 4.7 `rate_limits`

Penghitung fixed window untuk endpoint selain login (SEC-ADD-01).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| limiter_key | CHAR(64) | | | Unique, SHA-256 dari `aksi|ip` |
| hits | INT UNSIGNED | | 0 | |
| window_started_at | DATETIME | | | |
| blocked_until | DATETIME | Ya | NULL | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.8 `class_categories`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| name | VARCHAR(60) | | | Unique |
| slug | VARCHAR(80) | | | Unique |
| description | VARCHAR(500) | Ya | NULL | |
| image_path | VARCHAR(255) | Ya | NULL | Storage publik |
| sort_order | SMALLINT UNSIGNED | | 0 | Urutan tampil |
| is_active | TINYINT(1) | | 1 | BR-MST-03 |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.9 `instructors`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| name | VARCHAR(100) | | | |
| slug | VARCHAR(120) | | | Unique |
| specialization | VARCHAR(150) | | | Contoh: "Yoga & Pilates" |
| bio | VARCHAR(1000) | Ya | NULL | |
| photo_path | VARCHAR(255) | Ya | NULL | Storage publik |
| is_active | TINYINT(1) | | 1 | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.10 `gym_classes`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| category_id | INT UNSIGNED | | | FK `class_categories.id` (BR-CLS-01) |
| default_instructor_id | INT UNSIGNED | Ya | NULL | FK `instructors.id` |
| name | VARCHAR(100) | | | |
| slug | VARCHAR(120) | | | Unique |
| summary | VARCHAR(255) | | | Ringkasan untuk kartu kelas |
| description | TEXT | | | Teks biasa |
| image_path | VARCHAR(255) | Ya | NULL | Storage publik |
| difficulty | ENUM('beginner','intermediate','advanced','all_levels') | | 'all_levels' | |
| duration_minutes | SMALLINT UNSIGNED | | 60 | CHECK 15–240 |
| default_capacity | SMALLINT UNSIGNED | | 20 | CHECK 1–500 |
| is_women_only | TINYINT(1) | | 0 | BR-CLS-02 |
| is_featured | TINYINT(1) | | 0 | BR-PUB-01 |
| is_active | TINYINT(1) | | 1 | BR-MST-06 |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.11 `class_schedules`

Pola mingguan berulang (BR-CLS-03).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| class_id | INT UNSIGNED | | | FK `gym_classes.id` |
| branch_id | INT UNSIGNED | | | FK `branches.id` |
| instructor_id | INT UNSIGNED | | | FK `instructors.id` |
| day_of_week | TINYINT UNSIGNED | | | ISO-8601: 1 = Senin ... 7 = Minggu; CHECK 1–7 |
| start_time | TIME | | | |
| end_time | TIME | | | CHECK `end_time > start_time` |
| capacity | SMALLINT UNSIGNED | | | Disalin dari kapasitas default kelas, dapat diubah; CHECK 1–500 |
| effective_from | DATE | | | Tanggal mulai berlaku |
| effective_until | DATE | Ya | NULL | NULL = tanpa batas; CHECK `effective_until >= effective_from` |
| is_active | TINYINT(1) | | 1 | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.12 `class_sessions`

Sesi per tanggal, unit pendaftaran dan kapasitas. Data kelas, instruktur, dan kapasitas **disalin dari jadwal** saat sesi dibuat, sehingga perubahan pola jadwal tidak mengubah sesi yang sudah memiliki pendaftar (BR-CLS-07).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| schedule_id | INT UNSIGNED | | | FK `class_schedules.id` |
| class_id | INT UNSIGNED | | | FK `gym_classes.id` |
| branch_id | INT UNSIGNED | | | FK `branches.id` |
| instructor_id | INT UNSIGNED | | | FK `instructors.id`; dapat diganti per sesi (BR-CLS-08) |
| session_date | DATE | | | |
| starts_at | DATETIME | | | |
| ends_at | DATETIME | | | CHECK `ends_at > starts_at` |
| capacity | SMALLINT UNSIGNED | | | Override per sesi (BR-CLS-05); CHECK `capacity >= registered_count` (BR-CLS-06) |
| registered_count | SMALLINT UNSIGNED | | 0 | Jumlah pendaftaran berstatus `registered`; diperbarui dalam transaction yang sama dengan pendaftaran |
| status | ENUM('scheduled','cancelled') | | 'scheduled' | Status `completed` adalah status turunan (lihat Bagian 7) |
| cancellation_reason | VARCHAR(255) | Ya | NULL | BR-CLS-09 |
| cancelled_at | DATETIME | Ya | NULL | |
| cancelled_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

`class_id` dan `branch_id` adalah denormalisasi yang disengaja: sesi bersifat snapshot, dan kedua kolom paling sering dipakai untuk filter jadwal publik serta laporan.

### 4.13 `class_registrations`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| session_id | BIGINT UNSIGNED | | | FK `class_sessions.id` |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| membership_id | BIGINT UNSIGNED | | | FK `memberships.id`; membership yang memberi hak akses |
| status | ENUM('registered','cancelled_by_member','cancelled_by_gym') | | 'registered' | Status `completed` adalah status turunan |
| active_marker | TINYINT UNSIGNED | Ya | GENERATED | `STORED`: bernilai 1 bila `status = 'registered'`, selain itu NULL |
| registered_at | DATETIME | | CURRENT_TIMESTAMP | |
| cancelled_at | DATETIME | Ya | NULL | |
| cancellation_reason | VARCHAR(255) | Ya | NULL | Diisi untuk `cancelled_by_gym` |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Unique `(session_id, user_id, active_marker)` mencegah dua pendaftaran aktif pada sesi yang sama, sementara riwayat pembatalan tetap tersimpan dan member dapat mendaftar ulang (BR-REG-09, BR-REG-13). Unique index mengizinkan banyak baris dengan `active_marker = NULL`.

### 4.14 `membership_plans`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| category_id | INT UNSIGNED | | | FK `class_categories.id` |
| duration_months | TINYINT UNSIGNED | | | CHECK IN (1, 3, 6, 12) |
| price | INT UNSIGNED | | | CHECK > 0 |
| is_active | TINYINT(1) | | 1 | BR-MST-04 |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Unique `(category_id, duration_months)`. Nama paket ditampilkan dari kategori dan durasi (contoh: "Yoga — 3 Bulan"), sehingga tidak disimpan terpisah.

### 4.15 `memberships`

Satu baris per member per kategori (BR-MEM-04). Baris dibuat saat pembayaran pertama untuk kategori tersebut disetujui.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| category_id | INT UNSIGNED | | | FK `class_categories.id` |
| starts_on | DATE | | | Tanggal mulai periode pertama |
| ends_on | DATE | | | Tanggal berakhir periode terakhir; diperbarui setiap approve |
| suspended_at | DATETIME | Ya | NULL | NULL = tidak di-suspend (BR-MEM-13) |
| suspended_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| suspension_reason | VARCHAR(255) | Ya | NULL | |
| reminder_h7_sent_for | DATE | Ya | NULL | Nilai `ends_on` saat pengingat H-7 terakhir dikirim; mencegah pengiriman ganda |
| reminder_h1_sent_for | DATE | Ya | NULL | Sama untuk H-1 |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Unique `(user_id, category_id)`. `starts_on` dan `ends_on` adalah cache dari `membership_periods` yang diperbarui dalam transaction approve, agar pengecekan akses dan daftar membership tidak perlu agregasi.

Karena perpanjangan setelah expired dapat menimbulkan jeda (PRD 10.4), hak akses pada suatu tanggal **selalu diverifikasi terhadap `membership_periods`**, bukan hanya rentang `starts_on`–`ends_on`.

### 4.16 `bank_accounts`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| bank_name | VARCHAR(50) | | | |
| account_number | VARCHAR(30) | | | Hanya digit |
| account_holder | VARCHAR(100) | | | |
| sort_order | SMALLINT UNSIGNED | | 0 | |
| is_active | TINYINT(1) | | 1 | BR-MST-05 |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Unique `(bank_name, account_number)`.

### 4.17 `payments`

Satu baris per transaksi. Data paket dan rekening **disalin saat checkout** (BR-PAY-03) agar riwayat tetap akurat walaupun data master diubah.

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| invoice_number | VARCHAR(30) | | | Unique, format `HG-YYYYMM-XXXXXX` dengan 6 karakter acak (BR-PAY-20) |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| plan_id | INT UNSIGNED | | | FK `membership_plans.id` |
| category_id | INT UNSIGNED | | | FK `class_categories.id`; disalin dari paket, dipakai untuk aturan satu transaksi berjalan per kategori |
| membership_id | BIGINT UNSIGNED | Ya | NULL | FK `memberships.id`; diisi saat approve |
| bank_account_id | INT UNSIGNED | | | FK `bank_accounts.id` |
| bank_name | VARCHAR(50) | | | Snapshot |
| bank_account_number | VARCHAR(30) | | | Snapshot |
| bank_account_holder | VARCHAR(100) | | | Snapshot |
| duration_months | TINYINT UNSIGNED | | | Snapshot; CHECK IN (1, 3, 6, 12) |
| amount | INT UNSIGNED | | | Snapshot harga; CHECK > 0 |
| status | ENUM('awaiting_upload','pending','approved','rejected','rejected_final','expired','cancelled') | | 'awaiting_upload' | PRD 11.1 |
| running_marker | TINYINT UNSIGNED | Ya | GENERATED | `STORED`: 1 bila status `awaiting_upload`, `pending`, atau `rejected`; selain itu NULL |
| upload_count | TINYINT UNSIGNED | | 0 | CHECK 0–3 (BR-PAY-12) |
| upload_deadline_at | DATETIME | Ya | NULL | Batas unggah 24 jam sejak checkout atau sejak ditolak; NULL saat Pending atau final |
| approved_at | DATETIME | Ya | NULL | |
| approved_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| finalized_at | DATETIME | Ya | NULL | Waktu masuk status final selain Approved (Rejected Final, Expired, Cancelled) |
| created_at | DATETIME | | CURRENT_TIMESTAMP | Waktu checkout |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Unique `(user_id, category_id, running_marker)` menegakkan BR-PAY-05 di level database.

### 4.18 `payment_proofs`

Satu baris per unggahan bukti (BR-PAY-11).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| payment_id | BIGINT UNSIGNED | | | FK `payments.id` |
| attempt_number | TINYINT UNSIGNED | | | CHECK 1–3 |
| file_path | VARCHAR(255) | | | Path relatif storage privat, nama acak |
| file_mime | VARCHAR(50) | | | Hasil deteksi `finfo` |
| file_size | INT UNSIGNED | | | Byte |
| sender_name | VARCHAR(100) | | | |
| sender_bank | VARCHAR(50) | | | |
| transfer_date | DATE | | | |
| transfer_amount | INT UNSIGNED | | | Perbandingan dengan `payments.amount` untuk peringatan (BR-PAY-14) |
| status | ENUM('pending','approved','rejected') | | 'pending' | |
| reviewed_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| reviewed_at | DATETIME | Ya | NULL | |
| rejection_reason | VARCHAR(255) | Ya | NULL | Wajib saat ditolak |
| created_at | DATETIME | | CURRENT_TIMESTAMP | Waktu unggah |

Unique `(payment_id, attempt_number)`.

### 4.19 `membership_periods`

Append-only. Satu baris per periode bulanan (BR-PAY-16).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| membership_id | BIGINT UNSIGNED | | | FK `memberships.id` |
| payment_id | BIGINT UNSIGNED | | | FK `payments.id` |
| period_number | TINYINT UNSIGNED | | | Urutan dalam transaksi, 1–12 |
| starts_on | DATE | | | |
| ends_on | DATE | | | CHECK `ends_on >= starts_on` |
| amount | INT UNSIGNED | | | Pembagian nominal (BR-PAY-17) |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |

Unique `(membership_id, starts_on)` dan unique `(payment_id, period_number)` (BR-PAY-18).

### 4.20 `testimonials`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | | | FK `users.id`, unique (BR-TST-02) |
| rating | TINYINT UNSIGNED | | | CHECK 1–5 |
| content | VARCHAR(500) | | | Teks biasa, 20–500 karakter |
| status | ENUM('pending','approved','rejected') | | 'pending' | BR-TST-04 |
| rejection_reason | VARCHAR(255) | Ya | NULL | |
| is_featured | TINYINT(1) | | 0 | Hanya boleh 1 bila `status = 'approved'`; CHECK `is_featured = 0 OR status = 'approved'` |
| reviewed_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| reviewed_at | DATETIME | Ya | NULL | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

### 4.21 `notifications`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| user_id | BIGINT UNSIGNED | | | FK `users.id` |
| type | VARCHAR(50) | | | Kode notifikasi, contoh `payment_approved` (PRD Bagian 12) |
| title | VARCHAR(150) | | | |
| body | VARCHAR(500) | | | |
| link_path | VARCHAR(255) | Ya | NULL | Path internal aplikasi, bukan URL eksternal |
| dedupe_key | VARCHAR(120) | Ya | NULL | Unique; mencegah notifikasi ganda, contoh `membership:12:h7:2027-02-04` |
| read_at | DATETIME | Ya | NULL | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |

### 4.22 `activity_logs`

Append-only. Aplikasi tidak menyediakan update maupun delete (PRD 8.10).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | | AI | PK |
| actor_id | BIGINT UNSIGNED | Ya | NULL | FK `users.id`; NULL untuk aksi sistem atau pengunjung |
| actor_role | ENUM('member','admin','system','guest') | | | Snapshot role |
| action | VARCHAR(60) | | | Contoh `payment.approved`, `membership.suspended` |
| subject_type | VARCHAR(60) | Ya | NULL | Contoh `payment` |
| subject_id | BIGINT UNSIGNED | Ya | NULL | |
| description | VARCHAR(255) | | | Ringkasan untuk dibaca admin |
| metadata | JSON | Ya | NULL | Detail perubahan; tidak pernah berisi password, token, atau isi catatan kesehatan |
| ip_address | VARCHAR(45) | Ya | NULL | |
| user_agent | VARCHAR(255) | Ya | NULL | |
| created_at | DATETIME | | CURRENT_TIMESTAMP | |

`subject_type` dan `subject_id` bersifat polimorfik tanpa foreign key, karena log harus tetap ada walaupun subjeknya dihapus.

### 4.23 `gym_settings`

Key-value untuk konten dan informasi gym (PRD 8.9).

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| setting_key | VARCHAR(80) | | | PK, contoh `contact.whatsapp` |
| setting_value | TEXT | Ya | NULL | |
| updated_by | BIGINT UNSIGNED | Ya | NULL | FK `users.id` |
| updated_at | DATETIME | | CURRENT_TIMESTAMP ON UPDATE | |

Daftar key yang diizinkan didefinisikan di kode beserta aturan validasinya; key di luar daftar ditolak.

### 4.24 `schema_migrations`

| Kolom | Tipe | N | D | Keterangan |
|---|---|---|---|---|
| id | INT UNSIGNED | | AI | PK |
| migration | VARCHAR(150) | | | Unique, nama file migration |
| batch | INT UNSIGNED | | | |
| executed_at | DATETIME | | CURRENT_TIMESTAMP | |

---

## 5. Relasi dan Aturan Foreign Key

Prinsip:

- **ON DELETE RESTRICT** untuk data bisnis dan data master, sesuai BR-MST-01: data yang sudah direferensikan tidak dapat dihapus.
- **ON DELETE CASCADE** hanya untuk data turunan milik user yang tidak bermakna tanpa induknya (token, profil, notifikasi). Dalam praktiknya user tidak pernah dihapus melalui aplikasi.
- **ON DELETE SET NULL** untuk kolom pencatat pelaku yang opsional dan log.
- **ON UPDATE CASCADE** pada seluruh foreign key; primary key tidak pernah diubah oleh aplikasi sehingga aturan ini hanya pengaman.

| Tabel | Kolom | Referensi | Kardinalitas | ON DELETE |
|---|---|---|---|---|
| member_profiles | user_id | users.id | 1 : 0..1 | CASCADE |
| email_verification_tokens | user_id | users.id | 1 : N | CASCADE |
| password_reset_tokens | user_id | users.id | 1 : N | CASCADE |
| login_attempts | user_id | users.id | 1 : N | SET NULL |
| notifications | user_id | users.id | 1 : N | CASCADE |
| activity_logs | actor_id | users.id | 1 : N | SET NULL |
| testimonials | user_id | users.id | 1 : 0..1 | RESTRICT |
| testimonials | reviewed_by | users.id | 1 : N | SET NULL |
| gym_settings | updated_by | users.id | 1 : N | SET NULL |
| gym_classes | category_id | class_categories.id | 1 : N | RESTRICT |
| gym_classes | default_instructor_id | instructors.id | 1 : N | RESTRICT |
| class_schedules | class_id | gym_classes.id | 1 : N | RESTRICT |
| class_schedules | branch_id | branches.id | 1 : N | RESTRICT |
| class_schedules | instructor_id | instructors.id | 1 : N | RESTRICT |
| class_sessions | schedule_id | class_schedules.id | 1 : N | RESTRICT |
| class_sessions | class_id | gym_classes.id | 1 : N | RESTRICT |
| class_sessions | branch_id | branches.id | 1 : N | RESTRICT |
| class_sessions | instructor_id | instructors.id | 1 : N | RESTRICT |
| class_sessions | cancelled_by | users.id | 1 : N | SET NULL |
| class_registrations | session_id | class_sessions.id | 1 : N | RESTRICT |
| class_registrations | user_id | users.id | 1 : N | RESTRICT |
| class_registrations | membership_id | memberships.id | 1 : N | RESTRICT |
| membership_plans | category_id | class_categories.id | 1 : N | RESTRICT |
| memberships | user_id | users.id | 1 : N | RESTRICT |
| memberships | category_id | class_categories.id | 1 : N | RESTRICT |
| memberships | suspended_by | users.id | 1 : N | SET NULL |
| payments | user_id | users.id | 1 : N | RESTRICT |
| payments | plan_id | membership_plans.id | 1 : N | RESTRICT |
| payments | category_id | class_categories.id | 1 : N | RESTRICT |
| payments | membership_id | memberships.id | 1 : N | RESTRICT |
| payments | bank_account_id | bank_accounts.id | 1 : N | RESTRICT |
| payments | approved_by | users.id | 1 : N | SET NULL |
| payment_proofs | payment_id | payments.id | 1 : 1..3 | RESTRICT |
| payment_proofs | reviewed_by | users.id | 1 : N | SET NULL |
| membership_periods | membership_id | memberships.id | 1 : N | RESTRICT |
| membership_periods | payment_id | payments.id | 1 : 1..12 | RESTRICT |

Penghapusan sesi yang belum memiliki pendaftaran (misalnya saat pola jadwal diubah) diizinkan karena tidak ada baris `class_registrations` yang menghalangi.

---

## 6. Business Rules di Level Database

Aturan bisnis ditegakkan berlapis: validasi di Service, lalu constraint database sebagai pengaman terakhir terhadap race condition dan bug.

| Business Rule | Penegakan Database | Penegakan Aplikasi |
|---|---|---|
| BR-ACC-01 Email unik | Unique `users.email` dengan collation `_ci` | Normalisasi huruf kecil |
| BR-MEM-04 Satu membership per kategori | Unique `memberships(user_id, category_id)` | Upsert saat approve |
| BR-MEM-06 Durasi tertentu | CHECK `duration_months IN (1,3,6,12)` | Validator |
| BR-PAY-05 Satu transaksi berjalan per kategori | Unique `payments(user_id, category_id, running_marker)` | Pengecekan sebelum checkout dengan pesan yang jelas |
| BR-PAY-12 Maksimal 3 unggahan | CHECK `upload_count <= 3`, CHECK `attempt_number BETWEEN 1 AND 3`, unique `(payment_id, attempt_number)` | Service menolak unggahan keempat |
| BR-PAY-18 Tidak ada periode ganda | Unique `membership_periods(membership_id, starts_on)` | Tanggal mulai dihitung dari `MAX(ends_on)` di bawah lock baris membership |
| Approved ganda pada transaksi yang sama | Unique `membership_periods(payment_id, period_number)` | Transisi status dengan `SELECT ... FOR UPDATE` dan pengecekan status `pending` |
| BR-CLS-06 Kapasitas tidak di bawah pendaftar | CHECK `capacity >= registered_count` | Validator form kapasitas |
| BR-REG-08 Tidak overbooking | CHECK `capacity >= registered_count` | Lock baris sesi, cek slot, insert, increment counter dalam satu transaction |
| BR-REG-09 Tidak daftar ganda | Unique `class_registrations(session_id, user_id, active_marker)` | Pengecekan sebelum insert |
| BR-REG-10 Tidak bentrok | — (tidak dapat diekspresikan dengan constraint) | Lock baris `users` milik member, lalu cek tumpang tindih `starts_at`/`ends_at` terhadap pendaftaran aktif |
| BR-TST-02 Satu testimoni per member | Unique `testimonials.user_id` | Form edit bila sudah ada |
| BR-TST-05 Featured hanya Approved | CHECK `is_featured = 0 OR status = 'approved'` | Reset featured saat testimoni diubah |
| Kombinasi paket unik | Unique `membership_plans(category_id, duration_months)` | Validator |
| Sesi tidak dibuat ganda dari jadwal | Unique `class_sessions(schedule_id, session_date)` | Generator sesi idempoten |
| Rating 1–5 | CHECK | Validator |

---

## 7. Status Turunan

Agar aplikasi tetap benar tanpa cron (PRD 11.6, NFR-06), beberapa status **tidak disimpan**, melainkan dihitung dari data waktu saat dibaca. Dengan begitu, data tidak pernah "basi" walaupun tidak ada proses terjadwal.

| Status | Rumus |
|---|---|
| Sesi `completed` | `status = 'scheduled' AND ends_at <= NOW()` |
| Pendaftaran `completed` | `status = 'registered'` dan sesinya `completed` |
| Membership `suspended` | `suspended_at IS NOT NULL` |
| Membership `active` | Tidak di-suspend dan ada baris `membership_periods` dengan `starts_on <= CURDATE() <= ends_on` |
| Membership `expired` | Tidak di-suspend dan tidak ada periode yang mencakup hari ini |

Status transaksi `expired` **disimpan**, karena memengaruhi unique constraint transaksi berjalan. Perubahannya dilakukan dengan dua cara yang saling melengkapi:

1. **Lazy**: sebelum membaca atau membuat transaksi milik member, aplikasi menjalankan `UPDATE payments SET status = 'expired' ... WHERE upload_deadline_at < NOW() AND status IN ('awaiting_upload','rejected')` untuk member tersebut.
2. **Opsional**: perintah CLI yang sama dapat dijadwalkan dengan cron untuk seluruh transaksi.

---

## 8. Operasi dengan Database Transaction

| Operasi | Tabel yang Terlibat | Lock |
|---|---|---|
| Registrasi member | `users`, `member_profiles`, `email_verification_tokens` | — |
| Checkout | `payments` | Unique constraint transaksi berjalan |
| Unggah bukti | `payments`, `payment_proofs` | `payments` FOR UPDATE |
| Approve pembayaran | `payments`, `payment_proofs`, `memberships`, `membership_periods`, `notifications`, `activity_logs` | `payments` FOR UPDATE, lalu `memberships` FOR UPDATE |
| Reject pembayaran | `payments`, `payment_proofs`, `notifications`, `activity_logs` | `payments` FOR UPDATE |
| Daftar sesi | `class_sessions`, `class_registrations` | `users` FOR UPDATE (bentrok), lalu `class_sessions` FOR UPDATE (kapasitas) |
| Batal daftar sesi | `class_registrations`, `class_sessions` | `class_sessions` FOR UPDATE |
| Batalkan sesi oleh admin | `class_sessions`, `class_registrations`, `notifications`, `activity_logs` | `class_sessions` FOR UPDATE |
| Suspend membership | `memberships`, `class_registrations`, `class_sessions`, `notifications`, `activity_logs` | `memberships` FOR UPDATE |
| Nonaktifkan member | `users`, `class_registrations`, `class_sessions`, `activity_logs` | `users` FOR UPDATE |
| Reset atau ubah password | `users`, `password_reset_tokens` | `users` FOR UPDATE |

Urutan lock selalu konsisten (**users → payments → memberships → class_sessions**) untuk mencegah deadlock. Email dikirim **setelah commit**.

### 8.1 Langkah Approve Pembayaran

1. `SELECT ... FROM payments WHERE id = ? FOR UPDATE`; batalkan bila status bukan `pending`.
2. Upsert `memberships` untuk `(user_id, category_id)`, lalu kunci barisnya dengan `FOR UPDATE`.
3. Tentukan tanggal mulai:
   - Bila `MAX(membership_periods.ends_on) >= CURDATE()`: hari setelah `MAX(ends_on)` (BR-MEM-09).
   - Selain itu: `CURDATE()` (BR-MEM-08).
4. Buat N baris `membership_periods` sesuai BR-MEM-10 dan BR-PAY-17.
5. Perbarui `memberships.starts_on` (bila baru) dan `memberships.ends_on`; reset penanda pengingat.
6. Perbarui `payments` (status, `approved_at`, `approved_by`, `membership_id`, `upload_deadline_at = NULL`) dan `payment_proofs` (status, reviewer).
7. Insert `notifications` dan `activity_logs`.
8. Commit, lalu kirim email.

### 8.2 Langkah Daftar Sesi

1. `SELECT ... FROM users WHERE id = ? FOR UPDATE`.
2. Validasi BR-REG-02 sampai BR-REG-06 dan BR-REG-10.
3. `SELECT ... FROM class_sessions WHERE id = ? FOR UPDATE`.
4. Tolak bila `registered_count >= capacity` atau sesi dibatalkan.
5. Insert `class_registrations`.
6. `UPDATE class_sessions SET registered_count = registered_count + 1`.
7. Commit.

---

## 9. Index

Selain primary key, unique, dan index foreign key yang dibuat otomatis oleh InnoDB:

| Tabel | Index | Kegunaan |
|---|---|---|
| users | `(role, is_active)` | Daftar member dan admin |
| login_attempts | `(ip_address, attempted_at)` | Blokir per IP |
| login_attempts | `(email, attempted_at)` | Audit per email |
| email_verification_tokens | `(user_id, used_at)` | Invalidasi token lama |
| password_reset_tokens | `(user_id, used_at)` | Invalidasi token lama |
| gym_classes | `(is_active, is_featured)` | Featured Classes |
| gym_classes | `(category_id, is_active)` | Class Catalog per kategori |
| class_schedules | `(is_active, day_of_week)` | Generator sesi |
| class_sessions | `(starts_at, status)` | Jadwal 7 hari ke depan |
| class_sessions | `(class_id, starts_at)` | Sesi per kelas |
| class_registrations | `(user_id, status)` | Kelas Saya dan pengecekan bentrok |
| class_registrations | `(session_id, status)` | Daftar peserta sesi |
| class_registrations | `(registered_at)` | Popular Classes 30 hari dan laporan |
| memberships | `(ends_on)` | Pengingat dan membership yang akan berakhir |
| membership_periods | `(membership_id, starts_on, ends_on)` | Pengecekan akses pada tanggal tertentu |
| membership_periods | `(starts_on)` | Laporan Pendapatan Per Periode |
| payments | `(status, created_at)` | Daftar verifikasi admin |
| payments | `(user_id, created_at)` | Riwayat pembayaran member |
| payments | `(approved_at)` | Laporan Kas Diterima |
| payments | `(status, upload_deadline_at)` | Expired lazy dan CLI |
| payment_proofs | `(payment_id, status)` | Detail transaksi |
| notifications | `(user_id, read_at)` | Jumlah notifikasi belum dibaca |
| notifications | `(user_id, created_at)` | Daftar notifikasi |
| testimonials | `(status, is_featured)` | Testimoni homepage |
| activity_logs | `(created_at)` | Filter tanggal |
| activity_logs | `(actor_id, created_at)` | Filter pelaku |
| activity_logs | `(subject_type, subject_id)` | Riwayat per subjek |
| activity_logs | `(action, created_at)` | Filter jenis aksi |

---

## 10. Data Awal (Seeder)

| Seeder | Isi |
|---|---|
| Admin | Satu akun admin dengan email dan password dari `.env`; seeder gagal bila nilai tidak diisi |
| Branch | Satu cabang utama Hihu Gym |
| Gym Settings | Nilai default seluruh key pengaturan |
| Kategori | Yoga, Pilates, Zumba, Strength Training, HIIT, Cardio, Gym Workout |
| Kelas | Contoh 2 kelas per kategori; seluruh kelas kategori Yoga dan Pilates `is_women_only = 1` (BR-CLS-02) |
| Instruktur | Contoh instruktur dengan spesialisasi |
| Jadwal | Contoh pola mingguan untuk setiap kelas |
| Paket | 4 durasi per kategori dengan harga contoh |
| Rekening | Contoh rekening BCA, Mandiri, dan BRI dengan data fiktif |
| Demo (khusus development) | Member contoh, transaksi berbagai status, pendaftaran, dan testimoni; tidak dijalankan di production |

---

## 11. Keputusan Desain yang Perlu Disetujui

| No | Keputusan | Alasan |
|---|---|---|
| D-01 | Nama tabel kelas adalah `gym_classes` | `class` adalah kata kunci PHP dan membingungkan di kode |
| D-02 | Data pribadi member dipisah ke `member_profiles` | Admin tidak memiliki data profil; tabel `users` tetap ramping untuk autentikasi |
| D-03 | Nominal disimpan sebagai `INT UNSIGNED` Rupiah utuh | Rupiah tidak memakai desimal; menghindari kesalahan pembulatan |
| D-04 | Data paket dan rekening disalin ke `payments` | Riwayat transaksi tetap akurat walaupun data master diubah |
| D-05 | Data jadwal disalin ke `class_sessions` | Menegakkan BR-CLS-07 dan memungkinkan ganti instruktur per sesi |
| D-06 | Status `completed` dan status membership dihitung, bukan disimpan | Benar tanpa cron dan tidak pernah basi |
| D-07 | Kolom generated `active_marker` dan `running_marker` dengan unique index | Menegakkan "satu aktif" di database sambil menyimpan riwayat |
| D-08 | Invalidasi session melalui `users.auth_version` | Tidak memerlukan tabel session di database |
| D-09 | `gym_settings` berbentuk key-value | Konten gym fleksibel tanpa migration setiap ada field baru |
| D-10 | Riwayat suspend disimpan di `activity_logs` | Menghindari tabel tambahan untuk kebutuhan yang jarang dibaca |
| D-11 | Semua waktu disimpan dalam WIB | Aplikasi satu zona waktu; perhitungan tanggal membership lebih sederhana |
| D-12 | Tabel kategori kelas sekaligus menjadi unit membership | Sesuai keputusan membership per kategori |
