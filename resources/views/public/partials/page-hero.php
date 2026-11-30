<?php

$eyebrow = $eyebrow ?? null;
$heading = $heading ?? '';
$lead = $lead ?? null;
?>
<section class="relative overflow-hidden border-b border-white/6">
    <div class="pointer-events-none absolute inset-0 bg-grid-dark [mask-image:radial-gradient(ellipse_at_top,black_15%,transparent_70%)]"></div>
    <div class="pointer-events-none absolute inset-0 bg-coral-glow opacity-70 [mask-image:linear-gradient(to_bottom,black_40%,transparent)]"></div>
    <div class="relative mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
        <?php if ($eyebrow !== null): ?>
        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-coral-400"><?= e($eyebrow) ?></p>
        <?php endif ?>
        <h1 class="mt-4 max-w-3xl font-display text-4xl font-extrabold tracking-tight text-white sm:text-5xl"><?= e($heading) ?></h1>
        <?php if ($lead !== null): ?>
        <p class="mt-4 max-w-2xl text-lg leading-relaxed text-ink-400"><?= e($lead) ?></p>
        <?php endif ?>
    </div>
</section>
