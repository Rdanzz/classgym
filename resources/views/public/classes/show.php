<?php
$this->layout('layouts/public', ['title' => $class['name'], 'description' => $class['summary']]);
$viewer = $authUser ?? null;
$canJoin = $viewer === null || ($viewer['role'] ?? '') === 'member';
$paragraphs = array_values(array_filter(preg_split('/\n\s*\n/', (string) $class['description']) ?: []));
$details = [
    ['icon' => 'user-round', 'label' => __('public.classes.instructor'), 'value' => $class['instructor_name'] ?? __('public.classes.no_instructor')],
    ['icon' => 'timer', 'label' => __('public.classes.duration'), 'value' => __('ui.class.minutes', ['count' => (int) $class['duration_minutes']])],
    ['icon' => 'gauge', 'label' => __('public.classes.level'), 'value' => __('ui.class.difficulty.' . $class['difficulty'])],
    ['icon' => 'users', 'label' => __('public.classes.capacity'), 'value' => __('public.classes.capacity_value', ['count' => (int) $class['default_capacity']])],
];
?>

<?php $this->start('content') ?>
<section class="relative overflow-hidden border-b border-white/6">
    <?php if ($class['image_path'] !== null): ?>
    <img src="<?= e(media_url($class['image_path'])) ?>" alt="" class="absolute inset-0 size-full object-cover opacity-30">
    <?php endif ?>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/80 to-ink-950/40"></div>
    <div class="pointer-events-none absolute inset-0 bg-coral-glow opacity-60"></div>
    <div class="relative mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
        <a href="<?= e(route('classes.index', ['category' => $class['category_slug']])) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-400 transition hover:text-white"><?= icon('arrow-left', 'size-4') ?><?= e($class['category_name']) ?></a>
        <div class="mt-5 flex flex-wrap gap-2">
            <?= $this->component('badge', ['label' => $class['category_name'], 'tone' => 'dark']) ?>
            <?php if ((int) $class['is_women_only'] === 1): ?>
            <?= $this->component('badge', ['label' => __('ui.class.women_only'), 'tone' => 'coral', 'icon' => 'venus']) ?>
            <?php endif ?>
        </div>
        <h1 class="mt-4 max-w-3xl font-display text-4xl font-extrabold tracking-tight text-white sm:text-6xl"><?= e($class['name']) ?></h1>
        <p class="mt-4 max-w-2xl text-lg leading-relaxed text-ink-300"><?= e($class['summary']) ?></p>
        <?php if ($canJoin): ?>
        <div class="mt-8">
            <?= $this->component('button', ['label' => __('ui.actions.join_class'), 'href' => route('classes.join', ['slug' => $class['slug']]), 'size' => 'lg', 'iconRight' => 'arrow-right']) ?>
        </div>
        <?php endif ?>
    </div>
</section>

<section class="mx-auto grid max-w-7xl gap-12 px-5 py-14 sm:px-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="space-y-12">
        <div>
            <h2 class="font-display text-2xl font-bold text-white"><?= e(__('public.classes.about_class')) ?></h2>
            <div class="mt-4 space-y-4 text-base leading-relaxed text-ink-300">
                <?php foreach ($paragraphs as $paragraph): ?>
                <p><?= nl2br(e(trim($paragraph))) ?></p>
                <?php endforeach ?>
            </div>
            <?php if ((int) $class['is_women_only'] === 1): ?>
            <p class="mt-6 inline-flex items-center gap-2 rounded-control border border-coral-500/30 bg-coral-500/10 px-4 py-3 text-sm text-coral-200"><?= icon('venus', 'size-4') ?><?= e(__('public.classes.women_only_notice')) ?></p>
            <?php endif ?>
        </div>

        <div>
            <h2 class="font-display text-2xl font-bold text-white"><?= e(__('public.classes.upcoming')) ?></h2>
            <p class="mt-1 text-sm text-ink-400"><?= e(__('public.classes.membership_required', ['category' => $class['category_name']])) ?></p>
            <div class="mt-5 space-y-3">
                <?php if ($sessions === []): ?>
                <p class="rounded-card border border-white/8 bg-ink-900 p-6 text-sm text-ink-400"><?= e(__('public.classes.no_upcoming')) ?></p>
                <?php else: ?>
                <?php foreach ($sessions as $session): ?>
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-white/8 bg-ink-900 px-5 py-4">
                    <div>
                        <p class="font-semibold text-white"><?= e(format_date($session['session_date'])) ?></p>
                        <p class="text-sm text-ink-400"><?= e(format_time($session['starts_at'])) ?> - <?= e(format_time($session['ends_at'])) ?> &middot; <?= e($session['instructor_name']) ?></p>
                    </div>
                    <?php $remaining = max(0, (int) $session['capacity'] - (int) $session['registered_count']); ?>
                    <?= $this->component('badge', ['label' => $remaining > 0 ? __('ui.class.slots_left', ['count' => $remaining]) : __('ui.class.full'), 'tone' => $remaining > 0 ? 'dark' : 'neutral']) ?>
                </div>
                <?php endforeach ?>
                <?php endif ?>
            </div>
        </div>
    </div>

    <aside class="space-y-6">
        <div class="rounded-card border border-white/8 bg-ink-900 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('public.classes.details')) ?></h2>
            <dl class="mt-5 space-y-4">
                <?php foreach ($details as $detail): ?>
                <div class="flex items-start gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-control bg-coral-500/15 text-coral-400"><?= icon($detail['icon'], 'size-4.5') ?></span>
                    <div>
                        <dt class="text-xs text-ink-500"><?= e($detail['label']) ?></dt>
                        <dd class="text-sm font-medium text-white"><?= e($detail['value']) ?></dd>
                    </div>
                </div>
                <?php endforeach ?>
            </dl>
        </div>

        <div class="rounded-card border border-white/8 bg-ink-900 p-6">
            <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('public.classes.weekly')) ?></h2>
            <?php if ($weeklySchedules === []): ?>
            <p class="mt-4 text-sm text-ink-400"><?= e(__('public.classes.no_weekly')) ?></p>
            <?php else: ?>
            <ul class="mt-4 divide-y divide-white/6">
                <?php foreach ($weeklySchedules as $schedule): ?>
                <li class="flex items-center justify-between gap-3 py-3 text-sm">
                    <span class="font-medium text-white"><?= e(__('schedules.days.' . $schedule['day_of_week'])) ?></span>
                    <span class="tabular-nums text-ink-300"><?= e(substr((string) $schedule['start_time'], 0, 5)) ?> - <?= e(substr((string) $schedule['end_time'], 0, 5)) ?></span>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        </div>

        <?php if ($pricing !== null): ?>
        <?= $this->insert('public/partials/pricing-grid', ['pricing' => [$pricing], 'featuredSlug' => $pricing['slug'], 'singleColumn' => true]) ?>
        <?php endif ?>
    </aside>
</section>
<?php $this->end() ?>
