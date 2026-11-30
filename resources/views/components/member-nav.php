<?php

$path = $currentPath ?? '/';
$userName = $userName ?? '';
$unreadNotifications = (int) ($unreadNotifications ?? 0);
$items = [
    ['label' => __('ui.nav.dashboard'), 'path' => '/member/dashboard', 'route' => 'member.dashboard', 'icon' => 'layout-dashboard'],
    ['label' => __('ui.nav.memberships'), 'path' => '/member/memberships', 'route' => 'member.memberships', 'icon' => 'badge-check'],
    ['label' => __('ui.nav.member_schedule'), 'path' => '/member/schedule', 'route' => 'member.schedule', 'icon' => 'calendar-days'],
    ['label' => __('ui.nav.my_classes'), 'path' => '/member/classes', 'route' => 'member.classes', 'icon' => 'dumbbell'],
    ['label' => __('ui.nav.payments'), 'path' => '/member/payments', 'route' => 'member.payments', 'icon' => 'receipt-text'],
];

$isActive = static fn (string $itemPath): bool => $path === $itemPath || str_starts_with($path, $itemPath . '/');
$initial = mb_strtoupper(mb_substr($userName, 0, 1));
?>
<header class="sticky top-0 z-40 border-b border-line bg-white/90 backdrop-blur-xl">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-4 sm:px-6">
        <?= $this->component('brand', ['theme' => 'light', 'href' => route('member.dashboard')]) ?>

        <nav class="hidden md:block">
            <ul class="flex items-center gap-1">
                <?php foreach ($items as $item): ?>
                <li>
                    <a href="<?= e(isset($item['route']) ? route($item['route']) : url($item['path'])) ?>" class="<?= e(class_list([
                        'inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium transition',
                        'bg-ink-950 text-white' => $isActive($item['path']),
                        'text-stone-600 hover:bg-stone-100 hover:text-stone-900' => !$isActive($item['path']),
                    ])) ?>" <?= $isActive($item['path']) ? 'aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                </li>
                <?php endforeach ?>
            </ul>
        </nav>

        <div class="flex items-center gap-1.5">
            <a href="<?= e(route('member.notifications')) ?>" class="relative rounded-full p-2.5 text-stone-600 transition hover:bg-stone-100 hover:text-stone-900" aria-label="<?= e(__('ui.notifications')) ?>">
                <?= icon('bell', 'size-5') ?>
                <?php if ($unreadNotifications > 0): ?>
                <span class="absolute right-1.5 top-1.5 flex min-w-4 items-center justify-center rounded-full bg-coral-600 px-1 text-[0.625rem] font-bold leading-4 text-white"><?= e($unreadNotifications > 9 ? '9+' : (string) $unreadNotifications) ?></span>
                <?php endif ?>
            </a>
            <div class="relative">
                <button type="button" class="flex items-center gap-2 rounded-full p-1 pr-2 transition hover:bg-stone-100"
                        data-toggle="member-account-menu" aria-controls="member-account-menu" aria-expanded="false" aria-label="<?= e(__('ui.account_menu')) ?>">
                    <span class="flex size-8 items-center justify-center rounded-full bg-coral-600 font-display text-sm font-bold text-white"><?= e($initial) ?></span>
                    <?= icon('chevron-down', 'size-4 text-stone-500') ?>
                </button>
                <div id="member-account-menu" class="absolute right-0 mt-2 w-56 origin-top-right animate-fade-in rounded-card border border-line bg-white p-1.5 shadow-lift" hidden>
                    <p class="truncate px-3 py-2 text-sm font-semibold text-stone-900"><?= e($userName) ?></p>
                    <a href="<?= e(route('member.profile')) ?>" class="flex items-center gap-2.5 rounded-control px-3 py-2 text-sm text-stone-700 hover:bg-stone-100"><?= icon('user-round', 'size-4') ?><?= e(__('ui.nav.profile')) ?></a>
                    <a href="<?= e(route('member.testimonial')) ?>" class="flex items-center gap-2.5 rounded-control px-3 py-2 text-sm text-stone-700 hover:bg-stone-100"><?= icon('message-square-quote', 'size-4') ?><?= e(__('ui.nav.testimonial')) ?></a>
                    <form method="post" action="<?= e(route('logout')) ?>" class="mt-1 border-t border-line pt-1">
                        <?= csrf_field() ?>
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-control px-3 py-2 text-sm text-red-700 hover:bg-red-50"><?= icon('log-out', 'size-4') ?><?= e(__('ui.actions.logout')) ?></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>

<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl md:hidden">
    <ul class="grid grid-cols-5">
        <?php foreach ($items as $item): ?>
        <li>
            <a href="<?= e(isset($item['route']) ? route($item['route']) : url($item['path'])) ?>" class="<?= e(class_list([
                'flex flex-col items-center gap-1 py-2.5 text-[0.6875rem] font-medium',
                'text-coral-700' => $isActive($item['path']),
                'text-stone-500' => !$isActive($item['path']),
            ])) ?>" <?= $isActive($item['path']) ? 'aria-current="page"' : '' ?>>
                <?= icon($item['icon'], 'size-5') ?>
                <span><?= e($item['label']) ?></span>
            </a>
        </li>
        <?php endforeach ?>
    </ul>
</nav>
