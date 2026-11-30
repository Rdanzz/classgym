<?php

$gym = gym_profile();
$links = [
    ['label' => __('ui.nav.classes'), 'route' => 'classes.index', 'path' => '/classes'],
    ['label' => __('ui.nav.schedule'), 'route' => 'schedule', 'path' => '/schedule'],
    ['label' => __('ui.nav.instructors'), 'route' => 'instructors', 'path' => '/instructors'],
    ['label' => __('ui.nav.pricing'), 'route' => 'pricing', 'path' => '/pricing'],
    ['label' => __('ui.nav.about'), 'route' => 'about', 'path' => '/about'],
    ['label' => __('ui.nav.contact'), 'route' => 'contact', 'path' => '/contact'],
];
$contactLines = array_filter([
    ['icon' => 'map-pin', 'value' => $gym['address'] ?? null],
    ['icon' => 'phone', 'value' => $gym['phone'] ?? null],
    ['icon' => 'mail', 'value' => $gym['email'] ?? null],
], static fn (array $line): bool => !empty($line['value']));
$hours = $gym['hours'] ?? [];
$year = now()->format('Y');
?>
<footer class="relative overflow-hidden border-t border-white/6 bg-ink-950">
    <div class="pointer-events-none absolute inset-x-0 -top-40 h-80 bg-coral-glow opacity-50"></div>
    <div class="relative mx-auto grid max-w-7xl gap-12 px-5 py-16 sm:px-8 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div class="max-w-xs">
            <?= $this->component('brand', ['theme' => 'dark', 'logoUrl' => media_url($gym['logo_path']), 'appName' => $gym['name']]) ?>
            <p class="mt-5 text-sm leading-relaxed text-ink-400"><?= e($gym['tagline'] ?? __('general.tagline')) ?></p>
            <?php if ($gym['socials'] !== []): ?>
            <ul class="mt-5 flex flex-wrap gap-2">
                <?php foreach ($gym['socials'] as $social): ?>
                <li><a href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-full border border-white/10 px-3 py-1.5 text-xs font-medium text-ink-300 transition hover:border-coral-500/50 hover:text-white"><?= e($social['label']) ?><?= icon('arrow-up-right', 'size-3.5') ?></a></li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        </div>
        <div>
            <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('ui.footer.explore')) ?></h2>
            <ul class="mt-4 space-y-2.5">
                <?php foreach ($links as $link): ?>
                <li><a href="<?= e(route($link['route'])) ?>" class="text-sm text-ink-300 transition hover:text-coral-400"><?= e($link['label']) ?></a></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php if ($contactLines !== []): ?>
        <div>
            <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('ui.footer.visit')) ?></h2>
            <ul class="mt-4 space-y-3">
                <?php foreach ($contactLines as $line): ?>
                <li class="flex gap-2.5 text-sm text-ink-300"><?= icon($line['icon'], 'mt-0.5 size-4 shrink-0 text-coral-400') ?><span><?= e($line['value']) ?></span></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endif ?>
        <?php if ($hours !== []): ?>
        <div>
            <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('ui.footer.hours')) ?></h2>
            <ul class="mt-4 space-y-2.5">
                <?php foreach ($hours as $hour): ?>
                <li class="flex justify-between gap-4 text-sm"><span class="text-ink-400"><?= e($hour['days'] ?? '') ?></span><span class="text-ink-300 tabular-nums"><?= e($hour['time'] ?? '') ?></span></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endif ?>
    </div>
    <div class="relative border-t border-white/6">
        <p class="mx-auto max-w-7xl px-5 py-6 text-xs text-ink-500 sm:px-8">&copy; <?= e($year) ?> <?= e($gym['name']) ?>. <?= e(__('ui.footer.rights')) ?></p>
    </div>
</footer>
