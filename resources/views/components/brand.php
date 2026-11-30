<?php

$theme = $theme ?? 'dark';
$href = $href ?? url('/');
$compact = $compact ?? false;
$logoUrl = $logoUrl ?? null;
?>
<a href="<?= e($href) ?>" class="group inline-flex items-center gap-2.5" aria-label="<?= e($appName ?? 'Hihu Gym') ?>">
    <?php if ($logoUrl !== null): ?>
    <img src="<?= e($logoUrl) ?>" alt="" class="size-9 shrink-0 rounded-[10px] object-contain">
    <?php else: ?>
    <svg class="size-9 shrink-0 transition-transform duration-300 group-hover:-rotate-6" viewBox="0 0 36 36" aria-hidden="true">
        <rect width="36" height="36" rx="10" class="fill-coral-600"></rect>
        <rect x="1" y="1" width="34" height="34" rx="9" class="fill-none stroke-white/15" stroke-width="1"></rect>
        <path d="M11 9.5v17M25 9.5v17M11 18h4.2l2.1-3.6 2.6 7.2 2-3.6H25" class="fill-none stroke-white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"></path>
    </svg>
    <?php endif ?>
    <?php if (!$compact): ?>
    <span class="flex flex-col leading-none">
        <span class="<?= e(class_list(['font-display text-lg font-extrabold tracking-tight', 'text-white' => $theme === 'dark', 'text-ink-950' => $theme !== 'dark'])) ?>">HIHU</span>
        <span class="<?= e(class_list(['mt-0.5 text-[0.625rem] font-semibold uppercase tracking-[0.32em]', 'text-coral-400' => $theme === 'dark', 'text-coral-700' => $theme !== 'dark'])) ?>">Gym Club</span>
    </span>
    <?php endif ?>
</a>
