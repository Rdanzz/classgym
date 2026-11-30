<?php

$name = $name ?? '';
$id = $id ?? $name;
$label = $label ?? null;
$hint = $hint ?? null;
$required = $required ?? false;
$rows = $rows ?? 4;
$attributes = $attributes ?? [];
$value = $value ?? old($name);
$messages = errors($name);
$hasError = $messages !== [];
$describedBy = $hasError ? $id . '-error' : ($hint !== null ? $id . '-hint' : null);

$classes = class_list([
    'block w-full rounded-control border bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-xs transition',
    'placeholder:text-stone-400 focus:outline-none focus:ring-4',
    'border-red-500 focus:border-red-600 focus:ring-red-500/15' => $hasError,
    'border-line hover:border-stone-300 focus:border-coral-500 focus:ring-coral-500/15' => !$hasError,
]);
?>
<div class="space-y-1.5">
    <?php if ($label !== null): ?>
    <?= $this->component('label', ['for' => $id, 'label' => $label, 'required' => $required, 'showOptional' => $showOptional ?? false]) ?>
    <?php endif ?>
    <textarea
        id="<?= e($id) ?>"
        name="<?= e($name) ?>"
        rows="<?= e((string) $rows) ?>"
        class="<?= e($classes) ?>"
        <?= html_attributes(array_merge([
            'required' => $required,
            'aria-invalid' => $hasError ? 'true' : null,
            'aria-describedby' => $describedBy,
        ], $attributes)) ?>
    ><?= e($value) ?></textarea>
    <?= $this->component('field-meta', ['id' => $id, 'hint' => $hint, 'messages' => $messages]) ?>
</div>
