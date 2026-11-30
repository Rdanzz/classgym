<?php

$name = $name ?? 'image';
$removeName = $removeName ?? 'remove_image';
$label = $label ?? __('admin.common.image');
$hint = $hint ?? __('admin.common.image_hint');
$currentPath = $currentPath ?? null;
$accept = $accept ?? '.jpg,.jpeg,.png,.webp';
$removeLabel = $removeLabel ?? __('admin.common.remove_image');
?>
<div class="space-y-3">
    <?php if ($currentPath !== null): ?>
    <div class="flex items-center gap-4 rounded-control border border-line bg-stone-50 p-3">
        <img src="<?= e(media_url($currentPath)) ?>" alt="<?= e(__('admin.common.current_image')) ?>" class="size-16 rounded-control object-cover">
        <?= $this->component('checkbox', ['name' => $removeName, 'label' => $removeLabel]) ?>
    </div>
    <?php endif ?>
    <?= $this->component('file-input', ['name' => $name, 'label' => $label, 'hint' => $hint, 'accept' => $accept, 'preview' => true]) ?>
</div>
