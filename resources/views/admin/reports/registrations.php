<?php
$this->layout('layouts/admin', ['title' => __('reports.registrations.title'), 'breadcrumbs' => $breadcrumbs]);
$topClasses = array_slice($perClass, 0, 10);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('reports.registrations.title'), 'description' => __('reports.registrations.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-6">
    <?= $this->insert('admin/reports/partials/filter', ['report' => $report, 'filter' => $filter, 'categoryOptions' => $categoryOptions]) ?>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?= $this->component('stat-card', ['label' => __('reports.registrations.registered'), 'value' => (string) $totals['registered'], 'icon' => 'clipboard-check', 'tone' => 'coral']) ?>
        <?= $this->component('stat-card', ['label' => __('reports.registrations.fill_rate'), 'value' => $totals['fill_rate'] . '%', 'icon' => 'gauge', 'tone' => 'info']) ?>
        <?= $this->component('stat-card', ['label' => __('reports.registrations.cancelled_by_member'), 'value' => (string) $totals['cancelled_by_member'], 'icon' => 'user-x', 'tone' => 'neutral']) ?>
        <?= $this->component('stat-card', ['label' => __('reports.registrations.cancelled_by_gym'), 'value' => (string) $totals['cancelled_by_gym'], 'icon' => 'calendar-x', 'tone' => 'warning']) ?>
    </div>

    <?php $this->startComponent('card', ['title' => __('reports.registrations.per_class_title')]) ?>
        <?= $this->component('chart', [
            'type' => 'bar',
            'horizontal' => true,
            'label' => __('reports.registrations.per_class_title'),
            'labels' => array_column($topClasses, 'class_name'),
            'datasets' => [
                ['label' => __('reports.columns.registered'), 'data' => array_column($topClasses, 'registered')],
                ['label' => __('reports.columns.cancelled_by_member'), 'data' => array_column($topClasses, 'cancelled_by_member')],
            ],
        ]) ?>
    <?= $this->endComponent() ?>

    <?php $this->startComponent('table', ['caption' => __('reports.registrations.per_class_title'), 'columns' => [
        ['label' => __('reports.columns.class')],
        ['label' => __('reports.columns.sessions'), 'align' => 'right'],
        ['label' => __('reports.columns.capacity'), 'align' => 'right'],
        ['label' => __('reports.columns.registered'), 'align' => 'right'],
        ['label' => __('reports.columns.fill_rate'), 'align' => 'right'],
        ['label' => __('reports.columns.cancelled_by_member'), 'align' => 'right'],
        ['label' => __('reports.columns.cancelled_by_gym'), 'align' => 'right'],
    ], 'empty' => $perClass === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
        <?php foreach ($perClass as $row): ?>
        <tr>
            <td><p class="font-medium text-stone-900"><?= e($row['class_name']) ?></p><p class="text-xs text-stone-500"><?= e($row['category_name']) ?></p></td>
            <td class="text-right tabular-nums"><?= e((string) $row['sessions']) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $row['capacity']) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $row['registered']) ?></td>
            <td class="text-right tabular-nums"><?= e($row['fill_rate'] . '%') ?></td>
            <td class="text-right tabular-nums"><?= e((string) $row['cancelled_by_member']) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $row['cancelled_by_gym']) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <div>
        <h2 class="font-display text-lg font-bold text-stone-900"><?= e(__('reports.registrations.per_session_title')) ?></h2>
        <p class="mb-4 text-sm text-stone-500"><?= e(__('reports.registrations.per_session_limit')) ?></p>
        <?php $this->startComponent('table', ['columns' => [
            ['label' => __('reports.columns.session')],
            ['label' => __('reports.columns.class')],
            ['label' => __('reports.columns.registered'), 'align' => 'right'],
            ['label' => __('reports.columns.fill_rate'), 'align' => 'right'],
            ['label' => __('reports.columns.cancelled'), 'align' => 'right'],
        ], 'empty' => $perSession === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
            <?php foreach ($perSession as $row): ?>
            <tr>
                <td class="whitespace-nowrap"><?= e(format_datetime($row['starts_at'])) ?></td>
                <td><?= e($row['class_name']) ?><?php if ($row['status'] === 'cancelled'): ?> <?= $this->component('badge', ['label' => __('reports.registrations.session_cancelled'), 'tone' => 'danger']) ?><?php endif ?></td>
                <td class="text-right tabular-nums"><?= e($row['registered'] . ' / ' . $row['capacity']) ?></td>
                <td class="text-right tabular-nums"><?= e($row['fill_rate'] . '%') ?></td>
                <td class="text-right tabular-nums"><?= e((string) $row['cancelled']) ?></td>
            </tr>
            <?php endforeach ?>
        <?= $this->endComponent() ?>
    </div>
</div>
<?php $this->end() ?>

<?php $this->start('scripts') ?>
<?= $this->component('chart-scripts') ?>
<?php $this->end() ?>
