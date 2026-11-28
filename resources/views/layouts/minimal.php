<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? $appName ?? '') ?></title>
</head>
<body>
<?php if (!empty($flashSuccess)): ?>
    <p role="status"><?= e($flashSuccess) ?></p>
<?php endif ?>
<?php if (!empty($flashError)): ?>
    <p role="alert"><?= e($flashError) ?></p>
<?php endif ?>
<?= $this->section('content') ?>
</body>
</html>
