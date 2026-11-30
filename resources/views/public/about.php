<?php $this->layout('layouts/public', ['title' => __('public.about.title'), 'description' => $profile['description']]) ?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.about.eyebrow'), 'heading' => $profile['name'], 'lead' => $profile['tagline']]) ?>

<section class="mx-auto grid max-w-7xl gap-12 px-5 py-16 sm:px-8 lg:grid-cols-[1.3fr_1fr]">
    <div class="space-y-6 text-lg leading-relaxed text-ink-300">
        <?php foreach (array_filter([$profile['description'], $profile['about']]) as $paragraph): ?>
        <p><?= e($paragraph) ?></p>
        <?php endforeach ?>
    </div>
    <dl class="grid grid-cols-3 gap-4 self-start rounded-card border border-white/8 bg-ink-900 p-6 lg:grid-cols-1">
        <?php foreach (['categories' => 'stats_categories', 'weekly_sessions' => 'stats_sessions', 'instructors' => 'stats_instructors'] as $key => $label): ?>
        <div class="lg:flex lg:items-baseline lg:justify-between">
            <dt class="text-xs text-ink-500 lg:text-sm"><?= e(__('public.home.' . $label)) ?></dt>
            <dd class="mt-1 font-display text-3xl font-extrabold tabular-nums text-white"><?= e((string) (int) ($stats[$key] ?? 0)) ?></dd>
        </div>
        <?php endforeach ?>
    </dl>
</section>

<?php if ($profile['vision'] !== null || $profile['mission'] !== null): ?>
<section class="border-y border-white/6 bg-ink-900/40">
    <div class="mx-auto grid max-w-7xl gap-6 px-5 py-16 sm:px-8 md:grid-cols-2">
        <?php foreach (['vision', 'mission'] as $key): ?>
        <?php if ($profile[$key] !== null): ?>
        <div class="rounded-card border border-white/8 bg-ink-900 p-7">
            <span class="flex size-11 items-center justify-center rounded-control bg-coral-500/15 text-coral-400"><?= $key === 'vision' ? icon('telescope', 'size-5') : icon('target', 'size-5') ?></span>
            <h2 class="mt-5 font-display text-xl font-bold text-white"><?= e(__('public.about.' . $key)) ?></h2>
            <p class="mt-2 leading-relaxed text-ink-300"><?= e($profile[$key]) ?></p>
        </div>
        <?php endif ?>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?php if ($profile['facilities'] !== []): ?>
<section class="mx-auto max-w-7xl px-5 py-16 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['heading' => __('public.about.facilities')]) ?>
    <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($profile['facilities'] as $facility): ?>
        <li class="flex items-center gap-3 rounded-card border border-white/8 bg-ink-900 px-5 py-4 text-ink-300">
            <span class="text-coral-400"><?= icon('circle-check', 'size-5') ?></span><?= e(ucfirst($facility)) ?>
        </li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>

<?php if ($instructors !== []): ?>
<section class="mx-auto max-w-7xl px-5 pb-24 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['heading' => __('public.about.team'), 'linkLabel' => __('public.home.view_all'), 'linkHref' => route('instructors')]) ?>
    <div class="mt-8 grid grid-cols-2 gap-5 lg:grid-cols-4">
        <?php foreach ($instructors as $instructor): ?>
        <?= $this->component('instructor-card', ['name' => $instructor['name'], 'specialization' => $instructor['specialization'], 'photoUrl' => media_url($instructor['photo_path'])]) ?>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>
<?php $this->end() ?>
