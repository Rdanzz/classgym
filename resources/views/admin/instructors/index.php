<?php $this->layout('layouts/admin', ['title' => __('admin.instructors.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.instructors.title'),
    'description' => __('admin.instructors.description'),
    'actions' => $this->component('button', ['label' => __('admin.instructors.create'), 'href' => route('admin.instructors.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?= $this->insert('admin/partials/list-toolbar', ['filters' => $filters, 'action' => route('admin.instructors.index')]) ?>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('admin.fields.name')],
            ['label' => __('admin.fields.specialization')],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'user-star',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => $filters['q'] !== '' || $filters['status'] !== '' ? __('admin.common.no_results') : __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $instructor): ?>
        <tr>
            <td>
                <div class="flex items-center gap-3">
                    <?php if ($instructor['photo_path'] !== null): ?>
                    <img src="<?= e(media_url($instructor['photo_path'])) ?>" alt="" class="size-10 rounded-full object-cover">
                    <?php else: ?>
                    <span class="flex size-10 items-center justify-center rounded-full bg-ink-950 font-display text-sm font-bold text-white"><?= e(mb_strtoupper(mb_substr((string) $instructor['name'], 0, 1))) ?></span>
                    <?php endif ?>
                    <p class="font-medium text-stone-900"><?= e($instructor['name']) ?></p>
                </div>
            </td>
            <td><?= e($instructor['specialization']) ?></td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $instructor['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.instructors', 'id' => $instructor['id'], 'isActive' => (int) $instructor['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.instructors.index']) ?>
</div>
<?php $this->end() ?>
