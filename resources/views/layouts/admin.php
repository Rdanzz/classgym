<!doctype html>
<html lang="id">
<head>
    <?= $this->component('head', ['title' => $title ?? null, 'appName' => $appName ?? null, 'themeColor' => '#0b0b0f']) ?>
</head>
<body class="min-h-dvh bg-surface text-stone-700">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-control focus:bg-ink-950 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white"><?= e(__('ui.skip_to_content')) ?></a>

    <?= $this->component('admin-sidebar', ['currentPath' => $currentPath ?? '/']) ?>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur-xl">
            <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" class="-ml-2 rounded-control p-2 text-stone-600 transition hover:bg-stone-100 lg:hidden"
                            data-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="<?= e(__('ui.open_menu')) ?>">
                        <?= icon('panel-left', 'size-5') ?>
                    </button>
                    <?php if (!empty($breadcrumbs)): ?>
                    <div class="hidden min-w-0 sm:block"><?= $this->component('breadcrumb', ['items' => $breadcrumbs]) ?></div>
                    <?php endif ?>
                </div>
                <div class="relative">
                    <button type="button" class="flex items-center gap-2.5 rounded-full p-1 pr-2 transition hover:bg-stone-100"
                            data-toggle="admin-account-menu" aria-controls="admin-account-menu" aria-expanded="false" aria-label="<?= e(__('ui.account_menu')) ?>">
                        <span class="flex size-8 items-center justify-center rounded-full bg-ink-950 font-display text-sm font-bold text-white"><?= e(mb_strtoupper(mb_substr($userName ?? 'A', 0, 1))) ?></span>
                        <span class="hidden text-sm font-medium text-stone-800 sm:block"><?= e($userName ?? '') ?></span>
                        <?= icon('chevron-down', 'size-4 text-stone-500') ?>
                    </button>
                    <div id="admin-account-menu" class="absolute right-0 mt-2 w-56 origin-top-right animate-fade-in rounded-card border border-line bg-white p-1.5 shadow-lift" hidden>
                        <a href="<?= e(url('/admin/account')) ?>" class="flex items-center gap-2.5 rounded-control px-3 py-2 text-sm text-stone-700 hover:bg-stone-100"><?= icon('user-round', 'size-4') ?><?= e(__('ui.nav.profile')) ?></a>
                        <form method="post" action="<?= e(route('logout')) ?>" class="mt-1 border-t border-line pt-1">
                            <?= csrf_field() ?>
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-control px-3 py-2 text-sm text-red-700 hover:bg-red-50"><?= icon('log-out', 'size-4') ?><?= e(__('ui.actions.logout')) ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content" class="px-4 py-8 sm:px-6 lg:px-8">
            <?php if ($this->hasSection('header')): ?>
            <div class="mb-8"><?= $this->section('header') ?></div>
            <?php endif ?>

            <?php if (!empty($flashSuccess) || !empty($flashError)): ?>
            <div class="mb-6"><?= $this->component('flash-messages', ['flashSuccess' => $flashSuccess ?? null, 'flashError' => $flashError ?? null]) ?></div>
            <?php endif ?>

            <?= $this->section('content') ?>
        </main>
    </div>

    <?= $this->component('scripts') ?>
</body>
</html>
