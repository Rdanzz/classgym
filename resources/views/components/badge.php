<?php

$tone = $tone ?? 'neutral';
$dot = $dot ?? true;
$icon = $icon ?? null;

$tones = [
    'neutral' => ['bg-stone-100 text-stone-700 ring-stone-200', 'bg-stone-400'],
    'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-200', 'bg-emerald-500'],
    'warning' => ['bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
    'danger' => ['bg-red-50 text-red-800 ring-red-200', 'bg-red-500'],
    'info' => ['bg-sky-50 text-sky-800 ring-sky-200', 'bg-sky-500'],
    'coral' => ['bg-coral-50 text-coral-800 ring-coral-200', 'bg-coral-500'],
    'dark' => ['bg-white/10 text-white ring-white/15', 'bg-coral-400'],
];

[$toneClasses, $dotClass] = $tones[$tone] ?? $tones['neutral'];
?>
<span class="<?= e(class_list(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset', $toneClasses])) ?>">
    <?php if ($icon !== null): ?>
    <?= icon($icon, 'size-3.5') ?>
    <?php elseif ($dot): ?>
    <span class="<?= e(class_list(['size-1.5 rounded-full', $dotClass])) ?>" aria-hidden="true"></span>
    <?php endif ?>
    <?= e($label ?? '') ?>
</span>
