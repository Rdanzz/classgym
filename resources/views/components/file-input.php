<?php

$name = $name ?? '';
$id = $id ?? $name;
$label = $label ?? null;
$hint = $hint ?? null;
$required = $required ?? false;
$accept = $accept ?? null;
$preview = $preview ?? false;
$messages = errors($name);
$hasError = $messages !== [];

$dropzoneClasses = class_list([
    'group relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-card border-2 border-dashed px-6 py-8 text-center transition',
    'focus-within:ring-4 focus-within:ring-coral-500/15',
    'border-red-400 bg-red-50/40' => $hasError,
    'border-line bg-white hover:border-coral-300 hover:bg-coral-50/40' => !$hasError,
]);
?>
<div class="space-y-1.5" data-file-input>
    <?php if ($label !== null): ?>
    <?= $this->component('label', ['for' => $id, 'label' => $label, 'required' => $required]) ?>
    <?php endif ?>
    <label for="<?= e($id) ?>" class="<?= e($dropzoneClasses) ?>">
        <span class="flex size-11 items-center justify-center rounded-full bg-coral-50 text-coral-700 transition group-hover:bg-coral-100">
            <?= icon('upload', 'size-5') ?>
        </span>
        <span class="text-sm font-semibold text-stone-800"><?= e(__('ui.file.choose')) ?></span>
        <span class="text-sm text-stone-500" data-file-name><?= e(__('ui.file.no_file')) ?></span>
        <input
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            type="file"
            class="sr-only"
            <?= html_attributes([
                'accept' => $accept,
                'required' => $required,
                'data-preview' => $preview ? 'true' : null,
                'aria-invalid' => $hasError ? 'true' : null,
                'aria-describedby' => $hasError ? $id . '-error' : ($hint !== null ? $id . '-hint' : null),
            ]) ?>
        >
    </label>
    <?php if ($preview): ?>
    <img src="data:," alt="<?= e(__('ui.file.preview')) ?>" class="max-h-56 rounded-control border border-line object-contain" data-file-preview hidden>
    <?php endif ?>
    <?= $this->component('field-meta', ['id' => $id, 'hint' => $hint, 'messages' => $messages]) ?>
</div>
