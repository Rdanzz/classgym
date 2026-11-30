<?php $this->layout('layouts/admin', ['title' => __('admin.bank_accounts.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.bank_accounts.title'),
    'description' => __('admin.bank_accounts.description'),
    'actions' => $this->component('button', ['label' => __('admin.bank_accounts.create'), 'href' => route('admin.bank-accounts.create'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?= $this->insert('admin/partials/list-toolbar', ['filters' => $filters, 'action' => route('admin.bank-accounts.index'), 'searchable' => false]) ?>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('admin.fields.bank_name')],
            ['label' => __('admin.fields.account_number')],
            ['label' => __('admin.fields.account_holder')],
            ['label' => __('admin.common.status')],
            ['label' => __('admin.common.actions'), 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'landmark',
        'emptyTitle' => __('admin.common.empty_title'),
        'emptyDescription' => __('admin.common.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $account): ?>
        <tr>
            <td class="font-medium text-stone-900"><?= e($account['bank_name']) ?></td>
            <td class="font-mono tabular-nums"><?= e($account['account_number']) ?></td>
            <td><?= e($account['account_holder']) ?></td>
            <td><?= $this->insert('admin/partials/status-badge', ['isActive' => (int) $account['is_active'] === 1]) ?></td>
            <td><?= $this->insert('admin/partials/row-actions', ['routePrefix' => 'admin.bank-accounts', 'id' => $account['id'], 'isActive' => (int) $account['is_active'] === 1]) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.bank-accounts.index']) ?>
</div>
<?php $this->end() ?>
