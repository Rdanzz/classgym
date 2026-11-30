<?php

$tone = $tone ?? 'neutral';
$icon = $icon ?? 'activity';
$caption = $caption ?? null;
$href = $href ?? null;

$tones = [
    'neutral' => 'bg-stone-100 text-stone-700',
    'coral' => 'bg-coral-50 text-coral-700',
    'success' => 'bg-emerald-50 text-emerald-700',
    'warning' => 'bg-amber-50 text-amber-700',
    'info' => 'bg-sky-50 text-sky-700',
];

$wrapperTag = $href !== null ? 'a' : 'div';
?>
<<?= $wrapperTag ?> <?= html_attributes(['href' => $href]) ?> class="<?= e(class_list([
    'group flex flex-col gap-4 rounded-card border border-line bg-white p-5 shadow-card',
    'transition hover:-translate-y-0.5 hover:shadow-lift' => $href !== null,
])) ?>">
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-stone-500"><?= e($label ?? '') ?></p>
        <span class="<?= e(class_list(['flex size-9 items-center justify-center rounded-control', $tones[$tone] ?? $tones['neutral']])) ?>">
            <?= icon($icon, 'size-4.5') ?>
        </span>
    </div>
    <div>
        <p class="font-display text-2xl font-bold tracking-tight text-stone-900 tabular-nums"><?= e($value ?? '') ?></p>
        <?php if ($caption !== null): ?>
        <p class="mt-1 text-sm text-stone-500"><?= e($caption) ?></p>
        <?php endif ?>
    </div>
</<?= $wrapperTag ?>>
