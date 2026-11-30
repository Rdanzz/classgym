<?php $this->layout('layouts/admin', ['title' => __('admin.classes.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.classes.title'),
    'description' => __('admin.classes.description'),
    'actions' => $this->component('button', ['label' => __('admin.classes.create'), 'href' => route('admin.classes.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?= $this->insert('admin/partials/list-toolbar', ['filters' => $filters, 'action' => route('admin.classes.index'), 'categoryOptions' => $categoryOptions]) ?>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('admin.fields.name')],
            ['label' => __('admin.fields.category')],
            ['label' => __('admin.fields.instructor')],
            ['label' => __('admin.fields.capacity'), 'align' => 'right'],
            ['label' => __('admin.fields.flags')],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'dumbbell',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => $filters['q'] !== '' || $filters['status'] !== '' || $filters['category'] !== null ? __('admin.common.no_results') : __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $class): ?>
        <tr>
            <td>
                <p class="font-medium text-stone-900"><?= e($class['name']) ?></p>
                <p class="text-xs text-stone-500"><?= e(__('ui.class.minutes', ['count' => (int) $class['duration_minutes']])) ?> &middot; <?= e(__('enums.difficulty.' . $class['difficulty'])) ?></p>
            </td>
            <td class="whitespace-nowrap"><?= e($class['category_name']) ?></td>
            <td class="whitespace-nowrap"><?= e($class['instructor_name'] ?? __('admin.classes.no_instructor')) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $class['default_capacity']) ?></td>
            <td>
                <div class="flex flex-wrap gap-1.5">
                    <?php if ((int) $class['is_women_only'] === 1): ?>
                    <?= $this->component('badge', ['label' => __('ui.class.women_only'), 'tone' => 'coral', 'icon' => 'venus']) ?>
                    <?php endif ?>
                    <?php if ((int) $class['is_featured'] === 1): ?>
                    <?= $this->component('badge', ['label' => __('admin.fields.featured'), 'tone' => 'info', 'icon' => 'star']) ?>
                    <?php endif ?>
                </div>
            </td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $class['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.classes', 'id' => $class['id'], 'isActive' => (int) $class['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.classes.index']) ?>
</div>
<?php $this->end() ?>
