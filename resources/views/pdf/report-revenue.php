<?php
$this->layout('layouts/pdf', ['title' => __('reports.revenue.title')]);
$monthLabel = static fn (string $month): string => format_with_pattern($month . '-01', 'MMMM yyyy');
?>

<?php $this->start('content') ?>
<h1><?= e(__('reports.revenue.title')) ?></h1>
<p class="subtitle"><?= e(__('reports.period_label', ['from' => format_date($filter->fromDate()), 'to' => format_date($filter->toDate())])) ?> &middot; <?= e($categoryName ?? __('reports.all_categories')) ?></p>

<table>
    <thead><tr><th><?= e(__('reports.columns.month')) ?></th><th class="number"><?= e(__('reports.columns.transactions')) ?></th><th class="number"><?= e(__('reports.revenue.cash_title')) ?></th><th class="number"><?= e(__('reports.revenue.period_title')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($cash['monthly'] as $index => $row): ?>
        <tr><td><?= e($monthLabel($row['month'])) ?></td><td class="number"><?= e((string) $row['count']) ?></td><td class="number"><?= e(format_rupiah($row['amount'])) ?></td><td class="number"><?= e(format_rupiah($periods['monthly'][$index]['amount'])) ?></td></tr>
        <?php endforeach ?>
        <tr class="total"><td><?= e(__('reports.columns.total')) ?></td><td class="number"><?= e((string) $cash['count']) ?></td><td class="number"><?= e(format_rupiah($cash['total'])) ?></td><td class="number"><?= e(format_rupiah($periods['total'])) ?></td></tr>
    </tbody>
</table>

<table>
    <thead><tr><th><?= e(__('reports.revenue.by_category')) ?></th><th class="number"><?= e(__('reports.columns.transactions')) ?></th><th class="number"><?= e(__('reports.columns.amount')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($cash['by_category'] as $row): ?>
        <tr><td><?= e($row['label']) ?></td><td class="number"><?= e((string) $row['count']) ?></td><td class="number"><?= e(format_rupiah($row['amount'])) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>

<table>
    <thead><tr><th><?= e(__('reports.revenue.by_duration')) ?></th><th class="number"><?= e(__('reports.columns.transactions')) ?></th><th class="number"><?= e(__('reports.columns.amount')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($cash['by_duration'] as $row): ?>
        <tr><td><?= e(__('ui.pricing.months', ['count' => (int) $row['months']])) ?></td><td class="number"><?= e((string) $row['count']) ?></td><td class="number"><?= e(format_rupiah($row['amount'])) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>

<p class="subtitle"><?= e(__('reports.revenue.reconcile_note')) ?></p>
<?php $this->end() ?>
