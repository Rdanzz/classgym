<?php

$eyebrow = $eyebrow ?? null;
$heading = $heading ?? '';
$lead = $lead ?? null;
$linkLabel = $linkLabel ?? null;
$linkHref = $linkHref ?? null;
?>
<div class="flex flex-wrap items-end justify-between gap-6">
    <div class="max-w-2xl">
        <?php if ($eyebrow !== null): ?>
        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-coral-400"><?= e($eyebrow) ?></p>
        <?php endif ?>
        <h2 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl"><?= e($heading) ?></h2>
        <?php if ($lead !== null): ?>
        <p class="mt-3 text-base leading-relaxed text-ink-400"><?= e($lead) ?></p>
        <?php endif ?>
    </div>
    <?php if ($linkLabel !== null && $linkHref !== null): ?>
    <a href="<?= e($linkHref) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-coral-400 transition hover:text-coral-300"><?= e($linkLabel) ?><?= icon('arrow-right', 'size-4') ?></a>
    <?php endif ?>
</div>
