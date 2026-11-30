<?php

declare(strict_types=1);

return [
    'user_role' => [
        'member' => 'Member',
        'admin' => 'Admin',
    ],
    'gender' => [
        'female' => 'Perempuan',
        'male' => 'Laki-laki',
    ],
    'difficulty' => [
        'beginner' => 'Pemula',
        'intermediate' => 'Menengah',
        'advanced' => 'Lanjutan',
        'all_levels' => 'Semua Level',
    ],
    'actor_role' => [
        'member' => 'Member',
        'admin' => 'Admin',
        'system' => 'Sistem',
        'guest' => 'Pengunjung',
    ],
    'session_status' => [
        'scheduled' => 'Terjadwal',
        'cancelled' => 'Dibatalkan',
    ],
    'payment_proof_status' => [
        'pending' => 'Menunggu Verifikasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],
    'testimonial_status' => [
        'pending' => 'Menunggu Moderasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ],
    'registration_status' => [
        'registered' => 'Terdaftar',
        'cancelled_by_member' => 'Dibatalkan',
        'cancelled_by_gym' => 'Dibatalkan oleh Gym',
        'completed' => 'Selesai',
    ],
    'membership_status' => [
        'active' => 'Aktif',
        'expired' => 'Berakhir',
        'suspended' => 'Ditangguhkan',
    ],
    'payment_status' => [
        'awaiting_upload' => 'Menunggu Pembayaran',
        'pending' => 'Menunggu Verifikasi',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'rejected_final' => 'Ditolak Final',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ],
];
