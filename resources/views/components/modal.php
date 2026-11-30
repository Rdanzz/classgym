<?php

$id = $id ?? 'modal';
$title = $title ?? '';
$description = $description ?? null;
$footer = $footer ?? null;
$size = $size ?? 'md';

$widths = ['sm' => 'max-w-sm', 'md' => 'max-w-lg', 'lg' => 'max-w-2xl'];
?>
<dialog id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title"
        class="<?= e(class_list(['m-auto w-[calc(100%-2rem)] rounded-card border border-line bg-white p-0 text-stone-800 shadow-lift backdrop:bg-transparent open:animate-fade-in', $widths[$size] ?? $widths['md']])) ?>">
    <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
        <div>
            <h2 id="<?= e($id) ?>-title" class="font-display text-lg font-bold text-stone-900"><?= e($title) ?></h2>
            <?php if ($description !== null): ?>
            <p class="mt-1 text-sm text-stone-500"><?= e($description) ?></p>
            <?php endif ?>
        </div>
        <button type="button" class="-mr-2 rounded-control p-2 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700" data-modal-close aria-label="<?= e(__('ui.close')) ?>">
            <?= icon('x', 'size-5') ?>
        </button>
    </div>
    <div class="px-6 py-5"><?= $slot ?? '' ?></div>
    <?php if ($footer !== null): ?>
    <div class="flex flex-wrap justify-end gap-2 border-t border-line bg-stone-50/70 px-6 py-4"><?= $footer ?></div>
    <?php endif ?>
</dialog>
