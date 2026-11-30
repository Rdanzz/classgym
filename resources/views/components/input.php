<?php

$name = $name ?? '';
$type = $type ?? 'text';
$id = $id ?? $name;
$label = $label ?? null;
$hint = $hint ?? null;
$required = $required ?? false;
$icon = $icon ?? null;
$attributes = $attributes ?? [];
$value = $type === 'password' ? null : ($value ?? old($name));
$messages = errors($name);
$hasError = $messages !== [];
$describedBy = $hasError ? $id . '-error' : ($hint !== null ? $id . '-hint' : null);

$inputClasses = class_list([
    'block h-11 w-full rounded-control border bg-white text-sm text-stone-900 shadow-xs transition',
    'placeholder:text-stone-400 focus:outline-none focus:ring-4 disabled:bg-stone-100 disabled:text-stone-500',
    'pl-10 pr-3.5' => $icon !== null,
    'px-3.5' => $icon === null,
    'border-red-500 focus:border-red-600 focus:ring-red-500/15' => $hasError,
    'border-line hover:border-stone-300 focus:border-coral-500 focus:ring-coral-500/15' => !$hasError,
]);
?>
<div class="space-y-1.5">
    <?php if ($label !== null): ?>
    <?= $this->component('label', ['for' => $id, 'label' => $label, 'required' => $required, 'showOptional' => $showOptional ?? false]) ?>
    <?php endif ?>
    <div class="relative">
        <?php if ($icon !== null): ?>
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-stone-400"><?= icon($icon, 'size-4.5') ?></span>
        <?php endif ?>
        <input
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            type="<?= e($type) ?>"
            class="<?= e($inputClasses) ?>"
            <?= html_attributes(array_merge([
                'value' => $value === null ? null : (string) $value,
                'required' => $required,
                'aria-invalid' => $hasError ? 'true' : null,
                'aria-describedby' => $describedBy,
            ], $attributes)) ?>
        >
    </div>
    <?= $this->component('field-meta', ['id' => $id, 'hint' => $hint, 'messages' => $messages]) ?>
</div>
