<?php
$inputClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
$exportUrl = static fn (string $format): string => route('admin.reports.export', array_merge(['report' => $report], $filter->query(['format' => $format])));
?>
<form method="get" action="<?= e(route('admin.reports.' . $report)) ?>" class="grid gap-3 rounded-card border border-line bg-white p-4 shadow-card md:grid-cols-2 xl:grid-cols-[10rem_10rem_minmax(0,14rem)_auto_1fr] xl:items-end">
    <div>
        <label for="filter-from" class="mb-1 block text-xs font-medium text-stone-500"><?= e(__('reports.filter.from')) ?></label>
        <input id="filter-from" type="date" name="from" value="<?= e($filter->fromDate()) ?>" class="<?= e($inputClass) ?>">
    </div>
    <div>
        <label for="filter-to" class="mb-1 block text-xs font-medium text-stone-500"><?= e(__('reports.filter.to')) ?></label>
        <input id="filter-to" type="date" name="to" value="<?= e($filter->toDate()) ?>" class="<?= e($inputClass) ?>">
    </div>
    <div>
        <label for="filter-category" class="mb-1 block text-xs font-medium text-stone-500"><?= e(__('reports.filter.category')) ?></label>
        <select id="filter-category" name="category" class="<?= e($inputClass) ?>">
            <option value=""><?= e(__('reports.all_categories')) ?></option>
            <?php foreach ($categoryOptions as $id => $name): ?>
            <option value="<?= e((string) $id) ?>" <?= $filter->categoryId === (int) $id ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="flex gap-2">
        <?= $this->component('button', ['label' => __('reports.filter.apply'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
        <?= $this->component('button', ['label' => __('reports.filter.reset'), 'href' => route('admin.reports.' . $report), 'variant' => 'ghost', 'size' => 'sm']) ?>
    </div>
    <div class="flex flex-wrap gap-2 xl:justify-end">
        <?= $this->component('button', ['label' => __('reports.filter.export_csv'), 'href' => $exportUrl('csv'), 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'file-spreadsheet']) ?>
        <?= $this->component('button', ['label' => __('reports.filter.export_pdf'), 'href' => $exportUrl('pdf'), 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'file-text']) ?>
    </div>
    <p class="text-xs text-stone-400 md:col-span-2 xl:col-span-5"><?= e(__('reports.filter.max_range')) ?></p>
</form>
