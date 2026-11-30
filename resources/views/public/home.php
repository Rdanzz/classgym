<?php
$this->layout('layouts/public', ['title' => $profile['name'], 'description' => $profile['tagline']]);
$viewer = $authUser ?? null;
$primaryHref = $viewer === null ? route('register') : route(($viewer['role'] ?? '') === 'admin' ? 'admin.dashboard' : 'member.dashboard');
$primaryLabel = $viewer === null ? __('public.home.cta_primary') : __('public.home.cta_member');
?>

<?php $this->start('content') ?>
<section class="relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 bg-grid-dark [mask-image:radial-gradient(ellipse_at_top,black_20%,transparent_70%)]"></div>
    <div class="pointer-events-none absolute inset-0 bg-coral-glow [mask-image:linear-gradient(to_bottom,black_55%,transparent)]"></div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-5 py-20 sm:px-8 lg:grid-cols-[1.1fr_1fr] lg:py-28">
        <div>
            <?= $this->component('badge', ['label' => __('public.home.eyebrow'), 'tone' => 'dark']) ?>
            <h1 class="mt-6 font-display text-5xl font-extrabold leading-[1.02] tracking-tight text-white sm:text-6xl xl:text-7xl"><?= e($profile['hero_title'] ?? $profile['name']) ?></h1>
            <?php if ($profile['hero_subtitle'] !== null): ?>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-400"><?= e($profile['hero_subtitle']) ?></p>
            <?php endif ?>
            <div class="mt-9 flex flex-wrap gap-3">
                <?= $this->component('button', ['label' => $primaryLabel, 'href' => $primaryHref, 'size' => 'lg', 'iconRight' => 'arrow-right']) ?>
                <?= $this->component('button', ['label' => __('public.home.cta_schedule'), 'href' => route('schedule'), 'size' => 'lg', 'variant' => 'outline-dark', 'icon' => 'calendar-days']) ?>
            </div>
            <dl class="mt-14 grid max-w-md grid-cols-3 gap-6 border-t border-white/8 pt-8">
                <?php foreach (['categories' => 'stats_categories', 'weekly_sessions' => 'stats_sessions', 'instructors' => 'stats_instructors'] as $key => $label): ?>
                <div>
                    <dt class="text-xs text-ink-500"><?= e(__('public.home.' . $label)) ?></dt>
                    <dd class="mt-1 font-display text-3xl font-extrabold tabular-nums text-white"><?= e((string) (int) ($stats[$key] ?? 0)) ?></dd>
                </div>
                <?php endforeach ?>
            </dl>
        </div>
        <div class="space-y-3">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-ink-500"><?= e(__('public.home.today_schedule')) ?></p>
            <?php if ($sessions === []): ?>
            <div class="rounded-card border border-white/8 bg-ink-900 p-6 text-sm text-ink-400"><?= e(__('public.home.no_sessions')) ?></div>
            <?php else: ?>
            <?= $this->insert('public/partials/session-list', ['sessions' => array_slice($sessions, 0, 3)]) ?>
            <?php endif ?>
        </div>
    </div>
</section>

<?php if ($profile['description'] !== null): ?>
<section class="border-y border-white/6 bg-ink-900/40">
    <div class="mx-auto grid max-w-7xl gap-8 px-5 py-16 sm:px-8 lg:grid-cols-[1fr_1.4fr] lg:items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-coral-400"><?= e(__('public.home.about_eyebrow')) ?></p>
            <h2 class="mt-3 font-display text-3xl font-extrabold tracking-tight text-white"><?= e($profile['name']) ?></h2>
        </div>
        <div>
            <p class="text-lg leading-relaxed text-ink-300"><?= e($profile['description']) ?></p>
            <a href="<?= e(route('about')) ?>" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-coral-400 transition hover:text-coral-300"><?= e(__('public.home.about_link')) ?><?= icon('arrow-right', 'size-4') ?></a>
        </div>
    </div>
</section>
<?php endif ?>

