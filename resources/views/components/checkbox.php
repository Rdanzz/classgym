<?php

$name = $name ?? '';
$id = $id ?? $name;
$value = $value ?? '1';
$description = $description ?? null;
$oldValue = old($name);
$checked = has_old_input() ? (string) $oldValue === (string) $value : ($checked ?? false);
$messages = errors($name);
?>
<div class="space-y-1.5">
    <label for="<?= e($id) ?>" class="flex cursor-pointer items-start gap-3">
        <input
            id="<?= e($id) ?>"
            name="<?= e($name) ?>"
            type="checkbox"
            value="<?= e((string) $value) ?>"
            class="mt-0.5 size-4.5 shrink-0 cursor-pointer rounded border-line accent-coral-600"
            <?= $checked ? 'checked' : '' ?>
            <?= $messages !== [] ? 'aria-invalid="true" aria-describedby="' . e($id) . '-error"' : '' ?>
        >
        <span class="text-sm">
            <span class="font-medium text-stone-800"><?= e($label ?? '') ?></span>
            <?php if ($description !== null): ?>
            <span class="block text-stone-500"><?= e($description) ?></span>
            <?php endif ?>
        </span>
    </label>
    <?= $this->component('field-meta', ['id' => $id, 'messages' => $messages]) ?>
</div>
