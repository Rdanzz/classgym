<?php

$name = $name ?? '';
$category = $category ?? '';
$summary = $summary ?? '';
$href = $href ?? '#';
$imageUrl = $imageUrl ?? null;
$difficulty = $difficulty ?? 'all_levels';
$durationMinutes = (int) ($durationMinutes ?? 60);
$womenOnly = $womenOnly ?? false;
$instructor = $instructor ?? null;
?>
<article class="group relative flex flex-col overflow-hidden rounded-card border border-white/8 bg-ink-900 transition duration-300 hover:-translate-y-1 hover:border-coral-500/40 hover:shadow-glow">
    <div class="relative aspect-[4/3] overflow-hidden bg-ink-800">
        <?php if ($imageUrl !== null): ?>
        <img src="<?= e($imageUrl) ?>" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        <?php else: ?>
        <div class="relative flex size-full items-center justify-center">
            <div class="absolute inset-0 bg-coral-glow"></div>
            <div class="absolute inset-0 bg-grid-dark"></div>
            <span class="relative text-coral-400/70"><?= icon('dumbbell', 'size-14') ?></span>
        </div>
        <?php endif ?>
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950/90 via-ink-950/10 to-transparent"></div>
        <div class="absolute left-4 top-4 flex flex-wrap gap-2">
            <?= $this->component('badge', ['label' => $category, 'tone' => 'dark', 'dot' => true]) ?>
            <?php if ($womenOnly): ?>
            <?= $this->component('badge', ['label' => __('ui.class.women_only'), 'tone' => 'coral', 'icon' => 'venus']) ?>
            <?php endif ?>
        </div>
    </div>
    <div class="flex flex-1 flex-col gap-3 p-5">
        <h3 class="font-display text-lg font-bold text-white">
            <a href="<?= e($href) ?>" class="after:absolute after:inset-0"><?= e($name) ?></a>
        </h3>
        <p class="line-clamp-2 text-sm leading-relaxed text-ink-400"><?= e($summary) ?></p>
        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2 pt-2 text-xs font-medium text-ink-300">
            <span class="inline-flex items-center gap-1.5"><?= icon('timer', 'size-4 text-coral-400') ?><?= e(__('ui.class.minutes', ['count' => $durationMinutes])) ?></span>
            <span class="inline-flex items-center gap-1.5"><?= icon('gauge', 'size-4 text-coral-400') ?><?= e(__('ui.class.difficulty.' . $difficulty)) ?></span>
            <?php if ($instructor !== null): ?>
            <span class="inline-flex items-center gap-1.5"><?= icon('user-round', 'size-4 text-coral-400') ?><?= e($instructor) ?></span>
            <?php endif ?>
        </div>
    </div>
</article>
