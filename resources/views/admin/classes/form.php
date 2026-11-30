<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $class !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('admin.classes.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-4xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.classes.update', ['id' => $class['id']]) : route('admin.classes.store'),
            'upload' => true,
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('input', ['name' => 'name', 'label' => __('admin.fields.name'), 'required' => true, 'value' => old('name', $class['name'] ?? null), 'attributes' => ['maxlength' => '100']]) ?>
                <?= $this->component('input', ['name' => 'slug', 'label' => __('admin.fields.slug'), 'hint' => __('admin.common.slug_hint'), 'value' => old('slug', $class['slug'] ?? null), 'attributes' => ['maxlength' => '120', 'pattern' => '[a-z0-9-]+']]) ?>
                <?= $this->component('select', ['name' => 'category_id', 'label' => __('admin.fields.category'), 'required' => true, 'placeholder' => __('admin.common.choose_category'), 'options' => $categoryOptions, 'value' => old('category_id', $class['category_id'] ?? null)]) ?>
                <?= $this->component('select', ['name' => 'default_instructor_id', 'label' => __('admin.fields.default_instructor'), 'showOptional' => true, 'placeholder' => __('admin.classes.no_instructor'), 'options' => $instructorOptions, 'value' => old('default_instructor_id', $class['default_instructor_id'] ?? null)]) ?>
            </div>
            <?= $this->component('input', ['name' => 'summary', 'label' => __('admin.fields.summary'), 'required' => true, 'value' => old('summary', $class['summary'] ?? null), 'attributes' => ['maxlength' => '255']]) ?>
            <?= $this->component('textarea', ['name' => 'description', 'label' => __('admin.fields.description'), 'required' => true, 'rows' => 5, 'value' => old('description', $class['description'] ?? null), 'attributes' => ['maxlength' => '3000']]) ?>
            <div class="grid gap-5 sm:grid-cols-3">
                <?= $this->component('select', ['name' => 'difficulty', 'label' => __('admin.fields.difficulty'), 'required' => true, 'options' => $difficulties, 'value' => old('difficulty', $class['difficulty'] ?? 'all_levels')]) ?>
                <?= $this->component('input', ['name' => 'duration_minutes', 'type' => 'number', 'label' => __('admin.fields.duration_minutes'), 'required' => true, 'value' => old('duration_minutes', $class['duration_minutes'] ?? 60), 'attributes' => ['min' => '15', 'max' => '240']]) ?>
                <?= $this->component('input', ['name' => 'default_capacity', 'type' => 'number', 'label' => __('admin.fields.default_capacity'), 'required' => true, 'value' => old('default_capacity', $class['default_capacity'] ?? 20), 'attributes' => ['min' => '1', 'max' => '500']]) ?>
            </div>
            <?= $this->insert('admin/partials/image-field', ['currentPath' => $class['image_path'] ?? null]) ?>
            <div class="grid gap-4 rounded-card border border-line bg-stone-50/60 p-4 sm:grid-cols-3">
                <?= $this->component('checkbox', ['name' => 'is_women_only', 'label' => __('admin.fields.women_only'), 'description' => __('admin.fields.women_only_description'), 'checked' => $isEdit && (int) $class['is_women_only'] === 1]) ?>
                <?= $this->component('checkbox', ['name' => 'is_featured', 'label' => __('admin.fields.featured'), 'description' => __('admin.fields.featured_description'), 'checked' => $isEdit && (int) $class['is_featured'] === 1]) ?>
                <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $class['is_active'] === 1]) ?>
            </div>
            <?php if ($isEdit): ?>
            <?= $this->component('alert', ['tone' => 'info', 'message' => __('admin.classes.deactivate_note')]) ?>
            <?php endif ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.classes.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
