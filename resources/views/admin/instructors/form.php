<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $instructor !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('admin.instructors.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-3xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.instructors.update', ['id' => $instructor['id']]) : route('admin.instructors.store'),
            'upload' => true,
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('input', ['name' => 'name', 'label' => __('admin.fields.name'), 'required' => true, 'value' => old('name', $instructor['name'] ?? null), 'attributes' => ['maxlength' => '100']]) ?>
                <?= $this->component('input', ['name' => 'specialization', 'label' => __('admin.fields.specialization'), 'required' => true, 'value' => old('specialization', $instructor['specialization'] ?? null), 'attributes' => ['maxlength' => '150']]) ?>
            </div>
            <?= $this->component('input', ['name' => 'slug', 'label' => __('admin.fields.slug'), 'hint' => __('admin.common.slug_hint'), 'value' => old('slug', $instructor['slug'] ?? null), 'attributes' => ['maxlength' => '120', 'pattern' => '[a-z0-9-]+']]) ?>
            <?= $this->component('textarea', ['name' => 'bio', 'label' => __('admin.fields.bio'), 'showOptional' => true, 'rows' => 4, 'value' => old('bio', $instructor['bio'] ?? null), 'attributes' => ['maxlength' => '1000']]) ?>
            <?= $this->insert('admin/partials/image-field', [
                'name' => 'photo',
                'removeName' => 'remove_photo',
                'label' => __('admin.instructors.photo'),
                'hint' => __('admin.common.photo_hint'),
                'removeLabel' => __('admin.instructors.remove_photo'),
                'currentPath' => $instructor['photo_path'] ?? null,
            ]) ?>
            <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $instructor['is_active'] === 1]) ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.instructors.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
