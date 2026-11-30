<?php

$path = $currentPath ?? '/';
$items = [
    ['label' => __('ui.nav.classes'), 'route' => 'classes.index', 'path' => '/classes'],
    ['label' => __('ui.nav.schedule'), 'route' => 'schedule', 'path' => '/schedule'],
    ['label' => __('ui.nav.instructors'), 'route' => 'instructors', 'path' => '/instructors'],
    ['label' => __('ui.nav.pricing'), 'route' => 'pricing', 'path' => '/pricing'],
    ['label' => __('ui.nav.about'), 'route' => 'about', 'path' => '/about'],
    ['label' => __('ui.nav.contact'), 'route' => 'contact', 'path' => '/contact'],
];

$user = $authUser ?? null;
$dashboardUrl = $user === null ? null : route(($user['role'] ?? '') === 'admin' ? 'admin.dashboard' : 'member.dashboard');

$isActive = static fn (string $itemPath): bool => $path === $itemPath || str_starts_with($path, $itemPath . '/');
?>
<header class="sticky top-0 z-40 border-b border-white/6 bg-ink-950/80 backdrop-blur-xl">
    <nav class="mx-auto flex h-18 max-w-7xl items-center justify-between gap-6 px-5 sm:px-8">
        <?= $this->component('brand', ['theme' => 'dark', 'logoUrl' => media_url(gym_profile()['logo_path']), 'appName' => gym_profile()['name']]) ?>

        <ul class="hidden items-center gap-1 lg:flex">
            <?php foreach ($items as $item): ?>
            <li>
                <a href="<?= e(route($item['route'])) ?>" class="<?= e(class_list([
                    'relative rounded-full px-3.5 py-2 text-sm font-medium transition',
                    'text-white after:absolute after:inset-x-3.5 after:-bottom-[1.15rem] after:h-0.5 after:rounded-full after:bg-coral-500' => $isActive($item['path']),
                    'text-ink-400 hover:text-white' => !$isActive($item['path']),
                ])) ?>" <?= $isActive($item['path']) ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
            </li>
            <?php endforeach ?>
        </ul>

        <div class="hidden items-center gap-2 lg:flex">
            <?php if ($dashboardUrl !== null): ?>
            <?= $this->component('button', ['label' => __('ui.nav.dashboard'), 'href' => $dashboardUrl, 'size' => 'sm', 'icon' => 'layout-dashboard']) ?>
            <?php else: ?>
            <?= $this->component('button', ['label' => __('ui.actions.login'), 'href' => route('login'), 'variant' => 'ghost-dark', 'size' => 'sm']) ?>
            <?= $this->component('button', ['label' => __('ui.actions.join_now'), 'href' => route('register'), 'size' => 'sm', 'iconRight' => 'arrow-up-right']) ?>
            <?php endif ?>
        </div>

        <button type="button" class="-mr-2 rounded-control p-2 text-ink-300 transition hover:bg-white/5 hover:text-white lg:hidden"
                data-toggle="public-menu" aria-controls="public-menu" aria-expanded="false" aria-label="<?= e(__('ui.open_menu')) ?>">
            <?= icon('menu', 'size-6') ?>
        </button>
    </nav>

    <div id="public-menu" class="border-t border-white/6 bg-ink-950 px-5 pb-6 pt-3 lg:hidden" hidden>
        <ul class="space-y-1">
            <?php foreach ($items as $item): ?>
            <li>
                <a href="<?= e(route($item['route'])) ?>" class="<?= e(class_list([
                    'flex items-center justify-between rounded-control px-3 py-3 text-base font-medium',
                    'bg-white/5 text-white' => $isActive($item['path']),
                    'text-ink-300 hover:bg-white/5 hover:text-white' => !$isActive($item['path']),
                ])) ?>"><?= e($item['label']) ?><?= icon('chevron-right', 'size-4 text-ink-500') ?></a>
            </li>
            <?php endforeach ?>
        </ul>
        <div class="mt-5 grid grid-cols-2 gap-3">
            <?php if ($dashboardUrl !== null): ?>
            <div class="col-span-2"><?= $this->component('button', ['label' => __('ui.nav.dashboard'), 'href' => $dashboardUrl, 'full' => true, 'icon' => 'layout-dashboard']) ?></div>
            <?php else: ?>
            <?= $this->component('button', ['label' => __('ui.actions.login'), 'href' => route('login'), 'variant' => 'outline-dark', 'full' => true]) ?>
            <?= $this->component('button', ['label' => __('ui.actions.join_now'), 'href' => route('register'), 'full' => true]) ?>
            <?php endif ?>
        </div>
    </div>
</header>
