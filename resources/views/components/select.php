<?php

$name = $name ?? '';
$id = $id ?? $name;
$label = $label ?? null;
$hint = $hint ?? null;
$required = $required ?? false;
$options = $options ?? [];
$placeholder = $placeholder ?? null;
$attributes = $attributes ?? [];
$selected = (string) ($value ?? old($name, ''));
$messages = errors($name);
$hasError = $messages !== [];
$describedBy = $hasError ? $id . '-error' : ($hint !== null ? $id . '-hint' : null);

$classes = class_list([
    'block h-11 w-full appearance-none rounded-control border bg-white pl-3.5 pr-10 text-sm text-stone-900 shadow-xs transition',
    'focus:outline-none focus:ring-4',
    'border-red-500 focus:border-red-600 focus:ring-red-500/15' => $hasError,
    'border-line hover:border-stone-300 focus:border-coral-500 focus:ring-coral-500/15' => !$hasError,
]);
?>
<div class="space-y-1.5">
    <?php if ($label !== null): ?>
    <?= $this->component('label', ['for' => $id, 'label' => $label, 'required' => $required, 'showOptional' => $showOptional ?? false]) ?>
    <?php endif ?>
    <div class="relative">
        <select
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            class="<?= e($classes) ?>"
            <?= html_attributes(array_merge([
                'required' => $required,
                'aria-invalid' => $hasError ? 'true' : null,
                'aria-describedby' => $describedBy,
            ], $attributes)) ?>
        >
            <?php if ($placeholder !== null): ?>
            <option value=""><?= e($placeholder) ?></option>
            <?php endif ?>
            <?php foreach ($options as $optionValue => $optionLabel): ?>
            <option value="<?= e((string) $optionValue) ?>" <?= (string) $optionValue === $selected ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
            <?php endforeach ?>
        </select>
        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-stone-400"><?= icon('chevron-down', 'size-4.5') ?></span>
    </div>
    <?= $this->component('field-meta', ['id' => $id, 'hint' => $hint, 'messages' => $messages]) ?>
</div>
