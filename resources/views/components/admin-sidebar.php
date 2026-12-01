<?php

$path = $currentPath ?? '/';
$groups = [
    ['label' => __('ui.admin_nav.main'), 'items' => [
        ['label' => __('ui.admin_nav.dashboard'), 'path' => '/admin/dashboard', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
    ]],
    ['label' => __('ui.admin_nav.operations'), 'items' => [
        ['label' => __('ui.admin_nav.payments'), 'path' => '/admin/payments', 'route' => 'admin.payments.index', 'icon' => 'receipt-text'],
        ['label' => __('ui.admin_nav.memberships'), 'path' => '/admin/memberships', 'route' => 'admin.memberships.index', 'icon' => 'badge-check'],
        ['label' => __('ui.admin_nav.registrations'), 'path' => '/admin/registrations', 'route' => 'admin.registrations.index', 'icon' => 'clipboard-list'],
        ['label' => __('ui.admin_nav.sessions'), 'path' => '/admin/sessions', 'route' => 'admin.sessions.index', 'icon' => 'calendar-clock'],
    ]],
    ['label' => __('ui.admin_nav.master_data'), 'items' => [
        ['label' => __('ui.admin_nav.categories'), 'path' => '/admin/categories', 'route' => 'admin.categories.index', 'icon' => 'shapes'],
        ['label' => __('ui.admin_nav.classes'), 'path' => '/admin/classes', 'route' => 'admin.classes.index', 'icon' => 'dumbbell'],
        ['label' => __('ui.admin_nav.schedules'), 'path' => '/admin/schedules', 'route' => 'admin.schedules.index', 'icon' => 'calendar-range'],
        ['label' => __('ui.admin_nav.instructors'), 'path' => '/admin/instructors', 'route' => 'admin.instructors.index', 'icon' => 'user-star'],
        ['label' => __('ui.admin_nav.plans'), 'path' => '/admin/plans', 'route' => 'admin.plans.index', 'icon' => 'tags'],
        ['label' => __('ui.admin_nav.bank_accounts'), 'path' => '/admin/bank-accounts', 'route' => 'admin.bank-accounts.index', 'icon' => 'landmark'],
    ]],
    ['label' => __('ui.admin_nav.users'), 'items' => [
        ['label' => __('ui.admin_nav.members'), 'path' => '/admin/members', 'route' => 'admin.members.index', 'icon' => 'users'],
        ['label' => __('ui.admin_nav.admins'), 'path' => '/admin/admins', 'route' => 'admin.admins.index', 'icon' => 'shield-user'],
    ]],
    ['label' => __('ui.admin_nav.content'), 'items' => [
        ['label' => __('ui.admin_nav.testimonials'), 'path' => '/admin/testimonials', 'route' => 'admin.testimonials.index', 'icon' => 'message-square-quote'],
        ['label' => __('ui.admin_nav.settings'), 'path' => '/admin/settings', 'route' => 'admin.settings.edit', 'icon' => 'settings'],
    ]],
    ['label' => __('ui.admin_nav.analytics'), 'items' => [
        ['label' => __('ui.admin_nav.revenue_report'), 'path' => '/admin/reports/revenue', 'route' => 'admin.reports.revenue', 'icon' => 'chart-column'],
        ['label' => __('ui.admin_nav.member_report'), 'path' => '/admin/reports/members', 'route' => 'admin.reports.members', 'icon' => 'chart-line'],
        ['label' => __('ui.admin_nav.registration_report'), 'path' => '/admin/reports/registrations', 'route' => 'admin.reports.registrations', 'icon' => 'chart-pie'],
    ]],
    ['label' => __('ui.admin_nav.system'), 'items' => [
        ['label' => __('ui.admin_nav.activity_logs'), 'path' => '/admin/activity-logs', 'route' => 'admin.activity-logs.index', 'icon' => 'history'],
    ]],
];

$isActive = static fn (string $itemPath): bool => $path === $itemPath || str_starts_with($path, $itemPath . '/');
?>
<aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-ink-950 transition-transform duration-200 data-[open=true]:translate-x-0 lg:translate-x-0">
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/6 px-5">
        <?= $this->component('brand', ['theme' => 'dark', 'href' => route('admin.dashboard')]) ?>
        <span class="rounded-full bg-white/8 px-2 py-0.5 text-[0.625rem] font-semibold uppercase tracking-wider text-ink-300"><?= e(__('ui.admin_nav.admin_panel')) ?></span>
    </div>
    <nav class="scrollbar-dark flex-1 overflow-y-auto px-3 py-5">
        <?php foreach ($groups as $group): ?>
        <div class="mb-5">
            <p class="px-3 pb-2 text-[0.6875rem] font-semibold uppercase tracking-[0.18em] text-ink-500"><?= e($group['label']) ?></p>
            <ul class="space-y-0.5">
                <?php foreach ($group['items'] as $item): ?>
                <li>
                    <a href="<?= e(isset($item['route']) ? route($item['route']) : url($item['path'])) ?>" class="<?= e(class_list([
                        'group relative flex items-center gap-3 rounded-control px-3 py-2 text-sm font-medium transition',
                        'bg-white/8 text-white before:absolute before:inset-y-2 before:-left-3 before:w-1 before:rounded-r-full before:bg-coral-500' => $isActive($item['path']),
                        'text-ink-400 hover:bg-white/5 hover:text-white' => !$isActive($item['path']),
                    ])) ?>" <?= $isActive($item['path']) ? 'aria-current="page"' : '' ?>>
                        <span class="<?= e($isActive($item['path']) ? 'text-coral-400' : 'text-ink-500 group-hover:text-ink-300') ?>"><?= icon($item['icon'], 'size-4.5') ?></span>
                        <?= e($item['label']) ?>
                    </a>
                </li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endforeach ?>
    </nav>
</aside>
<div class="fixed inset-0 z-40 bg-ink-950/60 backdrop-blur-sm lg:hidden" data-sidebar-backdrop hidden></div>
