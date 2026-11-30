<?php

$title = $title ?? null;
$description = $description ?? null;
$actions = $actions ?? null;
$padding = $padding ?? true;
$extraClass = $class ?? '';
?>
<section class="<?= e(class_list(['rounded-card border border-line bg-white shadow-card', $extraClass])) ?>">
    <?php if ($title !== null || $actions !== null): ?>
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
        <div class="min-w-0">
            <?php if ($title !== null): ?>
            <h2 class="font-display text-base font-bold text-stone-900"><?= e($title) ?></h2>
            <?php endif ?>
            <?php if ($description !== null): ?>
            <p class="mt-0.5 text-sm text-stone-500"><?= e($description) ?></p>
            <?php endif ?>
        </div>
        <?php if ($actions !== null): ?>
        <div class="flex shrink-0 items-center gap-2"><?= $actions ?></div>
        <?php endif ?>
    </header>
    <?php endif ?>
    <div class="<?= e($padding ? 'p-5 sm:p-6' : '') ?>"><?= $slot ?? '' ?></div>
</section>
