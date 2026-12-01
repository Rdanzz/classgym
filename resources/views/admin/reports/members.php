<?php
$this->layout('layouts/admin', ['title' => __('reports.members.title'), 'breadcrumbs' => $breadcrumbs]);
$monthLabel = static fn (string $month): string => format_with_pattern($month . '-01', 'MMM yyyy');
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('reports.members.title'), 'description' => __('reports.members.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-6">
    <?= $this->insert('admin/reports/partials/filter', ['report' => $report, 'filter' => $filter, 'categoryOptions' => $categoryOptions]) ?>

    <div class="grid gap-4 sm:grid-cols-3">
        <?= $this->component('stat-card', ['label' => __('reports.members.active_total'), 'value' => (string) $activeTotal, 'icon' => 'users', 'tone' => 'success']) ?>
        <?= $this->component('stat-card', ['label' => __('reports.members.new_total'), 'value' => (string) array_sum(array_column($monthly, 'new')), 'icon' => 'user-plus', 'tone' => 'coral']) ?>
        <?= $this->component('stat-card', ['label' => __('reports.members.expired_total'), 'value' => (string) array_sum(array_column($monthly, 'expired')), 'icon' => 'user-minus', 'tone' => 'neutral']) ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <?php $this->startComponent('card', ['title' => __('reports.members.monthly_title')]) ?>
            <?= $this->component('chart', [
                'type' => 'line',
                'label' => __('reports.members.monthly_title'),
                'labels' => array_map(static fn (array $row): string => $monthLabel($row['month']), $monthly),
                'datasets' => [
                    ['label' => __('reports.columns.new_members'), 'data' => array_column($monthly, 'new')],
                    ['label' => __('reports.columns.expired'), 'data' => array_column($monthly, 'expired')],
                ],
            ]) ?>
        <?= $this->endComponent() ?>
        <?php $this->startComponent('card', ['title' => __('reports.members.active_title')]) ?>
            <?= $this->component('chart', [
                'type' => 'bar',
                'horizontal' => true,
                'label' => __('reports.members.active_title'),
                'labels' => array_column($activeByCategory, 'label'),
                'datasets' => [['label' => __('reports.columns.active_members'), 'data' => array_column($activeByCategory, 'count')]],
            ]) ?>
        <?= $this->endComponent() ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <?php $this->startComponent('table', ['caption' => __('reports.members.monthly_title'), 'columns' => [['label' => __('reports.columns.month')], ['label' => __('reports.columns.new_members'), 'align' => 'right'], ['label' => __('reports.columns.expired'), 'align' => 'right']]]) ?>
            <?php foreach ($monthly as $row): ?>
            <tr><td class="whitespace-nowrap"><?= e($monthLabel($row['month'])) ?></td><td class="text-right tabular-nums"><?= e((string) $row['new']) ?></td><td class="text-right tabular-nums"><?= e((string) $row['expired']) ?></td></tr>
            <?php endforeach ?>
        <?= $this->endComponent() ?>
        <?php $this->startComponent('table', ['caption' => __('reports.members.active_title'), 'columns' => [['label' => __('reports.columns.category')], ['label' => __('reports.columns.active_members'), 'align' => 'right']], 'empty' => $activeByCategory === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
            <?php foreach ($activeByCategory as $row): ?>
            <tr><td><?= e($row['label']) ?></td><td class="text-right tabular-nums"><?= e((string) $row['count']) ?></td></tr>
            <?php endforeach ?>
        <?= $this->endComponent() ?>
    </div>
</div>
<?php $this->end() ?>

<?php $this->start('scripts') ?>
<?= $this->component('chart-scripts') ?>
<?php $this->end() ?>
