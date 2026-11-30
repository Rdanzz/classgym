<?php
$this->layout('layouts/member', ['title' => __('registrations.schedule.title')]);
$chip = 'whitespace-nowrap rounded-full border px-3.5 py-1.5 text-sm font-medium transition';
$active = 'border-ink-950 bg-ink-950 text-white';
$idle = 'border-line bg-white text-stone-600 hover:border-stone-300 hover:text-stone-900';
$categorySlug = $selectedCategory['slug'] ?? null;
$classSlug = $selectedClass['slug'] ?? null;
$link = static fn (array $params): string => route('member.schedule', array_filter($params, static fn ($value): bool => $value !== null));
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('registrations.schedule.title'),
    'description' => __('registrations.schedule.subtitle'),
    'actions' => $this->component('button', ['label' => __('registrations.schedule.view_my_classes'), 'href' => route('member.classes'), 'variant' => 'secondary', 'icon' => 'dumbbell']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php if ($categories === []): ?>
<?= $this->component('empty-state', ['icon' => 'badge-check', 'title' => __('registrations.schedule.no_membership_title'), 'description' => __('registrations.schedule.no_membership_description'), 'actionLabel' => __('registrations.schedule.choose_plan'), 'actionHref' => route('member.memberships')]) ?>
<?php else: ?>
<div class="space-y-6">
    <div class="space-y-3">
        <nav class="scrollbar-none -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0" aria-label="<?= e(__('sessions.fields.date')) ?>">
            <a href="<?= e($link(['category' => $categorySlug, 'class' => $classSlug])) ?>" class="<?= e(class_list([$chip, $active => $selectedDate === null, $idle => $selectedDate !== null])) ?>"><?= e(__('registrations.schedule.all_days')) ?></a>
            <?php foreach ($dates as $index => $date): ?>
            <a href="<?= e($link(['category' => $categorySlug, 'class' => $classSlug, 'date' => $date])) ?>" class="<?= e(class_list([$chip, $active => $selectedDate === $date, $idle => $selectedDate !== $date])) ?>"><?= e($index === 0 ? __('registrations.schedule.today') : format_with_pattern($date, 'EEE, dd MMM')) ?></a>
            <?php endforeach ?>
        </nav>
        <?php if (count($categories) > 1): ?>
        <nav class="scrollbar-none -mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="<?= e(__('admin.fields.category')) ?>">
            <a href="<?= e($link(['date' => $selectedDate])) ?>" class="<?= e(class_list([$chip, $active => $categorySlug === null && $classSlug === null, $idle => $categorySlug !== null || $classSlug !== null])) ?>"><?= e(__('registrations.schedule.all_categories')) ?></a>
            <?php foreach ($categories as $category): ?>
            <a href="<?= e($link(['category' => $category['slug'], 'date' => $selectedDate])) ?>" class="<?= e(class_list([$chip, $active => $categorySlug === $category['slug'], $idle => $categorySlug !== $category['slug']])) ?>"><?= e($category['name']) ?></a>
            <?php endforeach ?>
        </nav>
        <?php endif ?>
        <?php if ($selectedClass !== null): ?>
        <p class="flex flex-wrap items-center gap-2 text-sm text-stone-600">
            <?= e(__('registrations.schedule.class_filter', ['class' => $selectedClass['name']])) ?>
            <a href="<?= e($link(['date' => $selectedDate])) ?>" class="font-semibold text-coral-700 hover:text-coral-800"><?= e(__('registrations.schedule.clear_class')) ?></a>
        </p>
        <?php endif ?>
    </div>

    <?php if ($sessionsByDate === []): ?>
    <?= $this->component('empty-state', ['icon' => 'calendar-days', 'title' => __('registrations.schedule.empty_title'), 'description' => __('registrations.schedule.empty_description')]) ?>
    <?php endif ?>

    <?php foreach ($sessionsByDate as $date => $sessions): ?>
    <section>
        <h2 class="mb-3 font-display text-lg font-bold text-stone-900"><?= e(format_date($date)) ?></h2>
        <div class="space-y-3">
            <?php foreach ($sessions as $session): ?>
            <?php
            $action = null;

            if ($session['registration_id'] !== null) {
                $action = $this->component('badge', ['label' => __('registrations.schedule.registered'), 'tone' => 'success', 'icon' => 'circle-check']);
            } elseif ($session['unavailable_reason'] === null) {
                $action = $this->component('form', [
                    'action' => route('member.sessions.register', ['sessionId' => $session['id']]),
                    'class' => '',
                    'attributes' => ['data-confirm' => __('registrations.schedule.register_confirm', ['class' => $session['class_name'], 'time' => format_datetime($session['starts_at'])])],
                    'slot' => $this->component('button', ['label' => __('registrations.schedule.register'), 'type' => 'submit', 'size' => 'sm', 'iconRight' => 'arrow-right', 'attributes' => ['data-loading' => __('ui.loading')]]),
                ]);
            }
            ?>
            <?= $this->component('session-row', [
                'className' => $session['class_name'],
                'category' => $session['category_name'] . ' · ' . __('registrations.schedule.branch', ['branch' => $session['branch_name']]),
                'instructor' => $session['instructor_name'],
                'startsAt' => $session['starts_at'],
                'endsAt' => $session['ends_at'],
                'capacity' => (int) $session['capacity'],
                'registered' => (int) $session['registered_count'],
                'womenOnly' => (int) $session['is_women_only'] === 1,
                'action' => $action,
                'unavailableReason' => $session['unavailable_reason'] !== null ? __('registrations.reasons.' . $session['unavailable_reason']) : null,
            ]) ?>
            <?php endforeach ?>
        </div>
    </section>
    <?php endforeach ?>
</div>
<?php endif ?>
<?php $this->end() ?>
