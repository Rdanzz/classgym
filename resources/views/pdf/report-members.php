<?php
$this->layout('layouts/pdf', ['title' => __('reports.members.title')]);
$monthLabel = static fn (string $month): string => format_with_pattern($month . '-01', 'MMMM yyyy');
?>

<?php $this->start('content') ?>
<h1><?= e(__('reports.members.title')) ?></h1>
<p class="subtitle"><?= e(__('reports.period_label', ['from' => format_date($filter->fromDate()), 'to' => format_date($filter->toDate())])) ?> &middot; <?= e($categoryName ?? __('reports.all_categories')) ?> &middot; <?= e(__('reports.members.active_total')) ?>: <?= e((string) $activeTotal) ?></p>

<table>
    <thead><tr><th><?= e(__('reports.columns.category')) ?></th><th class="number"><?= e(__('reports.columns.active_members')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($activeByCategory as $row): ?>
        <tr><td><?= e($row['label']) ?></td><td class="number"><?= e((string) $row['count']) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>

<table>
    <thead><tr><th><?= e(__('reports.columns.month')) ?></th><th class="number"><?= e(__('reports.columns.new_members')) ?></th><th class="number"><?= e(__('reports.columns.expired')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($monthly as $row): ?>
        <tr><td><?= e($monthLabel($row['month'])) ?></td><td class="number"><?= e((string) $row['new']) ?></td><td class="number"><?= e((string) $row['expired']) ?></td></tr>
        <?php endforeach ?>
        <tr class="total"><td><?= e(__('reports.columns.total')) ?></td><td class="number"><?= e((string) array_sum(array_column($monthly, 'new'))) ?></td><td class="number"><?= e((string) array_sum(array_column($monthly, 'expired'))) ?></td></tr>
    </tbody>
</table>
<?php $this->end() ?>
