<?php
$this->layout('layouts/admin', ['title' => __('reports.revenue.title'), 'breadcrumbs' => $breadcrumbs]);
$monthLabel = static fn (string $month): string => format_with_pattern($month . '-01', 'MMM yyyy');
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('reports.revenue.title'), 'description' => __('reports.revenue.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-6">
    <?= $this->insert('admin/reports/partials/filter', ['report' => $report, 'filter' => $filter, 'categoryOptions' => $categoryOptions]) ?>

    <div class="grid gap-4 sm:grid-cols-2">
        <?= $this->component('stat-card', ['label' => __('reports.revenue.cash_title'), 'value' => format_rupiah($cash['total']), 'icon' => 'wallet', 'tone' => 'coral', 'caption' => __('reports.revenue.transactions_count', ['count' => $cash['count']])]) ?>
        <?= $this->component('stat-card', ['label' => __('reports.revenue.period_title'), 'value' => format_rupiah($periods['total']), 'icon' => 'calendar-range', 'tone' => 'info', 'caption' => __('reports.revenue.periods_count', ['count' => $periods['count']])]) ?>
    </div>

    <?php $this->startComponent('card', ['title' => __('reports.revenue.cash_title') . ' / ' . __('reports.revenue.period_title')]) ?>
        <?= $this->component('chart', [
            'type' => 'bar',
            'label' => __('reports.revenue.title'),
            'labels' => array_map(static fn (array $row): string => $monthLabel($row['month']), $cash['monthly']),
            'datasets' => [
                ['label' => __('reports.revenue.cash_title'), 'data' => array_column($cash['monthly'], 'amount')],
                ['label' => __('reports.revenue.period_title'), 'data' => array_column($periods['monthly'], 'amount')],
            ],
            'format' => 'currency',
        ]) ?>
        <p class="mt-4 text-xs text-stone-500"><?= e(__('reports.revenue.reconcile_note')) ?></p>
    <?= $this->endComponent() ?>

    <?php $this->startComponent('table', ['columns' => [['label' => __('reports.columns.month')], ['label' => __('reports.columns.transactions'), 'align' => 'right'], ['label' => __('reports.revenue.cash_title'), 'align' => 'right'], ['label' => __('reports.revenue.period_title'), 'align' => 'right']]]) ?>
            <?php foreach ($cash['monthly'] as $index => $row): ?>
            <tr>
                <td class="whitespace-nowrap"><?= e($monthLabel($row['month'])) ?></td>
                <td class="text-right tabular-nums"><?= e((string) $row['count']) ?></td>
                <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($row['amount'])) ?></td>
                <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($periods['monthly'][$index]['amount'])) ?></td>
            </tr>
            <?php endforeach ?>
            <tr class="font-semibold text-stone-900">
                <td><?= e(__('reports.columns.total')) ?></td>
                <td class="text-right tabular-nums"><?= e((string) $cash['count']) ?></td>
                <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($cash['total'])) ?></td>
                <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($periods['total'])) ?></td>
            </tr>
    <?= $this->endComponent() ?>

    <div class="grid gap-6 xl:grid-cols-3">
            <?php $this->startComponent('table', ['caption' => __('reports.revenue.by_category'), 'columns' => [['label' => __('reports.columns.category')], ['label' => __('reports.columns.transactions'), 'align' => 'right'], ['label' => __('reports.revenue.cash_title'), 'align' => 'right']], 'empty' => $cash['by_category'] === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
                <?php foreach ($cash['by_category'] as $row): ?>
                <tr><td><?= e($row['label']) ?></td><td class="text-right tabular-nums"><?= e((string) $row['count']) ?></td><td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($row['amount'])) ?></td></tr>
                <?php endforeach ?>
            <?= $this->endComponent() ?>
            <?php $this->startComponent('table', ['caption' => __('reports.revenue.by_duration'), 'columns' => [['label' => __('reports.columns.duration')], ['label' => __('reports.columns.transactions'), 'align' => 'right'], ['label' => __('reports.revenue.cash_title'), 'align' => 'right']], 'empty' => $cash['by_duration'] === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
                <?php foreach ($cash['by_duration'] as $row): ?>
                <tr><td><?= e(__('ui.pricing.months', ['count' => (int) $row['months']])) ?></td><td class="text-right tabular-nums"><?= e((string) $row['count']) ?></td><td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($row['amount'])) ?></td></tr>
                <?php endforeach ?>
            <?= $this->endComponent() ?>
            <?php $this->startComponent('table', ['caption' => __('reports.revenue.period_by_category'), 'columns' => [['label' => __('reports.columns.category')], ['label' => __('reports.columns.periods'), 'align' => 'right'], ['label' => __('reports.revenue.period_title'), 'align' => 'right']], 'empty' => $periods['by_category'] === [], 'emptyTitle' => __('reports.no_data'), 'emptyDescription' => '']) ?>
                <?php foreach ($periods['by_category'] as $row): ?>
                <tr><td><?= e($row['label']) ?></td><td class="text-right tabular-nums"><?= e((string) $row['count']) ?></td><td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($row['amount'])) ?></td></tr>
                <?php endforeach ?>
            <?= $this->endComponent() ?>
    </div>
</div>
<?php $this->end() ?>

<?php $this->start('scripts') ?>
<?= $this->component('chart-scripts') ?>
<?php $this->end() ?>
