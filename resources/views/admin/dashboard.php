<?php $this->layout('layouts/admin', [
    'title' => __('ui.admin_nav.dashboard'),
    'breadcrumbs' => [['label' => __('ui.admin_nav.admin_panel')], ['label' => __('ui.admin_nav.dashboard')]],
]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('ui.admin_nav.dashboard'),
    'description' => __('admin.dashboard.subtitle', ['name' => $userName]),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?= $this->component('stat-card', ['label' => __('admin.dashboard.pending_payments'), 'value' => (string) $pendingPayments, 'icon' => 'receipt-text', 'tone' => $pendingPayments > 0 ? 'warning' : 'neutral', 'caption' => __('admin.dashboard.pending_payments_caption'), 'href' => route('admin.payments.index')]) ?>
        <?= $this->component('stat-card', ['label' => __('admin.dashboard.active_members'), 'value' => (string) $activeMembers, 'icon' => 'users', 'tone' => 'success', 'href' => route('admin.memberships.index', ['status' => 'active'])]) ?>
        <?= $this->component('stat-card', ['label' => __('admin.dashboard.cash_this_month'), 'value' => format_rupiah($cashThisMonth), 'icon' => 'wallet', 'tone' => 'coral', 'href' => route('admin.reports.revenue')]) ?>
        <?= $this->component('stat-card', ['label' => __('admin.dashboard.registrations_today'), 'value' => (string) $registrationsToday, 'icon' => 'clipboard-list', 'tone' => 'info', 'href' => route('admin.registrations.index', ['date' => substr($now, 0, 10)])]) ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <?php $this->startComponent('card', ['title' => __('admin.dashboard.cash_chart')]) ?>
            <?= $this->component('chart', [
                'type' => 'bar',
                'label' => __('admin.dashboard.cash_chart'),
                'labels' => array_map(static fn (array $row): string => format_with_pattern($row['month'] . '-01', 'MMM yyyy'), $cashMonthly),
                'datasets' => [['label' => __('reports.revenue.cash_title'), 'data' => array_column($cashMonthly, 'amount')]],
                'format' => 'currency',
            ]) ?>
        <?= $this->endComponent() ?>
        <?php $this->startComponent('card', ['title' => __('admin.dashboard.registrations_chart')]) ?>
            <?= $this->component('chart', [
                'type' => 'doughnut',
                'label' => __('admin.dashboard.registrations_chart'),
                'labels' => array_column($registrationsByCategory, 'label'),
                'datasets' => [['label' => __('reports.columns.registered'), 'data' => array_column($registrationsByCategory, 'count')]],
            ]) ?>
        <?= $this->endComponent() ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <?php $this->startComponent('card', ['title' => __('admin.dashboard.today_sessions'), 'padding' => false, 'actions' => $this->component('button', ['label' => __('admin.dashboard.view_all'), 'href' => route('admin.sessions.index'), 'variant' => 'ghost', 'size' => 'sm'])]) ?>
            <?php if ($todaySessions === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('admin.dashboard.no_sessions_today')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($todaySessions as $session): ?>
                <?php
                $fill = (int) $session['capacity'] > 0 ? (int) round((int) $session['registered_count'] / (int) $session['capacity'] * 100) : 0;
                $isCancelled = $session['status'] === 'cancelled';
                $isDone = !$isCancelled && (string) $session['ends_at'] <= $now;
                ?>
                <li class="flex items-center justify-between gap-4 px-5 py-3 sm:px-6">
                    <div class="min-w-0">
                        <a href="<?= e(route('admin.sessions.show', ['id' => $session['id']])) ?>" class="font-medium text-stone-900 hover:text-coral-700"><?= e($session['class_name']) ?></a>
                        <p class="text-xs text-stone-500"><?= e(format_time($session['starts_at'])) ?> - <?= e(format_time($session['ends_at'])) ?> &middot; <?= e($session['instructor_name']) ?></p>
                    </div>
                    <div class="shrink-0 text-right">
                        <?php if ($isCancelled): ?>
                        <?= $this->component('badge', ['label' => __('admin.dashboard.cancelled'), 'tone' => 'danger']) ?>
                        <?php else: ?>
                        <p class="text-sm font-semibold tabular-nums text-stone-900"><?= e($session['registered_count'] . ' / ' . $session['capacity']) ?></p>
                        <p class="text-xs text-stone-500"><?= e($isDone ? __('admin.dashboard.completed') : $fill . '%') ?></p>
                        <?php endif ?>
                    </div>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('admin.dashboard.expiring'), 'padding' => false]) ?>
            <?php if ($expiringMemberships === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('admin.dashboard.no_expiring')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($expiringMemberships as $membership): ?>
                <li class="flex items-center justify-between gap-4 px-5 py-3 sm:px-6">
                    <div class="min-w-0">
                        <a href="<?= e(route('admin.memberships.show', ['id' => $membership['id']])) ?>" class="font-medium text-stone-900 hover:text-coral-700"><?= e($membership['member_name']) ?></a>
                        <p class="text-xs text-stone-500"><?= e($membership['category_name']) ?></p>
                    </div>
                    <span class="shrink-0 text-sm tabular-nums text-stone-600"><?= e(format_with_pattern($membership['ends_on'], 'd MMM yyyy')) ?></span>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </div>
</div>
<?php $this->end() ?>

<?php $this->start('scripts') ?>
<?= $this->component('chart-scripts') ?>
<?php $this->end() ?>
