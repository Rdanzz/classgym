<?php
$this->layout('layouts/public', ['title' => __('public.contact.title'), 'description' => __('public.contact.description')]);
$items = array_values(array_filter([
    ['icon' => 'map-pin', 'label' => __('public.contact.address'), 'value' => $profile['address'], 'href' => null],
    ['icon' => 'message-circle', 'label' => __('public.contact.whatsapp'), 'value' => $profile['whatsapp'], 'href' => $profile['whatsapp_url']],
    ['icon' => 'phone', 'label' => __('public.contact.phone'), 'value' => $profile['phone'], 'href' => $profile['phone'] !== null ? 'tel:' . $profile['phone'] : null],
    ['icon' => 'mail', 'label' => __('public.contact.email'), 'value' => $profile['email'], 'href' => $profile['email'] !== null ? 'mailto:' . $profile['email'] : null],
], static fn (array $item): bool => $item['value'] !== null && $item['value'] !== ''));
?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.contact.eyebrow'), 'heading' => __('public.contact.title'), 'lead' => __('public.contact.description')]) ?>

<section class="mx-auto grid max-w-7xl gap-8 px-5 py-14 sm:px-8 lg:grid-cols-[1fr_1.3fr]">
    <div class="space-y-4">
        <?php if ($items === []): ?>
        <p class="rounded-card border border-white/8 bg-ink-900 p-6 text-sm text-ink-400"><?= e(__('public.contact.not_set')) ?></p>
        <?php endif ?>
        <?php foreach ($items as $item): ?>
        <div class="flex items-start gap-4 rounded-card border border-white/8 bg-ink-900 p-5">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-control bg-coral-500/15 text-coral-400"><?= icon($item['icon'], 'size-5') ?></span>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e($item['label']) ?></p>
                <?php if ($item['href'] !== null): ?>
                <a href="<?= e($item['href']) ?>" class="mt-1 block break-words font-medium text-white transition hover:text-coral-300" <?= str_starts_with((string) $item['href'], 'https://') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['value']) ?></a>
                <?php else: ?>
                <p class="mt-1 font-medium text-white"><?= e($item['value']) ?></p>
                <?php endif ?>
            </div>
        </div>
        <?php endforeach ?>

        <?php if ($profile['hours'] !== []): ?>
        <div class="rounded-card border border-white/8 bg-ink-900 p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('public.contact.hours')) ?></p>
            <ul class="mt-3 space-y-2">
                <?php foreach ($profile['hours'] as $hour): ?>
                <li class="flex justify-between gap-4 text-sm"><span class="text-ink-400"><?= e($hour['days']) ?></span><span class="font-medium tabular-nums text-white"><?= e($hour['time']) ?></span></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endif ?>

        <?php if ($profile['whatsapp_url'] !== null): ?>
        <?= $this->component('button', ['label' => __('public.contact.whatsapp_cta'), 'href' => $profile['whatsapp_url'], 'size' => 'lg', 'full' => true, 'icon' => 'message-circle', 'attributes' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
        <?php endif ?>
    </div>

    <div class="min-h-80 overflow-hidden rounded-card border border-white/8 bg-ink-900">
        <?php if ($profile['maps_url'] !== null && str_starts_with($profile['maps_url'], 'https://www.google.com/maps/embed')): ?>
        <iframe src="<?= e($profile['maps_url']) ?>" title="<?= e(__('public.contact.map_title')) ?>" class="size-full min-h-80 border-0 grayscale-[30%]" loading="lazy" referrerpolicy="no-referrer-when-downgrade" sandbox="allow-scripts allow-same-origin allow-popups"></iframe>
        <?php else: ?>
        <div class="flex size-full min-h-80 flex-col items-center justify-center gap-3 bg-coral-glow text-center">
            <span class="text-coral-400"><?= icon('map-pinned', 'size-10') ?></span>
            <p class="max-w-xs px-6 text-sm text-ink-400"><?= e($profile['address'] ?? __('public.contact.not_set')) ?></p>
        </div>
        <?php endif ?>
    </div>
</section>
<?php $this->end() ?>
