<?php $this->layout('layouts/admin', ['title' => __('admin.admins.create'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('admin.admins.create'), 'description' => __('admin.admins.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-2xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', ['action' => route('admin.admins.store'), 'class' => 'space-y-5']) ?>
            <?= $this->component('input', ['name' => 'name', 'label' => __('admin.fields.name'), 'required' => true, 'attributes' => ['maxlength' => '100']]) ?>
            <?= $this->component('input', ['name' => 'email', 'type' => 'email', 'label' => __('admin.fields.email'), 'icon' => 'mail', 'required' => true, 'attributes' => ['maxlength' => '150', 'autocomplete' => 'off']]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('input', ['name' => 'password', 'type' => 'password', 'label' => __('admin.fields.password'), 'required' => true, 'hint' => __('admin.admins.password_hint'), 'attributes' => ['autocomplete' => 'new-password', 'minlength' => '12']]) ?>
                <?= $this->component('input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('admin.fields.password_confirmation'), 'required' => true, 'attributes' => ['autocomplete' => 'new-password']]) ?>
            </div>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.admins.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
