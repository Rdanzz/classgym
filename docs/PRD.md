# Product Requirements Document — Hihu Gym Class Management System

| Atribut | Nilai |
|---|---|
| Produk | Hihu Gym — Gym Class Management System |
| Versi Dokumen | 1.0 (Draft untuk persetujuan) |
| Tanggal | 28 November 2026 |
| Status | Menunggu persetujuan |
| Fase | PHASE 2 — Product Requirements Document |

---

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Tujuan dan Metrik Keberhasilan](#2-tujuan-dan-metrik-keberhasilan)
3. [Pengguna dan Role](#3-pengguna-dan-role)
4. [Scope MVP](#4-scope-mvp)
5. [Fitur Website Publik](#5-fitur-website-publik)
6. [Fitur Akun dan Autentikasi](#6-fitur-akun-dan-autentikasi)
7. [Fitur Dashboard Member](#7-fitur-dashboard-member)
8. [Fitur Dashboard Admin](#8-fitur-dashboard-admin)
9. [Business Rules](#9-business-rules)
10. [Alur Bisnis Utama](#10-alur-bisnis-utama)
11. [Siklus Status](#11-siklus-status)
12. [Notifikasi](#12-notifikasi)
13. [Laporan](#13-laporan)
14. [Kebutuhan Keamanan](#14-kebutuhan-keamanan)
15. [Error Handling](#15-error-handling)
16. [Kebutuhan UI/UX](#16-kebutuhan-uiux)
17. [Kebutuhan Non-Fungsional](#17-kebutuhan-non-fungsional)
18. [Strategi Testing](#18-strategi-testing)
19. [Di Luar Scope MVP](#19-di-luar-scope-mvp)
20. [Glosarium](#20-glosarium)
21. [Log Keputusan](#21-log-keputusan)

---

## 1. Ringkasan Produk

Hihu Gym Class Management System adalah aplikasi web untuk mengelola kelas, jadwal, membership, dan pembayaran di Hihu Gym, sebuah gym umum dengan banyak kelas olahraga yang menyasar perempuan sebagai target utama namun terbuka untuk semua gender.

Aplikasi memiliki tiga area:

| Area | Pengguna | Fungsi Utama |
|---|---|---|
| Website Publik | Pengunjung | Melihat informasi gym, kelas, jadwal, instruktur, dan harga membership |
| Dashboard Member | Member | Membeli membership, mengunggah bukti transfer, mendaftar sesi kelas, memantau status |
| Dashboard Admin | Admin | Mengelola master data, memverifikasi pembayaran, mengelola membership, melihat laporan |

Model bisnis inti:

- Member membeli **membership per kategori kelas** (misalnya Yoga atau Gym Workout) dengan durasi **1, 3, 6, atau 12 bulan**.
- Selama membership aktif, member dapat mengikuti **sesi kelas dalam kategori tersebut tanpa batas jumlah**, selama kapasitas sesi tersedia.
- Pembayaran dilakukan melalui **transfer bank manual** dan membership **hanya aktif setelah diverifikasi admin**.

---

## 2. Tujuan dan Metrik Keberhasilan

### 2.1 Tujuan Bisnis

| Kode | Tujuan |
|---|---|
| G-01 | Calon member dapat menemukan kelas dan harga tanpa perlu menghubungi gym |
| G-02 | Member dapat membeli dan memperpanjang membership secara mandiri |
| G-03 | Admin dapat memverifikasi pembayaran dengan cepat dan akurat |
| G-04 | Kapasitas kelas terkelola tanpa overbooking |
| G-05 | Pemilik gym memiliki laporan pendapatan dan aktivitas yang akurat per bulan |

### 2.2 Metrik Keberhasilan

| Metrik | Target |
|---|---|
| Overbooking sesi kelas | 0 kasus |
| Pembayaran Approved ganda untuk periode yang sama | 0 kasus |
| Akses data member lain oleh member (IDOR) | 0 kasus |
| Waktu verifikasi pembayaran oleh admin | Maksimal 1×24 jam (target operasional) |
| Kesesuaian total laporan pendapatan dengan total transaksi Approved | 100% |

---

## 3. Pengguna dan Role

Sistem memiliki **dua role**: **Member** dan **Admin**. Pengunjung yang belum login bukan role, melainkan pengguna anonim dengan akses terbatas ke website publik.

### 3.1 Pengunjung (Belum Login)

- Mengakses seluruh halaman website publik.
- Melihat kelas, jadwal, instruktur, harga, dan testimoni.
- Melakukan registrasi, login, dan lupa password.
- Diarahkan ke halaman login ketika menekan **Join Class** atau memilih paket membership.

### 3.2 Member

- Seluruh akses pengunjung.
- Mengelola profil dan password sendiri.
- Membeli dan memperpanjang membership.
- Mengunggah bukti transfer.
- Mendaftar dan membatalkan pendaftaran sesi kelas.
- Melihat riwayat pembayaran, membership, dan kelas.
- Menerima notifikasi.
- Menulis satu testimoni (jika pernah memiliki membership Approved).
- **Hanya dapat mengakses data miliknya sendiri.**

### 3.3 Admin

- Mengakses dashboard admin.
- Mengelola seluruh master data, pembayaran, membership, member, testimoni, dan pengaturan gym.
- Mengelola akun admin lain.
- Melihat laporan dan activity log.
- Semua admin memiliki hak akses yang sama.

### 3.4 Aturan Role

| Kode | Aturan |
|---|---|
| R-01 | Registrasi publik selalu menghasilkan role Member |
| R-02 | Akun admin pertama dibuat melalui seeder |
| R-03 | Admin dapat membuat, menonaktifkan, dan mereset password akun admin lain |
| R-04 | Admin tidak dapat menonaktifkan akunnya sendiri |
| R-05 | Sistem harus selalu memiliki minimal satu admin aktif |
| R-06 | Member tidak dapat mengakses halaman atau endpoint admin |
| R-07 | Admin tidak menggunakan dashboard member dan tidak dapat membeli membership |
| R-08 | Instruktur tidak memiliki akun login; datanya dikelola admin |

---

## 4. Scope MVP

### 4.1 Termasuk dalam MVP

| Modul | Cakupan |
|---|---|
| Website Publik | Homepage, About Us, Class Catalog, Class Detail, Schedule, Instructor, Membership Pricing, Contact Us |
| Autentikasi | Registrasi, verifikasi email, login, logout, lupa password, reset password, proteksi brute force |
| Profil Member | Profil dasar, kelengkapan profil, foto, catatan kesehatan, ubah password, ubah email |
| Membership | Paket per kategori × durasi, checkout, perpanjangan, periode bulanan, expired, suspend |
| Pembayaran | Transfer manual, multi rekening, unggah bukti, unggah ulang, verifikasi admin |
| Kelas dan Jadwal | Kategori, kelas, instruktur, jadwal mingguan, sesi per tanggal, kapasitas, penggantian instruktur, pembatalan sesi |
| Pendaftaran Kelas | Daftar per sesi, pembatalan, validasi membership, validasi gender, pencegahan bentrok |
| Testimoni | Ditulis member, dimoderasi admin, featured di homepage |
| Notifikasi | In-app dan email |
| Laporan | Pendapatan, member aktif, pendaftaran kelas, export CSV dan PDF |
| Admin | Dashboard statistik, manajemen admin, pengaturan gym, activity log |
| Multi Cabang | Struktur database siap; UI hanya mengelola satu cabang |
| Error Pages | 401, 403, 404, 419, 422, 429, 500 |

### 4.2 Fitur Tambahan yang Disetujui di Luar Brief Awal

| Fitur | Alasan |
|---|---|
| Testimoni ditulis member dan dimoderasi admin | Keputusan requirement gathering (Pertanyaan 32) |
| Verifikasi email | Menjamin email valid untuk notifikasi dan reset password |
| Penggantian instruktur per sesi | Menangani instruktur berhalangan tanpa membatalkan sesi |
| Suspend membership | Implementasi dari "mengelola status membership" |
| Export CSV dan PDF laporan | Keputusan requirement gathering (Pertanyaan 30) |

---

## 5. Fitur Website Publik

Seluruh konten website publik bersifat **dinamis dari database**. Pengunjung dapat melihat semua informasi tanpa login.

### 5.1 Homepage

| Section | Sumber Data | Ketentuan |
|---|---|---|
| Navbar | Pengaturan gym | Logo, menu navigasi, tombol Login/Register atau Dashboard jika sudah login |
| Hero | Pengaturan gym | Headline, subheadline, gambar latar, CTA ke Class Catalog dan Membership Pricing |
| Tentang Singkat | Pengaturan gym | Ringkasan profil gym dan tautan ke About Us |
| Featured Classes | Kelas dengan penanda featured | Dipilih admin; hanya kelas aktif |
| Popular Classes | Dihitung otomatis | Lihat BR-PUB-02 |
| Jadwal Kelas | Sesi 7 hari ke depan | Ringkasan jadwal dengan tautan ke halaman Schedule |
| Instruktur | Instruktur aktif | Foto, nama, spesialisasi |
| Membership Pricing | Paket aktif | Harga per kategori dan durasi |
| Testimonials | Testimoni Approved dan featured | Nama depan, foto profil, rating, isi |
| Call to Action | Statis dengan teks dari pengaturan | Ajakan registrasi |
| Footer | Pengaturan gym | Alamat, kontak, jam operasional, media sosial |

### 5.2 Halaman Lain

| Halaman | Isi |
|---|---|
| About Us | Profil, visi, misi, fasilitas, dan foto gym dari pengaturan gym |
| Class Catalog | Daftar kelas aktif, filter berdasarkan kategori, label "Women Only" untuk kelas khusus perempuan |
| Class Detail | Deskripsi, kategori, instruktur default, durasi sesi, tingkat kesulitan, kapasitas, jadwal mingguan, sesi 7 hari ke depan dengan sisa slot, tombol Join Class |
| Schedule | Kalender atau daftar sesi 7 hari ke depan, filter kategori dan hari, status sisa slot atau "Penuh" |
| Instructor | Daftar instruktur aktif beserta spesialisasi dan kelas yang diajar |
| Membership Pricing | Tabel harga per kategori dan durasi, penanda paket hemat, tombol pilih paket |
| Contact Us | Alamat, nomor WhatsApp (tautan `wa.me`), email, jam operasional, embed Google Maps, media sosial. Tidak ada formulir |
| Login, Register, Forgot Password | Lihat [Bagian 6](#6-fitur-akun-dan-autentikasi) |

### 5.3 Perilaku Tombol Join Class dan Pilih Paket

| Kondisi Pengguna | Perilaku |
|---|---|
| Belum login | Diarahkan ke halaman login, lalu kembali ke halaman asal setelah login berhasil |
| Login, email belum diverifikasi | Ditampilkan pesan untuk memverifikasi email |
| Login, profil belum lengkap | Diarahkan ke halaman lengkapi profil sebelum checkout |
| Login, tidak memiliki membership aktif untuk kategori kelas | Diarahkan ke pilihan paket kategori tersebut |
| Login, membership aktif | Dapat langsung memilih sesi |
| Login sebagai admin | Tombol tidak ditampilkan |

---

## 6. Fitur Akun dan Autentikasi

### 6.1 Registrasi

| Field | Wajib | Validasi |
|---|---|---|
| Nama lengkap | Ya | 3–100 karakter, huruf, spasi, titik, apostrof, tanda hubung |
| Email | Ya | Format email valid, unik, maksimal 150 karakter |
| Nomor telepon/WhatsApp | Ya | Format Indonesia, diawali `08` atau `+628`, 10–15 digit |
| Jenis kelamin | Ya | `female` atau `male` |
| Password | Ya | Minimal 8 karakter, maksimal 72 karakter |
| Konfirmasi password | Ya | Sama dengan password |

Setelah registrasi berhasil:

1. Akun dibuat dengan role Member dan status email belum terverifikasi.
2. Email verifikasi dikirim.
3. Pengguna langsung login dan diarahkan ke dashboard member dengan banner verifikasi email.

### 6.2 Verifikasi Email

- Tautan verifikasi berisi token acak; database hanya menyimpan hash token.
- Token berlaku 24 jam dan hanya dapat digunakan satu kali.
- Member dapat meminta pengiriman ulang dengan rate limit.
- Sebelum email terverifikasi, member dapat login dan melihat dashboard, tetapi **tidak dapat checkout membership maupun mendaftar kelas**.

### 6.3 Login

- Login menggunakan email dan password.
- Pesan gagal bersifat generik: *"Email atau password tidak sesuai."*
- Akun yang dinonaktifkan admin tidak dapat login, dengan pesan generik yang sama.
- Setelah login berhasil, session ID diregenerasi.
- Member diarahkan ke dashboard member; admin diarahkan ke dashboard admin.

### 6.4 Proteksi Brute Force

| Lapisan | Ambang | Akibat |
|---|---|---|
| Per akun | 3 kali gagal berturut-turut | Cooldown 3 menit untuk akun tersebut |
| Per IP | 10 kali gagal dalam 15 menit | Blokir login dari IP tersebut selama 15 menit |

- Counter gagal per akun direset setelah login berhasil atau cooldown berakhir.
- Selama cooldown, respons menampilkan sisa waktu tunggu tanpa mengonfirmasi keberadaan akun.
- Percobaan gagal dicatat (email yang dicoba, IP, user agent, waktu).

### 6.5 Lupa dan Reset Password

1. Member mengisi email di halaman Forgot Password.
2. Sistem selalu menampilkan pesan yang sama: *"Jika email terdaftar, tautan reset telah dikirim."*
3. Tautan reset berisi token acak; database hanya menyimpan hash token.
4. Token berlaku 60 menit dan hanya dapat digunakan satu kali.
5. Setelah reset berhasil, semua session aktif milik akun tersebut diakhiri dan seluruh token reset lain dicabut.

### 6.6 Logout

- Session dihancurkan, cookie session dihapus, dan pengguna diarahkan ke homepage.
- Logout menggunakan metode POST dengan CSRF token.

### 6.7 Profil Member

| Tahap | Field | Wajib |
|---|---|---|
| Registrasi | Nama lengkap, email, telepon, jenis kelamin, password | Ya |
| Sebelum checkout pertama | Tanggal lahir, alamat, nama kontak darurat, telepon kontak darurat | Ya |
| Kapan saja | Foto profil, catatan kesehatan | Tidak |

| Validasi | Ketentuan |
|---|---|
| Tanggal lahir | Tanggal valid, usia minimal 15 tahun |
| Alamat | 10–255 karakter, teks biasa |
| Kontak darurat | Nama 3–100 karakter, telepon format Indonesia |
| Catatan kesehatan | Maksimal 500 karakter, teks biasa |
| Foto profil | JPG, PNG, WEBP, maksimal 1 MB |

### 6.8 Ubah Password dan Email

- Ubah password wajib memasukkan password lama. Setelah berhasil, semua session lain diakhiri.
- Ubah email wajib memasukkan password. Email baru tidak berlaku sampai diverifikasi melalui tautan yang dikirim ke email baru; email lama tetap aktif selama proses verifikasi.
- Jenis kelamin hanya dapat diubah oleh admin.
- Tidak ada fitur hapus akun mandiri.

---

## 7. Fitur Dashboard Member

### 7.1 Navigasi

| Menu | Fungsi |
|---|---|
| Dashboard | Ringkasan |
| Membership | Membership aktif, beli atau perpanjang paket |
| Pembayaran | Daftar transaksi, unggah bukti, riwayat |
| Kelas Saya | Sesi mendatang, riwayat kelas |
| Jadwal | Jadwal sesi yang dapat didaftar |
| Testimoni | Menulis atau mengubah testimoni |
| Notifikasi | Daftar notifikasi |
| Profil | Data pribadi, password, email |

### 7.2 Ringkasan Dashboard

- Banner verifikasi email atau kelengkapan profil apabila belum terpenuhi.
- Kartu membership per kategori: status, tanggal berakhir, sisa hari.
- Transaksi yang membutuhkan tindakan (Awaiting Upload, Rejected).
- Sesi terdekat yang sudah didaftar.
- Aktivitas terbaru: pembayaran, pendaftaran, pembatalan.

### 7.3 Membership dan Checkout

1. Member memilih kategori dan durasi paket.
2. Member memilih rekening tujuan transfer.
3. Sistem membuat transaksi dengan status **Awaiting Upload**, menyalin harga paket, dan menampilkan:
   - Nomor invoice.
   - Nama bank, nomor rekening, dan nama pemilik rekening.
   - Nominal pembayaran.
   - Paket dan durasi.
   - Batas waktu unggah (24 jam).
   - Informasi target verifikasi 1×24 jam.
4. Member melakukan transfer di luar sistem.
5. Member mengunggah bukti transfer.

### 7.4 Unggah Bukti Transfer

| Field | Validasi |
|---|---|
| File bukti | JPG, PNG, atau PDF; maksimal 2 MB |
| Nama pemilik rekening pengirim | 3–100 karakter, teks biasa |
| Bank pengirim | 2–50 karakter, teks biasa |
| Tanggal transfer | Tanggal valid, tidak di masa depan, tidak sebelum tanggal checkout |
| Nominal transfer | Angka bulat positif |

### 7.5 Pembayaran

- Daftar seluruh transaksi milik member beserta statusnya.
- Detail transaksi: paket, nominal, rekening tujuan, riwayat unggahan dan alasan penolakan, periode bulanan (setelah Approved).
- Unggah ulang bukti untuk transaksi Rejected dalam 24 jam sejak ditolak (maksimal total 3 unggahan).
- Batalkan transaksi berstatus Awaiting Upload atau Rejected.

### 7.6 Kelas Saya

- **Sesi Mendatang**: sesi yang didaftar dengan status Registered, beserta tombol batal jika masih memenuhi ketentuan.
- **Riwayat Kelas**: sesi berstatus Completed, Cancelled by Member, dan Cancelled by Gym.

### 7.7 Pendaftaran Sesi

- Member melihat sesi 7 hari ke depan pada kategori yang membershipnya aktif pada tanggal sesi.
- Setiap sesi menampilkan sisa slot atau status "Penuh".
- Sesi yang tidak dapat didaftar menampilkan alasannya (misalnya "Women Only", "Bentrok dengan sesi lain", "Di luar masa aktif").

### 7.8 Testimoni

- Tersedia bagi member yang pernah memiliki membership Approved.
- Satu testimoni per member, dapat diubah.
- Menampilkan status moderasi dan alasan penolakan jika ada.

### 7.9 Notifikasi

- Ikon lonceng dengan jumlah notifikasi belum dibaca.
- Halaman daftar notifikasi, tandai sudah dibaca satu per satu atau semua.

---

## 8. Fitur Dashboard Admin

### 8.1 Navigasi Sidebar

| Grup | Menu |
|---|---|
| Utama | Dashboard |
| Operasional | Pembayaran, Membership, Pendaftaran Kelas, Sesi Kelas |
| Master Data | Kategori Kelas, Kelas, Jadwal, Instruktur, Paket Membership, Rekening Bank |
| Pengguna | Member, Admin |
| Konten | Testimoni, Pengaturan Gym |
| Analitik | Laporan Pendapatan, Laporan Member Aktif, Laporan Pendaftaran Kelas |
| Sistem | Activity Log |

### 8.2 Dashboard Statistik

- Jumlah pembayaran menunggu verifikasi (dengan tautan langsung).
- Jumlah member dengan membership aktif.
- Kas diterima bulan berjalan.
- Jumlah pendaftaran sesi hari ini.
- Grafik kas diterima 6 bulan terakhir.
- Grafik pendaftaran per kategori 30 hari terakhir.
- Daftar sesi hari ini beserta keterisian.
- Membership yang akan berakhir dalam 7 hari.

### 8.3 Manajemen Pembayaran

- Daftar transaksi dengan filter status, kategori, rentang tanggal, dan pencarian nama/email/invoice.
- Detail transaksi: data member, paket, nominal, rekening tujuan, seluruh riwayat unggahan, data pengirim, pratinjau bukti.
- Peringatan apabila nominal yang diinput member berbeda dengan nominal transaksi.
- Aksi **Approve** dengan konfirmasi.
- Aksi **Reject** dengan alasan wajib (10–255 karakter).

### 8.4 Manajemen Membership

- Daftar membership per member per kategori dengan filter status.
- Detail: seluruh periode dan transaksi terkait.
- Aksi **Suspend** dan **Reactivate** dengan alasan wajib.
- Tidak ada aksi untuk mengubah tanggal atau mengaktifkan membership tanpa pembayaran.

### 8.5 Manajemen Member

- Daftar member dengan pencarian dan filter status akun.
- Detail member: profil, catatan kesehatan (akses dicatat di activity log), membership, transaksi, pendaftaran.
- Aksi nonaktifkan dan aktifkan kembali akun dengan alasan wajib.
- Mengubah jenis kelamin member.

### 8.6 Master Data

| Data | Atribut Utama | Ketentuan |
|---|---|---|
| Kategori Kelas | Nama, slug, deskripsi, gambar, status aktif | Kategori adalah unit membership |
| Kelas | Kategori, nama, slug, deskripsi, gambar, instruktur default, durasi menit, tingkat kesulitan, kapasitas default, penanda Women Only, penanda featured, status aktif | |
| Jadwal Mingguan | Kelas, cabang, hari, jam mulai, jam selesai, instruktur, kapasitas, tanggal berlaku mulai dan berakhir, status aktif | Menghasilkan sesi per tanggal |
| Sesi Kelas | Turunan jadwal per tanggal | Ganti instruktur, override kapasitas, batalkan dengan alasan |
| Instruktur | Nama, foto, spesialisasi, bio, status aktif | Tanpa akun login |
| Paket Membership | Kategori, durasi (1/3/6/12 bulan), harga, status aktif | Unik per kategori × durasi |
| Rekening Bank | Nama bank, nomor rekening, nama pemilik, status aktif | Rekening pusat, tidak terikat cabang |

### 8.7 Manajemen Testimoni

- Daftar testimoni dengan filter status.
- Aksi Approve, Reject (alasan opsional), dan tandai featured untuk testimoni Approved.

### 8.8 Manajemen Admin

- Daftar admin.
- Tambah admin (nama, email, password awal).
- Nonaktifkan, aktifkan, dan reset password admin lain.

### 8.9 Pengaturan Gym

- Nama gym, tagline, logo, deskripsi, visi, misi.
- Konten hero dan About Us.
- Alamat, telepon/WhatsApp, email, jam operasional, embed Google Maps, tautan media sosial.
- Data cabang utama.

### 8.10 Activity Log

- Daftar aktivitas penting dengan filter pelaku, jenis aksi, dan rentang tanggal.
- Hanya dapat dibaca, tidak dapat diubah atau dihapus melalui aplikasi.

---

## 9. Business Rules

Setiap business rule memiliki kode unik yang akan dirujuk dalam desain database, implementasi, dan testing.

### 9.1 Membership

| Kode | Aturan |
|---|---|
| BR-MEM-01 | Membership dibeli per **kategori kelas** dan berlaku untuk semua kelas dalam kategori tersebut |
| BR-MEM-02 | Membership aktif memberikan akses **tanpa batas jumlah sesi** pada kategorinya, selama kapasitas sesi tersedia |
| BR-MEM-03 | Satu member boleh memiliki beberapa membership aktif sekaligus untuk **kategori yang berbeda** |
| BR-MEM-04 | Satu member hanya memiliki **satu membership per kategori**; perpanjangan menambah periode pada membership yang sama |
| BR-MEM-05 | Membership berlaku di **semua cabang** |
| BR-MEM-06 | Durasi paket yang tersedia adalah 1, 3, 6, dan 12 bulan; harga ditentukan per kombinasi kategori × durasi |
| BR-MEM-07 | Membership **hanya aktif setelah pembayaran disetujui admin**; unggahan bukti tidak pernah dianggap pembayaran berhasil |
| BR-MEM-08 | Untuk membership baru atau yang sudah expired, periode pertama dimulai pada **tanggal persetujuan** |
| BR-MEM-09 | Untuk perpanjangan saat masih aktif atau masih memiliki periode yang akan datang, periode baru dimulai **satu hari setelah tanggal berakhir periode terakhir** |
| BR-MEM-10 | Satu periode bulanan berakhir satu hari sebelum tanggal yang sama pada bulan berikutnya (contoh: 5 Januari sampai 4 Februari). Jika tanggal yang sama tidak ada pada bulan berikutnya, periode berakhir pada hari terakhir bulan berikutnya (contoh: 31 Januari sampai 28 Februari), dan periode selanjutnya dimulai keesokan harinya |
| BR-MEM-11 | Status membership **Active** apabila tanggal hari ini berada dalam salah satu periode dan membership tidak di-suspend |
| BR-MEM-12 | Status membership **Expired** mulai satu hari setelah tanggal berakhir periode terakhir; **tidak ada masa tenggang** |
| BR-MEM-13 | Admin dapat **suspend** membership dengan alasan wajib; masa aktif tetap berjalan selama suspend |
| BR-MEM-14 | Saat membership di-suspend, seluruh pendaftaran sesi mendatang pada kategori tersebut dibatalkan dengan status Cancelled by Gym dan member menerima notifikasi |
| BR-MEM-15 | Admin dapat **reactivate** membership yang di-suspend dengan alasan wajib; status kembali sesuai periode yang berlaku |
| BR-MEM-16 | Admin **tidak dapat** mengaktifkan, memperpanjang, atau mengubah tanggal membership tanpa pembayaran yang disetujui |
| BR-MEM-17 | Pengingat dikirim **H-7 dan H-1** sebelum tanggal berakhir periode terakhir, kecuali sudah ada periode perpanjangan yang disetujui |

### 9.2 Pembayaran dan Transaksi

| Kode | Aturan |
|---|---|
| BR-PAY-01 | Metode pembayaran hanya **transfer bank manual** ke rekening pusat yang aktif |
| BR-PAY-02 | Member memilih **satu rekening tujuan** saat checkout |
| BR-PAY-03 | Harga paket **disalin ke transaksi** saat checkout; perubahan harga oleh admin tidak memengaruhi transaksi yang sudah dibuat |
| BR-PAY-04 | Checkout mensyaratkan email terverifikasi dan profil lengkap |
| BR-PAY-05 | Satu member hanya boleh memiliki **satu transaksi berjalan per kategori**; transaksi berjalan adalah transaksi berstatus Awaiting Upload, Pending, atau Rejected yang masih dapat diunggah ulang |
| BR-PAY-06 | Transaksi baru berstatus **Awaiting Upload** dengan batas unggah **24 jam** sejak checkout |
| BR-PAY-07 | Transaksi Awaiting Upload yang melewati batas waktu berubah menjadi **Expired** |
| BR-PAY-08 | Member dapat membatalkan transaksi berstatus **Awaiting Upload** atau **Rejected**; transaksi Pending tidak dapat dibatalkan member |
| BR-PAY-09 | Unggahan bukti mengubah status menjadi **Pending** |
| BR-PAY-10 | Admin dapat **Approve** atau **Reject** transaksi Pending; Reject wajib menyertakan alasan |
| BR-PAY-11 | Transaksi Rejected dapat diunggah ulang pada **transaksi yang sama**; seluruh unggahan dan alasan penolakan tersimpan sebagai riwayat |
| BR-PAY-12 | Satu transaksi maksimal memiliki **3 unggahan**; penolakan atas unggahan ketiga mengubah status menjadi **Rejected Final** |
| BR-PAY-13 | Transaksi Rejected dapat diunggah ulang dalam **24 jam sejak ditolak**; lewat dari batas tersebut transaksi berubah menjadi **Expired** |
| BR-PAY-14 | Apabila nominal yang diinput member berbeda dengan nominal transaksi, sistem menampilkan peringatan kepada admin tanpa menolak otomatis |
| BR-PAY-15 | Approve dijalankan dalam **satu database transaction** yang mencakup perubahan status transaksi, pembuatan periode bulanan, pembaruan membership, notifikasi, dan activity log |
| BR-PAY-16 | Saat Approve, transaksi berdurasi N bulan menghasilkan **N periode bulanan** yang masing-masing merujuk ke transaksi tersebut |
| BR-PAY-17 | Nominal transaksi dibagi rata ke setiap periode dan **disimpan** pada periode; sisa pembulatan ditambahkan ke periode terakhir |
| BR-PAY-18 | Satu membership tidak boleh memiliki dua periode dengan tanggal mulai yang sama, dan periode tidak boleh tumpang tindih; aturan ini dijaga di level database |
| BR-PAY-19 | Transaksi Approved, Rejected Final, Expired, dan Cancelled bersifat final dan tidak dapat diubah |
| BR-PAY-20 | Nomor invoice unik dan tidak dapat ditebak urutannya untuk keperluan akses; akses tetap diverifikasi berdasarkan ownership |

### 9.3 Kelas, Jadwal, dan Sesi

| Kode | Aturan |
|---|---|
| BR-CLS-01 | Setiap kelas termasuk ke dalam tepat satu kategori |
| BR-CLS-02 | Kelas dapat ditandai **Women Only** oleh admin; data awal menandai kelas kategori Yoga dan Pilates |
| BR-CLS-03 | Jadwal didefinisikan sebagai **pola mingguan berulang** (hari dan jam) per kelas dan cabang |
| BR-CLS-04 | Sistem menyediakan **sesi per tanggal** dari pola jadwal untuk minimal 7 hari ke depan |
| BR-CLS-05 | Kapasitas default ditentukan per kelas, dapat diatur per jadwal, dan dapat di-override per sesi |
| BR-CLS-06 | Kapasitas sesi tidak boleh diturunkan di bawah jumlah pendaftar aktif saat ini |
| BR-CLS-07 | Perubahan pola jadwal hanya berlaku untuk sesi yang **belum memiliki pendaftar**; sesi yang sudah memiliki pendaftar tidak berubah |
| BR-CLS-08 | Admin dapat **mengganti instruktur** pada satu sesi tanpa memengaruhi pendaftaran |
| BR-CLS-09 | Admin dapat **membatalkan satu sesi** dengan alasan wajib; seluruh pendaftaran berubah menjadi Cancelled by Gym dan member menerima notifikasi |
| BR-CLS-10 | Tidak ada kompensasi hari untuk sesi yang dibatalkan gym |
| BR-CLS-11 | Sesi yang telah lewat jam selesainya dan tidak dibatalkan dianggap **Completed** |

### 9.4 Pendaftaran Kelas

| Kode | Aturan |
|---|---|
| BR-REG-01 | Pendaftaran dilakukan **per sesi tanggal tertentu** |
| BR-REG-02 | Member wajib memiliki email terverifikasi dan akun aktif |
| BR-REG-03 | Member wajib memiliki membership **aktif pada tanggal sesi** untuk kategori kelas tersebut, dan membership tidak sedang di-suspend |
| BR-REG-04 | Sesi yang tanggalnya di luar periode membership (termasuk setelah tanggal expired) tidak dapat didaftar, kecuali sudah ada periode perpanjangan yang disetujui yang mencakup tanggal tersebut |
| BR-REG-05 | Kelas Women Only hanya dapat didaftar oleh member berjenis kelamin perempuan |
| BR-REG-06 | Pendaftaran dibuka maksimal **7 hari** sebelum sesi dan ditutup **1 jam** sebelum sesi dimulai |
| BR-REG-07 | Pendaftaran ditolak apabila sesi **penuh**; tidak ada waitlist |
| BR-REG-08 | Pengecekan kapasitas dan penyimpanan pendaftaran dijalankan dalam **database transaction dengan row locking** untuk mencegah overbooking |
| BR-REG-09 | Member tidak dapat mendaftar **sesi yang sama dua kali**; dijaga dengan unique constraint |
| BR-REG-10 | Member tidak dapat mendaftar sesi yang **waktunya tumpang tindih** dengan sesi lain yang sudah didaftar, walaupun berbeda kategori |
| BR-REG-11 | Pendaftaran tidak dapat dilakukan pada sesi yang dibatalkan atau kelas yang tidak aktif |
| BR-REG-12 | Member dapat membatalkan pendaftaran maksimal **12 jam** sebelum sesi dimulai, tanpa konsekuensi |
| BR-REG-13 | Pendaftaran yang dibatalkan mengembalikan slot dan member dapat mendaftar ulang sesi tersebut selama ketentuan lain terpenuhi |
| BR-REG-14 | Status pendaftaran: Registered, Completed, Cancelled by Member, Cancelled by Gym |
| BR-REG-15 | Tidak ada pencatatan kehadiran pada MVP |

### 9.5 Akun dan Profil

| Kode | Aturan |
|---|---|
| BR-ACC-01 | Email unik di seluruh sistem tanpa membedakan huruf besar dan kecil |
| BR-ACC-02 | Profil wajib lengkap sebelum checkout pertama |
| BR-ACC-03 | Jenis kelamin hanya dapat diubah oleh admin setelah registrasi |
| BR-ACC-04 | Akun yang dinonaktifkan tidak dapat login dan seluruh session aktifnya diakhiri |
| BR-ACC-05 | Menonaktifkan akun member tidak menghapus data; pendaftaran sesi mendatang dibatalkan |
| BR-ACC-06 | Catatan kesehatan hanya dapat dilihat oleh member pemilik dan admin; setiap akses admin dicatat |

### 9.6 Konten Publik dan Testimoni

| Kode | Aturan |
|---|---|
| BR-PUB-01 | Featured Classes dipilih admin melalui penanda pada kelas |
| BR-PUB-02 | Popular Classes dihitung dari jumlah pendaftaran berstatus Registered dan Completed dalam 30 hari terakhir, menampilkan 4–6 kelas teratas; section disembunyikan apabila kurang dari 4 kelas memiliki pendaftaran |
| BR-PUB-03 | Hanya data aktif yang ditampilkan di website publik |
| BR-TST-01 | Testimoni hanya dapat ditulis oleh member yang pernah memiliki minimal satu transaksi Approved |
| BR-TST-02 | Satu member hanya memiliki satu testimoni |
| BR-TST-03 | Testimoni berisi rating 1–5 dan teks 20–500 karakter, hanya teks biasa |
| BR-TST-04 | Testimoni baru atau yang diubah berstatus Pending dan tidak tampil sampai disetujui admin |
| BR-TST-05 | Hanya testimoni Approved dan featured yang tampil di homepage |
| BR-TST-06 | Data publik testimoni terbatas pada nama depan, foto profil, rating, dan isi |

### 9.7 Data Master

| Kode | Aturan |
|---|---|
| BR-MST-01 | Data master yang sudah direferensikan oleh transaksi, membership, pendaftaran, atau sesi **tidak dapat dihapus**, hanya dinonaktifkan |
| BR-MST-02 | Data master yang belum pernah direferensikan boleh dihapus |
| BR-MST-03 | Kategori yang dinonaktifkan tidak dapat dibeli paketnya; membership yang sudah berjalan tetap berlaku sampai berakhir |
| BR-MST-04 | Paket yang dinonaktifkan tidak dapat dibeli; transaksi berjalan atas paket tersebut tetap dapat diproses |
| BR-MST-05 | Rekening yang dinonaktifkan tidak dapat dipilih; transaksi berjalan yang memilih rekening tersebut tetap dapat diproses |
| BR-MST-06 | Kelas yang dinonaktifkan tidak menghasilkan sesi baru dan tidak dapat didaftar; sesi yang sudah memiliki pendaftar harus dibatalkan secara eksplisit oleh admin |

---

## 10. Alur Bisnis Utama

### 10.1 Alur Pendaftaran Member hingga Mengikuti Kelas

```mermaid
flowchart TD
    A[Pengunjung membuka website] --> B[Melihat Class Catalog]
    B --> C[Membuka Class Detail dan jadwal]
    C --> D{Menekan Join Class}
    D -->|Belum login| E[Login atau Register]
    E --> F{Email terverifikasi?}
    D -->|Sudah login| F
    F -->|Belum| G[Verifikasi email]
    G --> H
    F -->|Ya| H{Profil lengkap?}
    H -->|Belum| I[Lengkapi profil]
    I --> J
    H -->|Ya| J{Membership kategori aktif?}
    J -->|Ya| R[Pilih sesi dan daftar]
    J -->|Tidak| K[Pilih paket durasi]
    K --> L[Pilih rekening tujuan]
    L --> M[Transaksi Awaiting Upload]
    M --> N[Transfer bank manual]
    N --> O[Unggah bukti transfer]
    O --> P[Status Pending]
    P --> Q{Verifikasi admin}
    Q -->|Approve| S[Periode bulanan dibuat dan membership Active]
    Q -->|Reject| T[Notifikasi penolakan dan unggah ulang]
    T --> O
    S --> R
    R --> U[Sesi tampil di Kelas Saya]
```

### 10.2 Alur Verifikasi Pembayaran oleh Admin

```mermaid
flowchart TD
    A[Admin membuka daftar Pending] --> B[Membuka detail transaksi]
    B --> C[Memeriksa bukti, data pengirim, dan peringatan nominal]
    C --> D[Mencocokkan dengan mutasi rekening]
    D --> E{Keputusan}
    E -->|Approve| F[Database transaction dimulai]
    F --> G[Status transaksi Approved]
    G --> H[Hitung tanggal mulai sesuai BR-MEM-08 atau BR-MEM-09]
    H --> I[Buat N periode bulanan]
    I --> J[Perbarui membership]
    J --> K[Catat notifikasi dan activity log]
    K --> L[Commit lalu kirim email]
    E -->|Reject| M[Isi alasan penolakan]
    M --> N{Unggahan ke-3?}
    N -->|Tidak| O[Status Rejected]
    N -->|Ya| P[Status Rejected Final]
    O --> Q[Notifikasi dan email ke member]
    P --> Q
```

### 10.3 Alur Pendaftaran Sesi

```mermaid
flowchart TD
    A[Member memilih sesi] --> B{Akun aktif dan email terverifikasi?}
    B -->|Tidak| X[Tolak dengan pesan]
    B -->|Ya| C{Dalam rentang 7 hari dan lebih dari 1 jam sebelum mulai?}
    C -->|Tidak| X
    C -->|Ya| D{Membership kategori aktif pada tanggal sesi?}
    D -->|Tidak| X
    D -->|Ya| E{Kelas Women Only dan member bukan perempuan?}
    E -->|Ya| X
    E -->|Tidak| F{Bentrok dengan sesi lain atau sudah terdaftar?}
    F -->|Ya| X
    F -->|Tidak| G[Mulai transaction dan kunci baris sesi]
    G --> H{Slot tersedia?}
    H -->|Tidak| Y[Rollback dan tampilkan Penuh]
    H -->|Ya| I[Simpan pendaftaran Registered]
    I --> J[Commit dan tampilkan konfirmasi]
```

### 10.4 Contoh Perhitungan Periode

| Skenario | Kondisi | Hasil |
|---|---|---|
| Membership baru 1 bulan | Disetujui 5 Januari | Periode 1: 5 Januari – 4 Februari |
| Membership baru 3 bulan | Disetujui 15 Januari | 15 Jan – 14 Feb, 15 Feb – 14 Mar, 15 Mar – 14 Apr |
| Perpanjangan saat aktif | Aktif sampai 31 Januari, perpanjangan 1 bulan disetujui 20 Januari | Periode baru: 1 Februari – 28 Februari |
| Perpanjangan setelah expired | Expired 31 Januari, perpanjangan disetujui 10 Februari | Periode baru: 10 Februari – 9 Maret; 1–9 Februari tidak aktif |
| Pembagian nominal | Paket 3 bulan Rp 1.000.000 | Rp 333.333, Rp 333.333, Rp 333.334 |

---

## 11. Siklus Status

### 11.1 Status Transaksi Pembayaran

```mermaid
stateDiagram-v2
    [*] --> AwaitingUpload: Checkout
    AwaitingUpload --> Pending: Unggah bukti
    AwaitingUpload --> Expired: Lewat 24 jam
    AwaitingUpload --> Cancelled: Dibatalkan member
    Pending --> Approved: Admin approve
    Pending --> Rejected: Admin reject, unggahan kurang dari 3
    Pending --> RejectedFinal: Admin reject, unggahan ke-3
    Rejected --> Pending: Unggah ulang dalam 24 jam
    Rejected --> Expired: Lewat 24 jam sejak ditolak
    Rejected --> Cancelled: Dibatalkan member
    Approved --> [*]
    RejectedFinal --> [*]
    Expired --> [*]
    Cancelled --> [*]
```

| Status | Label UI | Arti |
|---|---|---|
| `awaiting_upload` | Menunggu Pembayaran | Checkout selesai, bukti belum diunggah |
| `pending` | Menunggu Verifikasi | Bukti diunggah, menunggu admin |
| `approved` | Disetujui | Pembayaran diverifikasi, periode dibuat |
| `rejected` | Ditolak | Dapat diunggah ulang |
| `rejected_final` | Ditolak Final | Batas unggahan tercapai |
| `expired` | Kedaluwarsa | Tidak ada unggahan dalam 24 jam sejak checkout atau sejak ditolak |
| `cancelled` | Dibatalkan | Dibatalkan member saat Awaiting Upload atau Rejected |

### 11.2 Status Membership

| Status | Kondisi |
|---|---|
| `active` | Hari ini berada dalam salah satu periode dan tidak di-suspend |
| `expired` | Hari ini melewati tanggal berakhir periode terakhir |
| `suspended` | Di-suspend admin |

### 11.3 Status Sesi Kelas

| Status | Kondisi |
|---|---|
| `scheduled` | Sesi akan datang atau sedang berlangsung |
| `completed` | Jam selesai telah lewat |
| `cancelled` | Dibatalkan admin |

### 11.4 Status Pendaftaran Kelas

| Status | Label UI |
|---|---|
| `registered` | Terdaftar |
| `completed` | Selesai |
| `cancelled_by_member` | Dibatalkan |
| `cancelled_by_gym` | Dibatalkan oleh Gym |

### 11.5 Status Testimoni

| Status | Arti |
|---|---|
| `pending` | Menunggu moderasi |
| `approved` | Disetujui, dapat ditandai featured |
| `rejected` | Ditolak dengan alasan opsional |

### 11.6 Pembaruan Status Berbasis Waktu

Perubahan status yang bergantung pada waktu (Expired, Completed, status membership) harus berjalan **tanpa bergantung pada cron**. Status dievaluasi saat data diakses, dan cron disediakan sebagai opsi tambahan untuk pengiriman pengingat dan sinkronisasi berkala. Detail mekanisme ditentukan pada Technical Design.

---

## 12. Notifikasi

| Kode | Peristiwa | Penerima | In-App | Email |
|---|---|---|---|---|
| N-01 | Verifikasi email setelah registrasi atau ubah email | Member | Tidak | Ya |
| N-02 | Reset password | Member/Admin | Tidak | Ya |
| N-03 | Transaksi dibuat (instruksi pembayaran) | Member | Ya | Ya |
| N-04 | Pembayaran disetujui | Member | Ya | Ya |
| N-05 | Pembayaran ditolak beserta alasan | Member | Ya | Ya |
| N-06 | Pembayaran ditolak final | Member | Ya | Ya |
| N-07 | Transaksi kedaluwarsa | Member | Ya | Tidak |
| N-08 | Membership berakhir H-7 | Member | Ya | Ya |
| N-09 | Membership berakhir H-1 | Member | Ya | Ya |
| N-10 | Membership di-suspend atau diaktifkan kembali | Member | Ya | Ya |
| N-11 | Sesi dibatalkan gym | Member terdaftar | Ya | Ya |
| N-12 | Instruktur sesi diganti | Member terdaftar | Ya | Tidak |
| N-13 | Testimoni disetujui atau ditolak | Member | Ya | Tidak |
| N-14 | Password berhasil diubah | Member/Admin | Tidak | Ya |

Kegagalan pengiriman email tidak membatalkan proses bisnis yang sudah berhasil dan dicatat di log aplikasi.

---

## 13. Laporan

Seluruh laporan memiliki filter rentang tanggal dan kategori, grafik Chart.js, tabel ringkasan, serta **export CSV dan PDF**.

| Laporan | Isi |
|---|---|
| Pendapatan — Kas Diterima | Total nominal transaksi Approved dikelompokkan berdasarkan **tanggal persetujuan**, per bulan, per kategori, dan per durasi paket |
| Pendapatan — Per Periode | Total nominal yang tersimpan pada periode bulanan, dikelompokkan berdasarkan **bulan tanggal mulai periode**, per kategori |
| Member Aktif | Jumlah member dengan membership aktif per kategori, member baru per bulan, membership expired per bulan |
| Pendaftaran Kelas | Jumlah pendaftaran per kelas dan per sesi, tingkat keterisian kapasitas, jumlah pembatalan oleh member dan oleh gym |

Total laporan Kas Diterima dan Pendapatan Per Periode untuk seluruh rentang waktu harus selalu sama.

---

## 14. Kebutuhan Keamanan

Keamanan diimplementasikan di sisi server. Validasi frontend hanya untuk kenyamanan pengguna.

### 14.1 Autentikasi dan Session

| Kode | Kebutuhan |
|---|---|
| SEC-AUTH-01 | Password di-hash dengan `password_hash()` dan diverifikasi dengan `password_verify()` |
| SEC-AUTH-02 | Proteksi brute force per akun dan per IP sesuai [Bagian 6.4](#64-proteksi-brute-force), disimpan di database |
| SEC-AUTH-03 | Pesan gagal login generik |
| SEC-AUTH-04 | Session ID diregenerasi setelah login dan perubahan hak akses |
| SEC-AUTH-05 | Cookie session `HttpOnly`, `SameSite=Lax`, dan `Secure` pada HTTPS |
| SEC-AUTH-06 | Idle timeout: member 60 menit, admin 30 menit |
| SEC-AUTH-07 | Absolute timeout 12 jam |
| SEC-AUTH-08 | Perubahan atau reset password mengakhiri seluruh session lain milik akun |
| SEC-AUTH-09 | Token verifikasi email dan reset password acak, disimpan sebagai hash, memiliki masa berlaku, dan sekali pakai |
| SEC-AUTH-10 | Tidak ada fitur Remember Me |

### 14.2 Otorisasi

| Kode | Kebutuhan |
|---|---|
| SEC-AUTHZ-01 | Role-based access control melalui middleware pada setiap route |
| SEC-AUTHZ-02 | Seluruh query data milik member difilter berdasarkan ID member dari session, bukan dari input |
| SEC-AUTHZ-03 | Akses resource yang bukan milik member menghasilkan **404** agar keberadaan data tidak terungkap |
| SEC-AUTHZ-04 | File privat disajikan melalui controller dengan pengecekan ownership |
| SEC-AUTHZ-05 | Penyembunyian tombol di UI tidak dianggap sebagai kontrol akses |

### 14.3 Validasi Input dan Output

| Kode | Kebutuhan |
|---|---|
| SEC-INP-01 | Seluruh input divalidasi di server dengan allowlist sesuai jenis field |
| SEC-INP-02 | Field teks biasa **menolak** input yang mengandung markup HTML atau script, tidak sekadar membersihkannya |
| SEC-INP-03 | Seluruh query menggunakan prepared statements PDO |
| SEC-INP-04 | Seluruh output dinamis di-escape dengan `htmlspecialchars()` |
| SEC-INP-05 | CSRF token pada seluruh request yang mengubah state |
| SEC-INP-06 | Request yang mengubah state hanya menerima metode POST |

### 14.4 File Upload

| Jenis | Format | Ukuran | Akses |
|---|---|---|---|
| Bukti transfer | JPG, PNG, PDF | 2 MB | Privat — member pemilik dan admin |
| Foto profil | JPG, PNG, WEBP | 1 MB | Privat, kecuali tampil pada testimoni yang Approved |
| Foto kelas dan kategori | JPG, PNG, WEBP | 2 MB | Publik |
| Foto instruktur | JPG, PNG, WEBP | 1 MB | Publik |
| Logo gym | PNG, WEBP | 1 MB | Publik |

| Kode | Kebutuhan |
|---|---|
| SEC-UPL-01 | Validasi ekstensi dan MIME type dari isi file menggunakan `finfo` |
| SEC-UPL-02 | Gambar di-re-encode dengan GD untuk menghapus metadata dan payload tersembunyi |
| SEC-UPL-03 | Nama file diganti dengan string acak; nama asli tidak digunakan |
| SEC-UPL-04 | Seluruh upload disimpan di luar direktori publik |
| SEC-UPL-05 | SVG tidak diizinkan |

### 14.5 Kebutuhan Tambahan

| Kode | Kebutuhan |
|---|---|
| SEC-ADD-01 | Rate limit per IP pada register, forgot password, dan kirim ulang verifikasi: 5 permintaan per 15 menit |
| SEC-ADD-02 | Security headers: Content-Security-Policy, X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, dan Strict-Transport-Security pada HTTPS |
| SEC-ADD-03 | Credential disimpan di `.env` yang tidak masuk repository |
| SEC-ADD-04 | Direktori sensitif tidak dapat diakses melalui browser, termasuk saat document root tidak dapat diarahkan ke `public` |
| SEC-ADD-05 | Mode production tidak menampilkan detail error |
| SEC-ADD-06 | Audit log untuk aktivitas penting (lihat 14.6) |

### 14.6 Aktivitas yang Dicatat di Activity Log

- Login berhasil, login gagal, cooldown, dan blokir IP.
- Approve dan reject pembayaran.
- Suspend dan reactivate membership.
- Nonaktifkan dan aktifkan akun member atau admin.
- Pembuatan dan reset password admin.
- Create, update, delete, dan nonaktifkan data master.
- Pembatalan sesi dan penggantian instruktur.
- Moderasi testimoni.
- Perubahan pengaturan gym.
- Akses catatan kesehatan member oleh admin.

---

## 15. Error Handling

| Kode | Halaman | Kondisi |
|---|---|---|
| 401 | Unauthorized | Mengakses halaman yang membutuhkan login (untuk request AJAX; request halaman biasa diarahkan ke login) |
| 403 | Forbidden | Role tidak memiliki akses ke area tersebut |
| 404 | Not Found | Halaman atau resource tidak ditemukan, termasuk resource milik member lain |
| 419 | Page Expired | CSRF token tidak valid atau session berakhir |
| 422 | Validation Error | Input tidak valid pada request AJAX; form biasa kembali ke halaman asal dengan pesan error per field |
| 429 | Too Many Requests | Rate limit atau cooldown terlampaui |
| 500 | Internal Server Error | Kesalahan tak terduga |

- Setiap halaman error mengirim HTTP status code yang sesuai.
- Halaman error tidak menampilkan stack trace, query SQL, path server, credential, atau data sensitif.
- Seluruh exception dicatat di log aplikasi dengan identitas request untuk debugging.
- Desain halaman error konsisten dengan identitas visual Hihu Gym.

---

## 16. Kebutuhan UI/UX

### 16.1 Identitas Visual

| Aspek | Ketentuan |
|---|---|
| Konsep | Premium fitness club, modern, sporty, profesional |
| Website publik | Dark premium (charcoal/hitam) dengan aksen coral/rose |
| Dashboard | Versi terang dan netral dengan aksen coral/rose yang sama |
| Tipografi | Font display tegas untuk heading, Inter untuk body |
| Ikon | Lucide Icons; tanpa emoji dan tanpa ikon bergaya Windows |
| Notifikasi UI | SweetAlert2 untuk konfirmasi dan toast |
| Grafik | Chart.js |

### 16.2 Komponen yang Harus Konsisten

Color palette, typography scale, spacing, border radius, shadow, button variants, form components, table, modal, sidebar, navbar, breadcrumb, notification, badge status, loading state, dan empty state.

### 16.3 Bahasa dan Lokalisasi

| Aspek | Ketentuan |
|---|---|
| Bahasa UI | Campuran: istilah fitness dalam bahasa Inggris (Class, Schedule, Membership, Join Class); instruksi, label form, dan pesan dalam bahasa Indonesia |
| Sumber teks | Dipusatkan di file bahasa |
| Zona waktu | Asia/Jakarta (WIB) |
| Mata uang | Rupiah, format `Rp 250.000` |
| Format tanggal | `Senin, 06 Januari 2026` |

### 16.4 Responsivitas

- Website publik dan dashboard member dioptimalkan untuk mobile terlebih dahulu.
- Dashboard admin dioptimalkan untuk desktop dan tetap dapat digunakan di tablet.

---

## 17. Kebutuhan Non-Fungsional

| Kode | Aspek | Kebutuhan |
|---|---|---|
| NFR-01 | Teknologi | PHP 8.2+ Native OOP dengan MVC, MySQL/MariaDB, PDO, Composer PSR-4 |
| NFR-02 | Framework | Tidak menggunakan framework PHP; library pendukung via Composer: PHPMailer, Dompdf, phpdotenv, PHPUnit (dev) |
| NFR-03 | Frontend | HTML5, Tailwind CSS yang di-build dengan Tailwind CLI, JavaScript vanilla |
| NFR-04 | Development | Laragon di Windows |
| NFR-05 | Deployment | Kompatibel dengan shared hosting (cPanel) dan VPS |
| NFR-06 | Proses berbasis waktu | Berjalan tanpa cron; cron opsional |
| NFR-07 | Integritas data | Operasi multi-tabel menggunakan database transaction |
| NFR-08 | Kode | Tanpa komentar di source code, penamaan dalam bahasa Inggris, OOP dan SOLID secara proporsional |
| NFR-09 | Dokumentasi | Bahasa Indonesia |
| NFR-10 | Multi cabang | Struktur database mendukung banyak cabang; UI MVP mengelola satu cabang |
| NFR-11 | Performa | Halaman publik dan dashboard dimuat di bawah 2 detik pada data uji 1.000 member dan 10.000 pendaftaran |

---

## 18. Strategi Testing

### 18.1 Pendekatan

| Jenis | Alat | Cakupan |
|---|---|---|
| Unit test | PHPUnit | Perhitungan periode, pembagian nominal, validator, rate limiter, aturan pendaftaran dan pembatalan |
| Integration test | PHPUnit dengan database testing terpisah | Alur pembayaran sampai aktivasi, proteksi IDOR, pencegahan overbooking, middleware |
| Uji manual | Dokumen skenario | Alur UI end-to-end di browser |

Testing dijalankan setelah setiap modul selesai.

### 18.2 Skenario Pengujian Utama

| Area | Skenario |
|---|---|
| Autentikasi | Login valid; login gagal dengan pesan generik; cooldown setelah 3 kali gagal dan login kembali setelah 3 menit; blokir IP setelah 10 kali gagal; session diregenerasi; logout menghapus session; reset token kedaluwarsa dan sekali pakai |
| Otorisasi | Member mengakses URL admin menghasilkan 403; pengunjung mengakses dashboard diarahkan ke login; admin tidak dapat checkout |
| Ownership/IDOR | Member mengganti ID transaksi, pendaftaran, atau bukti transfer milik member lain menghasilkan 404 |
| CRUD kelas | Membuat, mengubah, menonaktifkan kelas; kelas yang sudah dipakai tidak dapat dihapus |
| Jadwal dan sesi | Sesi dibuat dari pola mingguan; perubahan pola tidak mengubah sesi yang memiliki pendaftar; ganti instruktur; batalkan sesi menghasilkan Cancelled by Gym dan notifikasi |
| Pendaftaran kelas | Tanpa membership ditolak; kategori berbeda ditolak; Women Only untuk member laki-laki ditolak; di luar rentang 7 hari dan kurang dari 1 jam ditolak; daftar dua kali ditolak; sesi bentrok ditolak |
| Kapasitas | Pendaftaran bersamaan pada slot terakhir hanya menghasilkan satu pendaftaran; kapasitas tidak dapat diturunkan di bawah jumlah pendaftar |
| Pembatalan | Pembatalan lebih dari 12 jam berhasil dan slot kembali; kurang dari 12 jam ditolak |
| Pembayaran | Checkout tanpa verifikasi email atau profil lengkap ditolak; transaksi berjalan ganda per kategori ditolak; Awaiting Upload kedaluwarsa setelah 24 jam; pembatalan Awaiting Upload |
| Verifikasi pembayaran | Approve membuat N periode dengan tanggal benar; reject tanpa alasan ditolak; penolakan ketiga menjadi Rejected Final; approve dua kali pada transaksi yang sama ditolak; peringatan nominal tidak cocok |
| Membership | Periode baru; perpanjangan saat aktif disambung; perpanjangan setelah expired dimulai tanggal approve; expired tanpa masa tenggang; suspend membatalkan pendaftaran mendatang; pembagian nominal dengan sisa pembulatan |
| File upload | Ekstensi tidak diizinkan ditolak; file dengan ekstensi gambar tetapi isi bukan gambar ditolak; ukuran berlebih ditolak; nama file diacak; file privat tidak dapat diakses langsung |
| Validasi input | Input berisi tag HTML ditolak; email, telepon, tanggal, dan angka tidak valid ditolak |
| CSRF | Request POST tanpa token atau token salah menghasilkan 419 |
| Session | Idle timeout member dan admin; absolute timeout; session lain berakhir setelah ganti password |
| Error handling | Setiap halaman error mengirim status code yang benar; mode production tidak membocorkan detail |
| Laporan | Total Kas Diterima sama dengan total Pendapatan Per Periode; export CSV dan PDF berisi data sesuai filter |

---

## 19. Di Luar Scope MVP

| Fitur | Catatan untuk Pengembangan Berikutnya |
|---|---|
| Payment gateway | Struktur transaksi dapat diperluas dengan metode pembayaran baru |
| Pembayaran tunai | Tidak tersedia; seluruh pembayaran melalui transfer |
| Waitlist | Dapat ditambahkan tanpa mengubah tabel utama |
| Pencatatan kehadiran | Kolom status kehadiran dapat disiapkan |
| Paket bundling | Membutuhkan relasi paket–kategori many-to-many |
| Kompensasi hari | Tidak tersedia |
| Remember Me | Tidak tersedia |
| Formulir kontak | Tidak tersedia |
| Bilingual | Teks sudah dipusatkan di file bahasa |
| Akun instruktur | Tidak tersedia |
| Pengelolaan multi cabang di UI | Database sudah siap |
| Hak akses admin bertingkat | Semua admin setara |
| Hapus akun mandiri | Tidak tersedia |
| Notifikasi WhatsApp | Tidak tersedia |
| End-to-end test otomatis di browser | Tidak tersedia |

---

## 20. Glosarium

| Istilah | Definisi |
|---|---|
| Kategori | Kelompok kelas (Yoga, Pilates, Gym Workout, Zumba, HIIT, dan lainnya); unit pembelian membership |
| Kelas | Program latihan dalam satu kategori, misalnya Hatha Yoga |
| Jadwal | Pola mingguan berulang sebuah kelas, misalnya setiap Senin 07:00–08:00 |
| Sesi | Kejadian kelas pada tanggal dan jam tertentu, turunan dari jadwal |
| Paket | Kombinasi kategori dan durasi beserta harganya |
| Membership | Hak akses member pada satu kategori, terdiri dari satu atau lebih periode |
| Periode | Rentang satu bulan masa aktif yang berasal dari transaksi Approved |
| Transaksi | Satu niat pembayaran oleh member untuk satu paket |
| Unggahan | Satu bukti transfer beserta data pengirim dalam sebuah transaksi |
| Women Only | Penanda kelas yang hanya dapat diikuti member perempuan |
| Featured | Penanda pilihan admin untuk ditampilkan di homepage |

---

## 21. Log Keputusan

| No | Topik | Keputusan |
|---|---|---|
| 1 | Identitas | Hihu Gym, gym umum dengan banyak kelas, target utama perempuan |
| 2 | Cabang | MVP satu cabang, database siap multi cabang |
| 3 | Gender | Terbuka untuk semua gender; kelas tertentu ditandai Women Only per kelas oleh admin |
| 4 | Cakupan membership | Berlaku di semua cabang |
| 5 | Akses kelas | Unlimited sesi pada kategori yang dibeli |
| 6 | Unit membership | Per kategori |
| 7 | Multi membership | Boleh, satu per kategori |
| 8 | Durasi | 1, 3, 6, 12 bulan dengan harga per kategori × durasi |
| 9 | Periode | Satu transaksi dipecah menjadi periode bulanan |
| 10 | Mulai aktif | Tanggal approve untuk membership baru atau expired |
| 11 | Perpanjangan | Disambung setelah periode terakhir |
| 12 | Expired | Tanpa masa tenggang; pendaftaran sesi di luar masa aktif diblokir |
| 13 | Unggah ulang | Pada transaksi yang sama, maksimal 3 unggahan, lalu Rejected Final |
| 14 | Batas unggah | 24 jam; satu transaksi berjalan per kategori |
| 15 | Rekening | Beberapa rekening pusat, member memilih saat checkout |
| 16 | Data unggahan | Nama pengirim, bank pengirim, tanggal transfer, nominal; tanpa kode unik |
| 17 | Jadwal | Pola mingguan, pendaftaran per sesi |
| 18 | Rentang pendaftaran | 7 hari ke depan, ditutup 1 jam sebelum sesi |
| 19 | Pembatalan | 12 jam sebelum sesi, tanpa konsekuensi |
| 20 | Sesi penuh | Tanpa waitlist |
| 21 | Kehadiran | Tidak dicatat; sesi lewat menjadi Completed |
| 22 | Pembatalan oleh gym | Ganti instruktur atau batalkan sesi dengan notifikasi, tanpa kompensasi |
| 23 | Notifikasi | In-app dan email |
| 24 | Verifikasi email | Wajib sebelum transaksi |
| 25 | Data member | Tiga tahap: registrasi, sebelum checkout pertama, opsional |
| 26 | Akun admin | Seeder untuk admin pertama; admin mengelola admin lain |
| 27 | Membership manual | Hanya suspend dan reactivate |
| 28 | Laporan | Layar, grafik, export CSV dan PDF |
| 29 | Pendapatan | Kas Diterima dan Pendapatan Per Periode |
| 30 | Testimoni | Ditulis member yang pernah Approved, satu per member, dimoderasi |
| 31 | Contact Us | Informasi kontak tanpa formulir |
| 32 | Featured dan Popular | Featured dipilih admin, Popular otomatis 30 hari |
| 33 | Rate limit IP | 10 kali gagal dalam 15 menit, blokir 15 menit |
| 34 | Session | Member 60 menit, admin 30 menit, absolute 12 jam, tanpa Remember Me |
| 35 | Upload | Sesuai tabel 14.4, SVG tidak diizinkan |
| 36 | Bahasa UI | Campuran |
| 37 | Visual | Dark premium dengan aksen coral/rose |
| 38 | Lingkungan | Laragon; production kompatibel shared hosting dan VPS |
| 39 | Testing | PHPUnit dan skenario manual |
| 40 | Detail tambahan | Pengingat H-7 dan H-1, batal Awaiting Upload, harga disalin, data master dinonaktifkan, perubahan jadwal, kapasitas override, ubah email dengan verifikasi, pencegahan bentrok |
| 41 | Transaksi Rejected | Member dapat membatalkan transaksi Rejected; unggah ulang dibatasi 24 jam sejak ditolak, lewat dari itu Expired |
