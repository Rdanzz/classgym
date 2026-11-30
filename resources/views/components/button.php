<?php

$variant = $variant ?? 'primary';
$size = $size ?? 'md';
$href = $href ?? null;
$type = $type ?? 'button';
$icon = $icon ?? null;
$iconRight = $iconRight ?? null;
$full = $full ?? false;
$extraClass = $class ?? '';
$attributes = $attributes ?? [];

$variants = [
    'primary' => 'bg-coral-600 text-white shadow-sm shadow-coral-900/20 hover:bg-coral-700 active:bg-coral-800',
    'secondary' => 'bg-white text-stone-800 ring-1 ring-inset ring-line shadow-xs hover:bg-stone-50 active:bg-stone-100',
    'ghost' => 'text-stone-700 hover:bg-stone-100 active:bg-stone-200',
    'danger' => 'bg-red-700 text-white shadow-sm hover:bg-red-800 active:bg-red-900',
    'inverse' => 'bg-white text-ink-950 hover:bg-coral-50 active:bg-coral-100',
    'outline-dark' => 'text-white ring-1 ring-inset ring-white/20 hover:bg-white/10 hover:ring-white/30',
    'ghost-dark' => 'text-ink-300 hover:bg-white/5 hover:text-white',
];

$sizes = [
    'sm' => 'h-9 gap-1.5 px-3 text-sm',
    'md' => 'h-11 gap-2 px-4.5 text-sm',
    'lg' => 'h-13 gap-2.5 px-6 text-base',
];

$iconSizes = ['sm' => 'size-4', 'md' => 'size-4.5', 'lg' => 'size-5'];

$classes = class_list([
    'inline-flex items-center justify-center whitespace-nowrap rounded-control font-semibold transition-colors duration-150',
    'disabled:pointer-events-none disabled:opacity-60 aria-disabled:pointer-events-none aria-disabled:opacity-60',
    $variants[$variant] ?? $variants['primary'],
    $sizes[$size] ?? $sizes['md'],
    'w-full' => $full,
    $extraClass,
]);

$content = ($icon !== null ? icon($icon, $iconSizes[$size] ?? 'size-4.5') : '')
    . '<span>' . e($label ?? '') . '</span>'
    . ($iconRight !== null ? icon($iconRight, $iconSizes[$size] ?? 'size-4.5') : '');
?>
<?php if ($href !== null): ?>
<a href="<?= e($href) ?>" class="<?= e($classes) ?>" <?= html_attributes($attributes) ?>><?= $content ?></a>
<?php else: ?>
<button type="<?= e($type) ?>" class="<?= e($classes) ?>" <?= html_attributes($attributes) ?>><?= $content ?></button>
<?php endif ?>
