<?= $this->component('checkbox', [
    'name' => 'is_active',
    'label' => __('admin.common.active_label'),
    'description' => __('admin.common.active_description'),
    'checked' => $checked ?? true,
]) ?>
