<?php

declare(strict_types=1);

return [
    'greeting' => 'Halo :name,',
    'signature' => 'Salam sehat,',
    'team' => 'Tim Hihu Gym',
    'ignore' => 'Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.',
    'button_fallback' => 'Jika tombol tidak berfungsi, salin tautan berikut ke browser Anda:',
    'verify_email' => [
        'subject' => 'Verifikasi email akun Hihu Gym',
        'preheader' => 'Satu langkah lagi untuk mengaktifkan akun Anda.',
        'intro' => 'Terima kasih telah mendaftar di Hihu Gym. Klik tombol di bawah untuk memverifikasi alamat email Anda.',
        'button' => 'Verifikasi Email',
        'expiry' => 'Tautan ini berlaku selama 24 jam.',
    ],
    'reset_password' => [
        'subject' => 'Reset password akun Hihu Gym',
        'preheader' => 'Tautan untuk membuat password baru.',
        'intro' => 'Kami menerima permintaan untuk mengatur ulang password akun Anda.',
        'button' => 'Buat Password Baru',
        'expiry' => 'Tautan ini berlaku selama 60 menit dan hanya dapat digunakan satu kali.',
    ],
    'session_cancelled' => [
        'subject' => 'Sesi :class dibatalkan',
        'preheader' => 'Informasi pembatalan sesi kelas Anda.',
        'intro' => 'Mohon maaf, sesi kelas berikut dibatalkan oleh Hihu Gym:',
        'reason_label' => 'Alasan pembatalan',
        'closing' => 'Anda dapat memilih sesi lain melalui jadwal di dashboard member.',
    ],
    'payment_instructions' => [
        'subject' => 'Instruksi pembayaran :invoice',
        'preheader' => 'Segera transfer dan unggah bukti dalam 24 jam.',
        'intro' => 'Transaksi membership Anda sudah dibuat. Silakan transfer sesuai rincian berikut:',
        'invoice' => 'Nomor invoice',
        'plan' => 'Paket',
        'amount' => 'Nominal',
        'bank' => 'Rekening tujuan',
        'deadline' => 'Batas unggah bukti',
        'action' => 'Unggah Bukti Transfer',
        'note' => 'Membership aktif setelah pembayaran disetujui admin. Unggahan bukti belum berarti pembayaran berhasil.',
    ],
    'notice' => [
        'reason' => 'Alasan',
        'payment_action' => 'Lihat Transaksi',
        'memberships_action' => 'Lihat Membership',
    ],
    'password_changed' => [
        'subject' => 'Password akun Hihu Gym telah diubah',
        'preheader' => 'Pemberitahuan keamanan akun.',
        'intro' => 'Password akun Anda baru saja diubah pada :time.',
        'warning' => 'Jika Anda tidak melakukan perubahan ini, segera reset password Anda dan hubungi Hihu Gym.',
    ],
];
