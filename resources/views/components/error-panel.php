<?php

$status = (int) ($status ?? 500);
$icon = $icon ?? 'circle-alert';
$reference = $reference ?? null;
$retryAfterSeconds = $retryAfterSeconds ?? null;
$debug = $debug ?? null;
$primaryAction = $primaryAction ?? ['label' => __('errors.back_home'), 'href' => url('/'), 'icon' => 'house'];
$secondaryAction = $secondaryAction ?? null;
$titleKey = 'errors.' . $status . '.title';
$messageKey = 'errors.' . $status . '.message';
?>
<section class="w-full max-w-xl text-center">
    <div class="mx-auto flex size-16 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-coral-400 shadow-glow">
        <?= icon($icon, 'size-7') ?>
    </div>
    <p class="mt-8 font-display text-7xl font-extrabold leading-none tracking-tighter text-gradient-coral sm:text-8xl"><?= e((string) $status) ?></p>
    <h1 class="mt-5 font-display text-2xl font-bold text-white sm:text-3xl"><?= e(__($titleKey)) ?></h1>
    <p class="mx-auto mt-3 max-w-md text-base leading-relaxed text-ink-400"><?= e(__($messageKey)) ?></p>

    <?php if ($retryAfterSeconds !== null): ?>
    <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/5 px-4 py-1.5 text-sm text-ink-300">
        <?= icon('clock', 'size-4 text-coral-400') ?><?= e(__('errors.retry_after', ['seconds' => (int) $retryAfterSeconds])) ?>
    </p>
    <?php endif ?>

    <div class="mt-9 flex flex-wrap items-center justify-center gap-3">
        <?= $this->component('button', ['label' => $primaryAction['label'], 'href' => $primaryAction['href'], 'icon' => $primaryAction['icon'] ?? null]) ?>
        <?php if ($secondaryAction !== null): ?>
        <?= $this->component('button', ['label' => $secondaryAction['label'], 'href' => $secondaryAction['href'], 'variant' => 'outline-dark', 'icon' => $secondaryAction['icon'] ?? null]) ?>
        <?php endif ?>
    </div>

    <?php if ($reference !== null): ?>
    <p class="mt-10 font-mono text-xs text-ink-500"><?= e(__('errors.reference', ['reference' => $reference])) ?></p>
    <?php endif ?>

    <?php if (is_array($debug)): ?>
    <div class="mt-10 overflow-hidden rounded-card border border-amber-400/30 bg-amber-400/5 text-left">
        <p class="border-b border-amber-400/20 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-300"><?= e(__('errors.debug_heading')) ?></p>
        <div class="space-y-2 p-4 font-mono text-xs text-amber-100/90">
            <p class="font-semibold"><?= e($debug['class']) ?>: <?= e($debug['message']) ?></p>
            <p class="text-amber-200/70"><?= e($debug['location']) ?></p>
            <pre class="max-h-72 overflow-auto whitespace-pre-wrap text-amber-100/60"><?= e($debug['trace']) ?></pre>
        </div>
    </div>
    <?php endif ?>
</section>
