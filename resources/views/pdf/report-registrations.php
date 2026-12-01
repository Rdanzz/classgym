<?php $this->layout('layouts/pdf', ['title' => __('reports.registrations.title')]) ?>

<?php $this->start('content') ?>
<h1><?= e(__('reports.registrations.title')) ?></h1>
<p class="subtitle"><?= e(__('reports.period_label', ['from' => format_date($filter->fromDate()), 'to' => format_date($filter->toDate())])) ?> &middot; <?= e($categoryName ?? __('reports.all_categories')) ?> &middot; <?= e(__('reports.registrations.fill_rate')) ?>: <?= e($totals['fill_rate'] . '%') ?></p>

<table>
    <thead><tr><th><?= e(__('reports.columns.class')) ?></th><th class="number"><?= e(__('reports.columns.sessions')) ?></th><th class="number"><?= e(__('reports.columns.registered')) ?></th><th class="number"><?= e(__('reports.columns.fill_rate')) ?></th><th class="number"><?= e(__('reports.columns.cancelled_by_member')) ?></th><th class="number"><?= e(__('reports.columns.cancelled_by_gym')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($perClass as $row): ?>
        <tr><td><?= e($row['class_name']) ?></td><td class="number"><?= e((string) $row['sessions']) ?></td><td class="number"><?= e($row['registered'] . ' / ' . $row['capacity']) ?></td><td class="number"><?= e($row['fill_rate'] . '%') ?></td><td class="number"><?= e((string) $row['cancelled_by_member']) ?></td><td class="number"><?= e((string) $row['cancelled_by_gym']) ?></td></tr>
        <?php endforeach ?>
        <tr class="total"><td><?= e(__('reports.columns.total')) ?></td><td class="number"><?= e((string) $totals['sessions']) ?></td><td class="number"><?= e($totals['registered'] . ' / ' . $totals['capacity']) ?></td><td class="number"><?= e($totals['fill_rate'] . '%') ?></td><td class="number"><?= e((string) $totals['cancelled_by_member']) ?></td><td class="number"><?= e((string) $totals['cancelled_by_gym']) ?></td></tr>
    </tbody>
</table>

<table>
    <thead><tr><th><?= e(__('reports.columns.session')) ?></th><th><?= e(__('reports.columns.class')) ?></th><th class="number"><?= e(__('reports.columns.registered')) ?></th><th class="number"><?= e(__('reports.columns.cancelled')) ?></th></tr></thead>
    <tbody>
        <?php foreach ($perSession as $row): ?>
        <tr><td><?= e(format_datetime($row['starts_at'])) ?></td><td><?= e($row['class_name']) ?></td><td class="number"><?= e($row['registered'] . ' / ' . $row['capacity']) ?></td><td class="number"><?= e((string) $row['cancelled']) ?></td></tr>
        <?php endforeach ?>
    </tbody>
</table>
<?php $this->end() ?>
