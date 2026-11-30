<?php

declare(strict_types=1);

return [
    'private_root' => 'storage/uploads/private',
    'public_root' => 'storage/uploads/public',
    'max_image_dimension' => 6000,
    'uploads' => [
        'payment_proof' => [
            'visibility' => 'private',
            'directory' => 'payment-proofs',
            'extensions' => ['jpg', 'jpeg', 'png', 'pdf'],
            'max_kb' => 2048,
        ],
        'profile_photo' => [
            'visibility' => 'private',
            'directory' => 'profile-photos',
            'max_output_dimension' => 640,
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => 1024,
        ],
        'category_image' => [
            'visibility' => 'public',
            'directory' => 'categories',
            'max_output_dimension' => 1600,
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => 2048,
        ],
        'class_image' => [
            'visibility' => 'public',
            'directory' => 'classes',
            'max_output_dimension' => 1600,
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => 2048,
        ],
        'instructor_photo' => [
            'visibility' => 'public',
            'directory' => 'instructors',
            'max_output_dimension' => 900,
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'max_kb' => 1024,
        ],
        'gym_logo' => [
            'visibility' => 'public',
            'directory' => 'gym',
            'max_output_dimension' => 512,
            'extensions' => ['png', 'webp'],
            'max_kb' => 1024,
        ],
    ],
];
