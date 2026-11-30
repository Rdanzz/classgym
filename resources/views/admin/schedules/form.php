<?php
$this->layout('layouts/admin', ['title' => $heading, 'breadcrumbs' => $breadcrumbs]);
$isEdit = $schedule !== null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => $heading, 'description' => __('schedules.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-3xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', [
            'action' => $isEdit ? route('admin.schedules.update', ['id' => $schedule['id']]) : route('admin.schedules.store'),
            'class' => 'space-y-5',
        ]) ?>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('select', ['name' => 'class_id', 'label' => __('schedules.fields.class'), 'required' => true, 'placeholder' => __('schedules.choose_class'), 'options' => $classOptions, 'value' => old('class_id', $schedule['class_id'] ?? null)]) ?>
                <?= $this->component('select', ['name' => 'instructor_id', 'label' => __('schedules.fields.instructor'), 'required' => true, 'placeholder' => __('schedules.choose_instructor'), 'options' => $instructorOptions, 'value' => old('instructor_id', $schedule['instructor_id'] ?? null)]) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-4">
                <?= $this->component('select', ['name' => 'day_of_week', 'label' => __('schedules.fields.day'), 'required' => true, 'options' => $days, 'value' => old('day_of_week', $schedule['day_of_week'] ?? 1)]) ?>
                <?= $this->component('input', ['name' => 'start_time', 'type' => 'time', 'label' => __('schedules.fields.start_time'), 'required' => true, 'value' => old('start_time', isset($schedule['start_time']) ? substr((string) $schedule['start_time'], 0, 5) : null)]) ?>
                <?= $this->component('input', ['name' => 'end_time', 'type' => 'time', 'label' => __('schedules.fields.end_time'), 'required' => true, 'value' => old('end_time', isset($schedule['end_time']) ? substr((string) $schedule['end_time'], 0, 5) : null)]) ?>
                <?= $this->component('input', ['name' => 'capacity', 'type' => 'number', 'label' => __('schedules.fields.capacity'), 'required' => true, 'value' => old('capacity', $schedule['capacity'] ?? null), 'attributes' => ['min' => '1', 'max' => '500']]) ?>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <?= $this->component('input', ['name' => 'effective_from', 'type' => 'date', 'label' => __('schedules.fields.effective_from'), 'required' => true, 'value' => old('effective_from', $schedule['effective_from'] ?? $today)]) ?>
                <?= $this->component('input', ['name' => 'effective_until', 'type' => 'date', 'label' => __('schedules.fields.effective_until'), 'hint' => __('schedules.fields.effective_until_hint'), 'value' => old('effective_until', $schedule['effective_until'] ?? null)]) ?>
            </div>
            <?= $this->insert('admin/partials/active-checkbox', ['checked' => !$isEdit || (int) $schedule['is_active'] === 1]) ?>
            <?php if ($isEdit): ?>
            <?= $this->component('alert', ['tone' => 'info', 'message' => __('schedules.pattern_note')]) ?>
            <?php endif ?>
            <?= $this->insert('admin/partials/form-footer', ['cancelUrl' => route('admin.schedules.index')]) ?>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
