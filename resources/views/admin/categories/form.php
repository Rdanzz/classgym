<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $category !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('admin.categories.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-3xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.categories.update', ['id' => $category['id']]) : route('admin.categories.store'),
            'upload' => true,
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-[1fr_10rem]">
                <?= $this->component('input', ['name' => 'name', 'label' => __('admin.fields.name'), 'required' => true, 'value' => old('name', $category['name'] ?? null), 'attributes' => ['maxlength' => '60']]) ?>
                <?= $this->component('input', ['name' => 'sort_order', 'type' => 'number', 'label' => __('admin.fields.sort_order'), 'value' => old('sort_order', $category['sort_order'] ?? 0), 'attributes' => ['min' => '0', 'max' => '999']]) ?>
            </div>
            <?= $this->component('input', ['name' => 'slug', 'label' => __('admin.fields.slug'), 'hint' => __('admin.common.slug_hint'), 'value' => old('slug', $category['slug'] ?? null), 'attributes' => ['maxlength' => '80', 'pattern' => '[a-z0-9-]+']]) ?>
            <?= $this->component('textarea', ['name' => 'description', 'label' => __('admin.fields.description'), 'showOptional' => true, 'rows' => 3, 'value' => old('description', $category['description'] ?? null), 'attributes' => ['maxlength' => '500']]) ?>
            <?= $this->insert('admin/partials/image-field', ['currentPath' => $category['image_path'] ?? null]) ?>
            <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $category['is_active'] === 1]) ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.categories.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
