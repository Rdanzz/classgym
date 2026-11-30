<?php

$icon = $icon ?? 'inbox';
$title = $title ?? __('ui.empty.title');
$description = $description ?? __('ui.empty.description');
$actionLabel = $actionLabel ?? null;
$actionHref = $actionHref ?? null;
$bordered = $bordered ?? true;
?>
<div class="<?= e(class_list([
    'flex flex-col items-center px-6 py-14 text-center',
    'rounded-card border border-dashed border-line bg-white' => $bordered,
])) ?>">
    <span class="relative flex size-14 items-center justify-center">
        <span class="absolute inset-0 rounded-full bg-coral-50"></span>
        <span class="absolute inset-2 rounded-full bg-coral-100/70"></span>
        <span class="relative text-coral-700"><?= icon($icon, 'size-6') ?></span>
    </span>
    <h3 class="mt-4 font-display text-base font-bold text-stone-900"><?= e($title) ?></h3>
    <p class="mt-1 max-w-sm text-sm text-stone-500"><?= e($description) ?></p>
    <?php if ($actionLabel !== null && $actionHref !== null): ?>
    <div class="mt-5"><?= $this->component('button', ['label' => $actionLabel, 'href' => $actionHref, 'size' => 'sm', 'variant' => 'secondary']) ?></div>
    <?php endif ?>
</div>
