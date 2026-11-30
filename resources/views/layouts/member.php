<!doctype html>
<html lang="id">
<head>
    <?= $this->component('head', ['title' => $title ?? null, 'appName' => $appName ?? null, 'themeColor' => '#ffffff']) ?>
</head>
<body class="min-h-dvh bg-surface text-stone-700">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-950 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"><?= e(__('ui.skip_to_content')) ?></a>

    <?= $this->component('member-nav', [
        'currentPath' => $currentPath ?? '/',
        'userName' => $userName ?? '',
        'unreadNotifications' => $unreadNotifications ?? 0,
    ]) ?>

    <main id="main-content" class="mx-auto max-w-6xl px-4 pb-28 pt-8 sm:px-6 md:pb-16">
        <?php if ($this->hasSection('header')): ?>
        <div class="mb-8"><?= $this->section('header') ?></div>
        <?php endif ?>

        <?php if (!empty($authUser) && $authUser['email_verified_at'] === null): ?>
        <div class="mb-6"><?= $this->component('verify-email-banner', ['authUser' => $authUser]) ?></div>
        <?php endif ?>

        <?php if (!empty($flashSuccess) || !empty($flashError)): ?>
        <div class="mb-6"><?= $this->component('flash-messages', ['flashSuccess' => $flashSuccess ?? null, 'flashError' => $flashError ?? null]) ?></div>
        <?php endif ?>

        <?= $this->section('content') ?>
    </main>

    <?= $this->component('scripts') ?>
</body>
</html>
