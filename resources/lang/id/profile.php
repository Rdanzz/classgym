<?php

declare(strict_types=1);

return [
    'title' => 'Profil Saya',
    'subtitle' => 'Kelola data pribadi, keamanan akun, dan informasi kontak darurat.',
    'updated' => 'Profil berhasil diperbarui.',
    'fields' => [
        'name' => 'Nama lengkap',
        'email' => 'Email',
        'phone' => 'Nomor WhatsApp',
        'gender' => 'Jenis kelamin',
        'gender_hint' => 'Jenis kelamin hanya dapat diubah oleh admin.',
        'birth_date' => 'Tanggal lahir',
        'address' => 'Alamat',
        'emergency_contact_name' => 'Nama kontak darurat',
        'emergency_contact_phone' => 'Nomor kontak darurat',
        'health_notes' => 'Catatan kesehatan',
        'health_notes_hint' => 'Opsional. Cedera atau kondisi yang perlu diketahui instruktur. Hanya Anda dan admin yang dapat melihat catatan ini.',
    ],
    'sections' => [
        'personal' => 'Data Pribadi',
        'personal_description' => 'Data ini dipakai untuk membership dan komunikasi dari Hihu Gym.',
        'emergency' => 'Kontak Darurat dan Kesehatan',
        'emergency_description' => 'Wajib dilengkapi sebelum membeli membership pertama.',
    ],
    'status' => [
        'complete' => 'Profil lengkap',
        'incomplete' => 'Profil belum lengkap',
        'email_verified' => 'Email terverifikasi',
        'email_unverified' => 'Email belum terverifikasi',
    ],
    'save' => 'Simpan Perubahan',
    'photo' => [
        'title' => 'Foto Profil',
        'description' => 'JPG, PNG, atau WEBP. Maksimal 1 MB.',
        'upload' => 'Unggah Foto',
        'updated' => 'Foto profil berhasil diperbarui.',
        'alt' => 'Foto profil',
    ],
    'email' => [
        'title' => 'Ganti Email',
        'description' => 'Email baru aktif setelah Anda membuka tautan verifikasi yang kami kirim ke email tersebut. Sampai saat itu email lama tetap dipakai.',
        'current' => 'Email saat ini',
        'new' => 'Email baru',
        'submit' => 'Kirim Tautan Verifikasi',
        'requested' => 'Tautan verifikasi telah dikirim ke :email. Email lama tetap aktif sampai email baru diverifikasi.',
        'pending' => 'Menunggu verifikasi ke :email',
    ],
    'password' => [
        'title' => 'Ganti Password',
        'description' => 'Setelah password diganti, semua sesi login lain pada akun Anda akan berakhir.',
        'current' => 'Password saat ini',
        'new' => 'Password baru',
        'confirmation' => 'Konfirmasi password baru',
        'submit' => 'Ganti Password',
        'updated' => 'Password berhasil diganti. Sesi login di perangkat lain telah diakhiri.',
    ],
    'complete' => [
        'title' => 'Lengkapi Profil',
        'subtitle' => 'Sebelum membeli membership, lengkapi data berikut agar kami dapat melayani dan menghubungi kontak darurat bila diperlukan.',
        'submit' => 'Simpan dan Lanjutkan',
        'done' => 'Profil berhasil dilengkapi.',
        'required' => 'Lengkapi profil Anda terlebih dahulu untuk melanjutkan.',
    ],
];
