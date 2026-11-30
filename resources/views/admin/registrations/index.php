<?php
use App\Services\Classes\ClassRegistrationService;

$this->layout('layouts/admin', ['title' => __('registrations.admin.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge(['status' => $filters['status'], 'date' => $filters['date'], 'class' => $filters['class'], 'q' => $filters['q']], $overrides), static fn ($value): bool => $value !== null && $value !== '');
$inputClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('registrations.admin.title'), 'description' => __('registrations.admin.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.registrations.index')) ?>" class="grid gap-3 rounded-card border border-line bg-white p-4 shadow-card md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_10rem_12rem_12rem_auto] xl:items-end">
        <div>
            <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
            <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(__('registrations.admin.search_placeholder')) ?>" class="<?= e($inputClass) ?>">
        </div>
        <div>
            <label for="filter-date" class="sr-only"><?= e(__('sessions.fields.date')) ?></label>
            <input id="filter-date" type="date" name="date" value="<?= e($filters['date']) ?>" class="<?= e($inputClass) ?>">
        </div>
        <div>
            <label for="filter-class" class="sr-only"><?= e(__('schedules.fields.class')) ?></label>
            <select id="filter-class" name="class" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('registrations.admin.all_classes')) ?></option>
                <?php foreach ($classOptions as $id => $name): ?>
                <option value="<?= e((string) $id) ?>" <?= (string) $filters['class'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div>
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('admin.common.all_statuses')) ?></option>
                <?php foreach ($statuses as $status): ?>
                <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(__('enums.registration_status.' . $status)) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.registrations.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('registrations.admin.member')],
            ['label' => __('registrations.admin.session')],
            ['label' => __('registrations.admin.registered_at')],
            ['label' => __('admin.common.status')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'clipboard-list',
        'emptyTitle' => __('registrations.admin.empty_title'),
        'emptyDescription' => __('registrations.admin.empty_description'),
        'caption' => __('registrations.admin.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $registration): ?>
        <?php $status = ClassRegistrationService::displayStatus($registration, $now); ?>
        <tr>
            <td>
                <a href="<?= e(route('admin.members.show', ['id' => $registration['user_id']])) ?>" class="font-medium text-stone-900 hover:text-coral-700"><?= e($registration['member_name']) ?></a>
                <p class="text-xs text-stone-500"><?= e($registration['member_email']) ?></p>
            </td>
            <td>
                <p class="font-medium text-stone-900"><?= e($registration['class_name']) ?></p>
                <p class="text-xs text-stone-500"><?= e(format_datetime($registration['starts_at'])) ?> &middot; <?= e($registration['branch_name']) ?></p>
            </td>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_datetime($registration['registered_at'])) ?></td>
            <td>
                <?= $this->component('badge', ['label' => __('enums.registration_status.' . $status), 'tone' => ClassRegistrationService::statusTone($status)]) ?>
                <?php if ($registration['cancellation_reason'] !== null): ?>
                <p class="mt-1 max-w-56 text-xs text-stone-500"><?= e($registration['cancellation_reason']) ?></p>
                <?php endif ?>
            </td>
            <td class="text-right"><a href="<?= e(route('admin.sessions.show', ['id' => $registration['session_id']])) ?>" class="inline-flex items-center gap-1 whitespace-nowrap text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('registrations.admin.view_session')) ?><?= icon('arrow-right', 'size-4') ?></a></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.registrations.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
