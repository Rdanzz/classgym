<?php

$filters = $filters ?? [];
$action = $action ?? '';
$searchable = $searchable ?? true;
$categoryOptions = $categoryOptions ?? null;
?>
<form method="get" action="<?= e($action) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card sm:flex-row sm:items-end">
    <?php if ($searchable): ?>
    <div class="flex-1">
        <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><?= icon('search', 'size-4.5') ?></span>
            <input id="filter-q" name="q" type="search" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e(__('admin.common.search_placeholder')) ?>" maxlength="100"
                   class="block h-10 w-full rounded-control border border-line bg-white pl-10 pr-3.5 text-sm text-stone-900 placeholder:text-stone-400 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
        </div>
    </div>
    <?php endif ?>
    <?php if ($categoryOptions !== null): ?>
    <div class="sm:w-52">
        <label for="filter-category" class="sr-only"><?= e(__('admin.fields.category')) ?></label>
        <select id="filter-category" name="category" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
            <option value=""><?= e(__('admin.common.all_categories')) ?></option>
            <?php foreach ($categoryOptions as $id => $name): ?>
            <option value="<?= e((string) $id) ?>" <?= (string) ($filters['category'] ?? '') === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <?php endif ?>
    <div class="sm:w-44">
        <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
        <select id="filter-status" name="status" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
            <option value=""><?= e(__('admin.common.all_statuses')) ?></option>
            <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= e(__('admin.common.active')) ?></option>
            <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>><?= e(__('admin.common.inactive')) ?></option>
        </select>
    </div>
    <div class="flex gap-2">
        <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
        <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => $action, 'variant' => 'ghost', 'size' => 'sm']) ?>
    </div>
</form>
