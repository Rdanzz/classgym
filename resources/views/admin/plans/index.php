<?php $this->layout('layouts/admin', ['title' => __('admin.plans.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.plans.title'),
    'description' => __('admin.plans.description'),
    'actions' => $this->component('button', ['label' => __('admin.plans.create'), 'href' => route('admin.plans.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?= $this->insert('admin/partials/list-toolbar', ['filters' => $filters, 'action' => route('admin.plans.index'), 'categoryOptions' => $categoryOptions, 'searchable' => false]) ?>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('admin.fields.category')],
            ['label' => __('admin.fields.duration_months')],
            ['label' => __('admin.fields.price'), 'align' => 'right'],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'tags',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $plan): ?>
        <tr>
            <td class="font-medium text-stone-900"><?= e($plan['category_name']) ?></td>
            <td><?= e(__('ui.pricing.months', ['count' => (int) $plan['duration_months']])) ?></td>
            <td class="text-right">
                <p class="font-semibold tabular-nums text-stone-900"><?= e(format_rupiah($plan['price'])) ?></p>
                <?php if ((int) $plan['duration_months'] > 1): ?>
                <p class="text-xs tabular-nums text-stone-500"><?= e(__('admin.plans.per_month', ['price' => format_rupiah(intdiv((int) $plan['price'], (int) $plan['duration_months']))])) ?></p>
                <?php endif ?>
            </td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $plan['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.plans', 'id' => $plan['id'], 'isActive' => (int) $plan['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.plans.index']) ?>
</div>
<?php $this->end() ?>
