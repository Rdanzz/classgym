<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $account !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('admin.bank_accounts.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-2xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.bank-accounts.update', ['id' => $account['id']]) : route('admin.bank-accounts.store'),
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('input', ['name' => 'bank_name', 'label' => __('admin.fields.bank_name'), 'required' => true, 'value' => old('bank_name', $account['bank_name'] ?? null), 'attributes' => ['maxlength' => '50']]) ?>
                <?= $this->component('input', ['name' => 'account_number', 'label' => __('admin.fields.account_number'), 'required' => true, 'value' => old('account_number', $account['account_number'] ?? null), 'attributes' => ['maxlength' => '30', 'inputmode' => 'numeric', 'pattern' => '[0-9]+']]) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-[1fr_10rem]">
                <?= $this->component('input', ['name' => 'account_holder', 'label' => __('admin.fields.account_holder'), 'required' => true, 'value' => old('account_holder', $account['account_holder'] ?? null), 'attributes' => ['maxlength' => '100']]) ?>
                <?= $this->component('input', ['name' => 'sort_order', 'type' => 'number', 'label' => __('admin.fields.sort_order'), 'value' => old('sort_order', $account['sort_order'] ?? 0), 'attributes' => ['min' => '0', 'max' => '999']]) ?>
            </div>
            <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $account['is_active'] === 1]) ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.bank-accounts.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
