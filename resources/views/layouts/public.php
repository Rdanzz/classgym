<!doctype html>
<html lang="id" class="scroll-smooth" data-theme="dark">
<head>
    <?= $this->component('head', ['title' => $title ?? null, 'description' => $description ?? null, 'appName' => $appName ?? null]) ?>
</head>
<body class="flex min-h-dvh flex-col bg-ink-950 text-ink-300 selection:bg-coral-500/30 selection:text-white">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink-950"><?= e(__('ui.skip_to_content')) ?></a>

    <?= $this->component('public-navbar', ['currentPath' => $currentPath ?? '/']) ?>

    <?php if (!empty($flashSuccess) || !empty($flashError)): ?>
    <div class="mx-auto w-full max-w-7xl px-5 pt-6 sm:px-8">
        <?= $this->component('flash-messages', ['flashSuccess' => $flashSuccess ?? null, 'flashError' => $flashError ?? null]) ?>
    </div>
    <?php endif ?>

    <main id="main-content" class="flex-1">
        <?= $this->section('content') ?>
    </main>

    <?= $this->component('public-footer') ?>

    <?= $this->component('scripts') ?>
</body>
</html>
