<?php $this->layout('layouts/public', ['title' => __('public.pricing.title'), 'description' => __('public.pricing.description')]) ?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.pricing.eyebrow'), 'heading' => __('public.pricing.title'), 'lead' => __('public.pricing.description')]) ?>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
    <?php if ($pricing === []): ?>
    <div class="rounded-card border border-dashed border-white/10 px-6 py-16 text-center">
        <p class="font-display text-lg font-bold text-white"><?= e(__('public.pricing.empty_title')) ?></p>
        <p class="mt-1 text-sm text-ink-400"><?= e(__('public.pricing.empty_description')) ?></p>
    </div>
    <?php else: ?>
    <?= $this->insert('public/partials/pricing-grid', ['pricing' => $pricing]) ?>
    <?php endif ?>

    <div class="mt-16 rounded-card border border-white/8 bg-ink-900 p-7 sm:p-10">
        <h2 class="font-display text-2xl font-bold text-white"><?= e(__('public.pricing.how_title')) ?></h2>
        <ol class="mt-6 grid gap-6 md:grid-cols-3">
            <?php foreach ([0, 1, 2] as $step): ?>
            <li class="flex gap-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-coral-600 font-display text-sm font-bold text-white"><?= e((string) ($step + 1)) ?></span>
                <p class="text-sm leading-relaxed text-ink-300"><?= e(__('public.pricing.how.' . $step)) ?></p>
            </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>
<?php $this->end() ?>
