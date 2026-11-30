<?php $this->layout('layouts/admin', ['title' => __('schedules.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('schedules.title'),
    'description' => __('schedules.description'),
    'actions' => $this->component('button', ['label' => __('schedules.create'), 'href' => route('admin.schedules.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.schedules.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card sm:flex-row sm:items-end">
        <div class="flex-1">
            <label for="filter-class" class="sr-only"><?= e(__('schedules.fields.class')) ?></label>
            <select id="filter-class" name="class" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
                <option value=""><?= e(__('schedules.all_classes')) ?></option>
                <?php foreach ($classOptions as $id => $name): ?>
                <option value="<?= e((string) $id) ?>" <?= (string) ($filters['class'] ?? '') === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="sm:w-44">
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
                <option value=""><?= e(__('admin.common.all_statuses')) ?></option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>><?= e(__('admin.common.active')) ?></option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>><?= e(__('admin.common.inactive')) ?></option>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.schedules.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('schedules.fields.day')],
            ['label' => __('schedules.fields.time')],
            ['label' => __('schedules.fields.class')],
            ['label' => __('schedules.fields.instructor')],
            ['label' => __('schedules.fields.capacity'), 'align' => 'right'],
            ['label' => __('schedules.fields.period')],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'calendar-range',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $schedule): ?>
        <tr>
            <td class="whitespace-nowrap font-medium text-stone-900"><?= e(__('schedules.days.' . $schedule['day_of_week'])) ?></td>
            <td class="whitespace-nowrap tabular-nums"><?= e(substr((string) $schedule['start_time'], 0, 5)) ?> - <?= e(substr((string) $schedule['end_time'], 0, 5)) ?></td>
            <td class="whitespace-nowrap"><?= e($schedule['class_name']) ?></td>
            <td class="whitespace-nowrap"><?= e($schedule['instructor_name']) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $schedule['capacity']) ?></td>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_short_date($schedule['effective_from'])) ?> - <?= e($schedule['effective_until'] !== null ? format_short_date($schedule['effective_until']) : __('schedules.no_end')) ?></td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $schedule['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.schedules', 'id' => $schedule['id'], 'isActive' => (int) $schedule['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.schedules.index']) ?>
</div>
<?php $this->end() ?>
