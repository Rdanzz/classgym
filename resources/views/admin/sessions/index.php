<?php
$this->layout('layouts/admin', ['title' => __('sessions.title'), 'breadcrumbs' => $breadcrumbs]);
$sessionState = static function (array $session) use ($now): string {
    if ($session['status'] === 'cancelled') {
        return 'cancelled';
    }

    return $session['ends_at'] <= $now ? 'completed' : 'upcoming';
};
$stateTones = ['upcoming' => 'info', 'completed' => 'neutral', 'cancelled' => 'danger'];
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('sessions.title'), 'description' => __('sessions.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.sessions.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card lg:flex-row lg:items-end">
        <div class="flex items-center gap-2">
            <a href="<?= e(route('admin.sessions.index', array_filter(['date' => $previousDate, 'state' => $filters['state'], 'class' => $filters['class']]))) ?>" class="inline-flex size-10 items-center justify-center rounded-control border border-line text-stone-600 transition hover:bg-stone-50" title="<?= e(__('sessions.previous_day')) ?>">
                <?= icon('chevron-left', 'size-4.5') ?><span class="sr-only"><?= e(__('sessions.previous_day')) ?></span>
            </a>
            <label for="filter-date" class="sr-only"><?= e(__('sessions.fields.date')) ?></label>
            <input id="filter-date" name="date" type="date" value="<?= e($filters['date']) ?>" class="block h-10 rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
            <a href="<?= e(route('admin.sessions.index', array_filter(['date' => $nextDate, 'state' => $filters['state'], 'class' => $filters['class']]))) ?>" class="inline-flex size-10 items-center justify-center rounded-control border border-line text-stone-600 transition hover:bg-stone-50" title="<?= e(__('sessions.next_day')) ?>">
                <?= icon('chevron-right', 'size-4.5') ?><span class="sr-only"><?= e(__('sessions.next_day')) ?></span>
            </a>
        </div>
        <div class="flex-1">
            <label for="filter-class" class="sr-only"><?= e(__('sessions.fields.class')) ?></label>
            <select id="filter-class" name="class" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
                <option value=""><?= e(__('schedules.all_classes')) ?></option>
                <?php foreach ($classOptions as $id => $name): ?>
                <option value="<?= e((string) $id) ?>" <?= (string) ($filters['class'] ?? '') === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="lg:w-44">
            <label for="filter-state" class="sr-only"><?= e(__('sessions.fields.status')) ?></label>
            <select id="filter-state" name="state" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
                <option value=""><?= e(__('sessions.all_states')) ?></option>
                <?php foreach (['upcoming', 'completed', 'cancelled'] as $state): ?>
                <option value="<?= e($state) ?>" <?= $filters['state'] === $state ? 'selected' : '' ?>><?= e(__('sessions.states.' . $state)) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('sessions.today'), 'href' => route('admin.sessions.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <p class="font-display text-lg font-bold text-stone-900"><?= e(format_date($filters['date'])) ?></p>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('sessions.fields.time')],
            ['label' => __('sessions.fields.class')],
            ['label' => __('sessions.fields.instructor')],
            ['label' => __('sessions.fields.registered'), 'align' => 'right'],
            ['label' => __('sessions.fields.status')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'calendar-x',
        'emptyTitle' => __('sessions.empty_title'),
        'emptyDescription' => __('sessions.empty_description'),
    ]) ?>
        <?php foreach ($paginator['data'] as $session): ?>
        <?php $state = $sessionState($session); ?>
        <tr>
            <td class="whitespace-nowrap font-medium tabular-nums text-stone-900"><?= e(format_time($session['starts_at'])) ?> - <?= e(format_time($session['ends_at'])) ?></td>
            <td>
                <p class="font-medium text-stone-900"><?= e($session['class_name']) ?></p>
                <p class="text-xs text-stone-500"><?= e($session['category_name']) ?></p>
            </td>
            <td class="whitespace-nowrap"><?= e($session['instructor_name']) ?></td>
            <td class="text-right tabular-nums"><?= e($session['registered_count'] . ' / ' . $session['capacity']) ?></td>
            <td><?= $this->component('badge', ['label' => __('sessions.states.' . $state), 'tone' => $stateTones[$state]]) ?></td>
            <td class="text-right">
                <a href="<?= e(route('admin.sessions.show', ['id' => $session['id']])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('ui.actions.view_detail')) ?><?= icon('chevron-right', 'size-4') ?></a>
            </td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?= $this->insert('admin/partials/pagination', ['paginator' => $paginator, 'filters' => $filters, 'routeName' => 'admin.sessions.index']) ?>
</div>
<?php $this->end() ?>
