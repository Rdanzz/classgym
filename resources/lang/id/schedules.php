<?php

declare(strict_types=1);

return [
    'title' => 'Jadwal Mingguan',
    'description' => 'Pola jadwal berulang setiap minggu. Sesi per tanggal dibuat otomatis untuk 7 hari ke depan.',
    'create' => 'Tambah Jadwal',
    'edit' => 'Ubah Jadwal',
    'updated' => 'Jadwal disimpan. Sesi yang belum memiliki pendaftar sudah disesuaikan, sesi yang sudah memiliki pendaftar tidak berubah.',
    'end_after_start' => 'Jam selesai harus setelah jam mulai.',
    'pattern_note' => 'Perubahan pola hanya berlaku untuk sesi yang belum memiliki pendaftar. Sesi yang sudah memiliki pendaftar tetap seperti semula.',
    'all_classes' => 'Semua kelas',
    'choose_class' => 'Pilih kelas',
    'choose_instructor' => 'Pilih instruktur',
    'no_end' => 'Tanpa batas',
    'fields' => [
        'class' => 'Kelas',
        'instructor' => 'Instruktur',
        'day' => 'Hari',
        'time' => 'Waktu',
        'start_time' => 'Jam mulai',
        'end_time' => 'Jam selesai',
        'capacity' => 'Kapasitas',
        'effective_from' => 'Berlaku mulai',
        'effective_until' => 'Berlaku sampai',
        'effective_until_hint' => 'Kosongkan bila jadwal berlaku tanpa batas.',
        'period' => 'Masa berlaku',
    ],
    'days' => [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ],
];
