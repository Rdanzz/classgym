<?php

$title = $title ?? '';
$description = $description ?? null;
$actions = $actions ?? null;
$eyebrow = $eyebrow ?? null;
?>
<div class="flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        <?php if ($eyebrow !== null): ?>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-coral-700"><?= e($eyebrow) ?></p>
        <?php endif ?>
        <h1 class="mt-1 font-display text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl"><?= e($title) ?></h1>
        <?php if ($description !== null): ?>
        <p class="mt-1.5 max-w-2xl text-sm text-stone-500 sm:text-base"><?= e($description) ?></p>
        <?php endif ?>
    </div>
    <?php if ($actions !== null): ?>
    <div class="flex flex-wrap items-center gap-2"><?= $actions ?></div>
    <?php endif ?>
</div>
