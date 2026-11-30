<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $plan !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('admin.plans.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-2xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.plans.update', ['id' => $plan['id']]) : route('admin.plans.store'),
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('select', ['name' => 'category_id', 'label' => __('admin.fields.category'), 'required' => true, 'placeholder' => __('admin.common.choose_category'), 'options' => $categoryOptions, 'value' => old('category_id', $plan['category_id'] ?? null)]) ?>
                <?= $this->component('select', ['name' => 'duration_months', 'label' => __('admin.fields.duration_months'), 'required' => true, 'options' => $durations, 'value' => old('duration_months', $plan['duration_months'] ?? 1)]) ?>
            </div>
            <?= $this->component('input', ['name' => 'price', 'type' => 'number', 'label' => __('admin.fields.price'), 'required' => true, 'hint' => __('admin.fields.price_hint'), 'value' => old('price', $plan['price'] ?? null), 'attributes' => ['min' => '1000', 'step' => '1000', 'inputmode' => 'numeric']]) ?>
            <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $plan['is_active'] === 1]) ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.plans.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
