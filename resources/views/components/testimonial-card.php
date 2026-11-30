<?php

$name = $name ?? '';
$content = $content ?? '';
$rating = max(0, min(5, (int) ($rating ?? 5)));
$photoUrl = $photoUrl ?? null;
$category = $category ?? null;
?>
<figure class="flex h-full flex-col rounded-card border border-white/8 bg-ink-900 p-6">
    <div class="flex gap-0.5 text-coral-400" role="img" aria-label="<?= e($rating . ' / 5') ?>">
        <?php for ($star = 1; $star <= 5; $star++): ?>
        <?= icon('star', $star <= $rating ? 'size-4 fill-current' : 'size-4 text-ink-600') ?>
        <?php endfor ?>
    </div>
    <blockquote class="mt-4 flex-1 text-[0.9375rem] leading-relaxed text-ink-300">
        <p><?= e($content) ?></p>
    </blockquote>
    <figcaption class="mt-6 flex items-center gap-3 border-t border-white/8 pt-5">
        <?php if ($photoUrl !== null): ?>
        <img src="<?= e($photoUrl) ?>" alt="" class="size-10 rounded-full object-cover">
        <?php else: ?>
        <span class="flex size-10 items-center justify-center rounded-full bg-coral-500/15 font-display text-sm font-bold text-coral-300"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
        <?php endif ?>
        <div>
            <p class="text-sm font-semibold text-white"><?= e($name) ?></p>
            <?php if ($category !== null): ?>
            <p class="text-xs text-ink-400"><?= e($category) ?></p>
            <?php endif ?>
        </div>
    </figcaption>
</figure>