<?php if ($featuredClasses !== []): ?>
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.featured_eyebrow'), 'heading' => __('public.home.featured_title'), 'linkLabel' => __('public.home.view_all'), 'linkHref' => route('classes.index')]) ?>
    <div class="mt-10"><?= $this->insert('public/partials/class-grid', ['classes' => $featuredClasses]) ?></div>
</section>
<?php endif ?>

<?php if ($popularClasses !== []): ?>
<section class="mx-auto max-w-7xl px-5 pb-20 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.popular_eyebrow'), 'heading' => __('public.home.popular_title')]) ?>
    <div class="mt-10"><?= $this->insert('public/partials/class-grid', ['classes' => $popularClasses]) ?></div>
</section>
<?php endif ?>

<?php if ($sessions !== []): ?>
<section class="border-y border-white/6 bg-ink-900/40">
    <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
        <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.schedule_eyebrow'), 'heading' => __('public.home.schedule_title'), 'linkLabel' => __('public.home.view_all'), 'linkHref' => route('schedule')]) ?>
        <div class="mt-10"><?= $this->insert('public/partials/session-list', ['sessions' => $sessions]) ?></div>
    </div>
</section>
<?php endif ?>

<?php if ($instructors !== []): ?>
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.instructors_eyebrow'), 'heading' => __('public.home.instructors_title'), 'linkLabel' => __('public.home.view_all'), 'linkHref' => route('instructors')]) ?>
    <div class="mt-10 grid grid-cols-2 gap-5 lg:grid-cols-4">
        <?php foreach ($instructors as $instructor): ?>
        <?= $this->component('instructor-card', ['name' => $instructor['name'], 'specialization' => $instructor['specialization'], 'photoUrl' => media_url($instructor['photo_path'])]) ?>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<?php if ($pricing !== []): ?>
<section class="border-y border-white/6 bg-ink-900/40">
    <div class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
        <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.pricing_eyebrow'), 'heading' => __('public.home.pricing_title'), 'lead' => __('public.home.pricing_description'), 'linkLabel' => __('public.home.view_all'), 'linkHref' => route('pricing')]) ?>
        <div class="mt-10"><?= $this->insert('public/partials/pricing-grid', ['pricing' => array_slice($pricing, 0, 3)]) ?></div>
    </div>
</section>
<?php endif ?>

<?php if ($testimonials !== []): ?>
<section class="mx-auto max-w-7xl px-5 py-20 sm:px-8">
    <?= $this->insert('public/partials/section-heading', ['eyebrow' => __('public.home.testimonials_eyebrow'), 'heading' => __('public.home.testimonials_title')]) ?>
    <div class="mt-10 grid gap-6 md:grid-cols-3">
        <?php foreach ($testimonials as $testimonial): ?>
        <?= $this->component('testimonial-card', ['name' => explode(' ', trim((string) $testimonial['member_name']))[0], 'rating' => (int) $testimonial['rating'], 'content' => $testimonial['content'], 'photoUrl' => (int) $testimonial['has_photo'] === 1 ? route('media.testimonial', ['testimonialId' => $testimonial['id']]) : null]) ?>
        <?php endforeach ?>
    </div>
</section>
<?php endif ?>

<section class="mx-auto max-w-7xl px-5 pb-24 sm:px-8">
    <div class="relative overflow-hidden rounded-[1.75rem] border border-coral-500/30 bg-gradient-to-br from-coral-600/25 via-ink-900 to-ink-950 px-8 py-14 sm:px-14">
        <div class="pointer-events-none absolute -right-20 -top-20 size-72 rounded-full bg-coral-500/20 blur-3xl"></div>
        <div class="relative flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-xl">
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl"><?= e(__('public.home.cta_title')) ?></h2>
                <p class="mt-3 text-lg text-ink-300"><?= e(__('public.home.cta_text')) ?></p>
            </div>
            <?= $this->component('button', ['label' => $viewer === null ? __('public.home.register_free') : $primaryLabel, 'href' => $primaryHref, 'size' => 'lg', 'variant' => 'inverse', 'iconRight' => 'arrow-right']) ?>
        </div>
    </div>
</section>
<?php $this->end() ?>
