<?php

$pageTitle = $title ?? null;
$siteName = $appName ?? 'Hihu Gym';
$description = $description ?? __('general.tagline');
$themeColor = $themeColor ?? '#0b0b0f';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?= e($description) ?>">
<meta name="theme-color" content="<?= e($themeColor) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($pageTitle !== null && $pageTitle !== $siteName ? $pageTitle . ' | ' . $siteName : $siteName) ?></title>
<link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(asset('fonts/inter-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('fonts/plus-jakarta-sans-latin-800-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('vendor/sweetalert2/sweetalert2.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
