<?php

$category = $category ?? '';
$description = $description ?? null;
$plans = $plans ?? [];
$featured = $featured ?? false;
$actionHref = $actionHref ?? null;
$anchor = $anchor ?? null;

$bestValueMonths = $plans === [] ? null : max(array_column($plans, 'months'));
?>
<article <?= html_attributes(['id' => $anchor]) ?> class="<?= e(class_list([
    'relative flex scroll-mt-28 flex-col rounded-card border p-6 sm:p-7',
    'border-coral-500/50 bg-gradient-to-b from-coral-600/15 to-ink-900 shadow-glow' => $featured,
    'border-white/8 bg-ink-900' => !$featured,
])) ?>">
    <div class="flex items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-control bg-coral-500/15 text-coral-400"><?= icon('flame', 'size-5') ?></span>
        <h3 class="font-display text-xl font-bold text-white"><?= e($category) ?></h3>
    </div>
    <p class="mt-3 text-sm text-ink-400"><?= e($description ?? __('ui.pricing.unlimited', ['category' => $category])) ?></p>
    <ul class="mt-6 space-y-2.5">
        <?php foreach ($plans as $plan): ?>
        <li class="flex items-center justify-between gap-3 rounded-control border border-white/8 bg-white/[0.03] px-4 py-3">
            <span class="flex items-center gap-2 whitespace-nowrap text-sm font-medium text-ink-300">
                <?= e(__('ui.pricing.months', ['count' => (int) $plan['months']])) ?>
                <?php if ((int) $plan['months'] === $bestValueMonths && count($plans) > 1): ?>
                <span class="rounded-full bg-coral-500/15 px-2 py-0.5 text-[0.6875rem] font-semibold whitespace-nowrap text-coral-300"><?= e(__('ui.pricing.best_value')) ?></span>
                <?php endif ?>
            </span>
            <span class="whitespace-nowrap font-display text-base font-bold text-white tabular-nums"><?= e(format_rupiah($plan['price'])) ?></span>
        </li>
        <?php endforeach ?>
    </ul>
    <?php if ($actionHref !== null): ?>
    <div class="mt-7">
        <?= $this->component('button', [
            'label' => __('ui.actions.choose_plan'),
            'href' => $actionHref,
            'variant' => $featured ? 'primary' : 'outline-dark',
            'full' => true,
            'iconRight' => 'arrow-right',
        ]) ?>
    </div>
    <?php endif ?>
</article>
