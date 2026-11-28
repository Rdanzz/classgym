<?php

declare(strict_types=1);

return [
    'foundation' => [
        'title' => 'Pemeriksaan Fondasi',
        'description' => 'Halaman sementara untuk memeriksa routing, session, CSRF, validasi, dan halaman error. Halaman ini dihapus di akhir M1.',
        'submit' => 'Kirim',
        'success' => 'Data valid diterima untuk :name.',
        'sample_error' => 'Contoh pesan error validasi.',
        'error_pages' => 'Simulasi halaman error',
        'csrf_hint' => 'Untuk menguji CSRF, hapus field _token lewat DevTools lalu kirim form. Hasilnya harus halaman 419.',
    ],
];
