<?php
$this->layout('layouts/public', ['title' => __('public.schedule.title'), 'description' => __('public.schedule.description')]);
$chip = 'whitespace-nowrap rounded-full border px-4 py-2 text-sm font-medium transition';
$categorySlug = $selectedCategory['slug'] ?? null;
?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.schedule.eyebrow'), 'heading' => __('public.schedule.title'), 'lead' => __('public.schedule.description')]) ?>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
    <div class="space-y-4">
        <nav class="scrollbar-none -mx-5 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:px-0" aria-label="<?= e(__('sessions.fields.date')) ?>">
            <a href="<?= e(route('schedule', array_filter(['category' => $categorySlug]))) ?>" class="<?= e(class_list([$chip, 'border-coral-500 bg-coral-500/15 text-white' => $selectedDate === null, 'border-white/10 text-ink-300 hover:border-white/25 hover:text-white' => $selectedDate !== null])) ?>"><?= e(__('public.schedule.all_days')) ?></a>
            <?php foreach ($dates as $index => $date): ?>
            <a href="<?= e(route('schedule', array_filter(['category' => $categorySlug, 'date' => $date]))) ?>" class="<?= e(class_list([$chip, 'border-coral-500 bg-coral-500/15 text-white' => $selectedDate === $date, 'border-white/10 text-ink-300 hover:border-white/25 hover:text-white' => $selectedDate !== $date])) ?>">
                <?= e($index === 0 ? __('public.schedule.today') : format_with_pattern($date, 'EEE, dd MMM')) ?>
            </a>
            <?php endforeach ?>
        </nav>
        <nav class="scrollbar-none -mx-5 flex gap-2 overflow-x-auto px-5 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="<?= e(__('admin.fields.category')) ?>">
            <a href="<?= e(route('schedule', array_filter(['date' => $selectedDate]))) ?>" class="<?= e(class_list([$chip, 'border-white/40 text-white' => $categorySlug === null, 'border-white/10 text-ink-400 hover:text-white' => $categorySlug !== null])) ?>"><?= e(__('public.schedule.all_categories')) ?></a>
            <?php foreach ($categories as $category): ?>
            <a href="<?= e(route('schedule', array_filter(['category' => $category['slug'], 'date' => $selectedDate]))) ?>" class="<?= e(class_list([$chip, 'border-white/40 text-white' => $categorySlug === $category['slug'], 'border-white/10 text-ink-400 hover:text-white' => $categorySlug !== $category['slug']])) ?>"><?= e($category['name']) ?></a>
            <?php endforeach ?>
        </nav>
    </div>

    <div class="mt-10 space-y-10">
        <?php if ($sessionsByDate === []): ?>
        <div class="rounded-card border border-dashed border-white/10 px-6 py-16 text-center">
            <p class="font-display text-lg font-bold text-white"><?= e(__('public.schedule.empty_title')) ?></p>
            <p class="mt-1 text-sm text-ink-400"><?= e(__('public.schedule.empty_description')) ?></p>
        </div>
        <?php endif ?>
        <?php foreach ($sessionsByDate as $date => $sessions): ?>
        <div>
            <h2 class="mb-4 font-display text-xl font-bold text-white"><?= e(format_date($date)) ?></h2>
            <?= $this->insert('public/partials/session-list', ['sessions' => $sessions]) ?>
        </div>
        <?php endforeach ?>
    </div>
</section>
<?php $this->end() ?>
