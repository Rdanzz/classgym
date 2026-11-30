<?php $this->layout('layouts/admin', ['title' => __('admin.categories.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.categories.title'),
    'description' => __('admin.categories.description'),
    'actions' => $this->component('button', ['label' => __('admin.categories.create'), 'href' => route('admin.categories.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?= $this->insert('admin/partials/list-toolbar', ['filters' => $filters, 'action' => route('admin.categories.index')]) ?>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('admin.fields.name')],
            ['label' => __('admin.fields.classes_count'), 'align' => 'right'],
            ['label' => __('admin.fields.sort_order'), 'align' => 'right'],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'shapes',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => $filters['q'] !== '' || $filters['status'] !== '' ? __('admin.common.no_results') : __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $category): ?>
        <tr>
            <td>
                <div class="flex items-center gap-3">
                    <?php if ($category['image_path'] !== null): ?>
                    <img src="<?= e(media_url($category['image_path'])) ?>" alt="" class="size-10 rounded-control object-cover">
                    <?php else: ?>
                    <span class="flex size-10 items-center justify-center rounded-control bg-coral-50 text-coral-700"><?= icon('shapes', 'size-4.5') ?></span>
                    <?php endif ?>
                    <div>
                        <p class="font-medium text-stone-900"><?= e($category['name']) ?></p>
                        <p class="font-mono text-xs text-stone-500"><?= e($category['slug']) ?></p>
                    </div>
                </div>
            </td>
            <td class="text-right tabular-nums"><?= e((string) $category['classes_count']) ?></td>
            <td class="text-right tabular-nums"><?= e((string) $category['sort_order']) ?></td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $category['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.categories', 'id' => $category['id'], 'isActive' => (int) $category['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.categories.index']) ?>
</div>
<?php $this->end() ?>
