<?php
use App\Enums\Gender;

$this->layout('layouts/admin', ['title' => __('members.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge(['status' => $filters['status'], 'q' => $filters['q']], $overrides), static fn ($value): bool => $value !== null && $value !== '');
$inputClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('members.title'), 'description' => __('members.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.members.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card sm:flex-row sm:items-end">
        <div class="flex-1">
            <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
            <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(__('members.search_placeholder')) ?>" class="<?= e($inputClass) ?>">
        </div>
        <div class="sm:w-44">
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('admin.common.all_statuses')) ?></option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>><?= e(__('admin.common.active')) ?></option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>><?= e(__('admin.common.inactive')) ?></option>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.members.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('members.fields.name')],
            ['label' => __('members.fields.phone')],
            ['label' => __('members.fields.gender')],
            ['label' => __('members.fields.profile')],
            ['label' => __('admin.common.status')],
            ['label' => __('members.fields.joined_at')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'users',
        'emptyTitle' => __('members.empty_title'),
        'emptyDescription' => __('members.empty_description'),
        'caption' => __('members.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $member): ?>
        <tr>
            <td>
                <p class="font-medium text-stone-900"><?= e($member['name']) ?></p>
                <p class="text-xs text-stone-500"><?= e($member['email']) ?></p>
            </td>
            <td class="whitespace-nowrap tabular-nums"><?= e($member['phone'] ?? __('admin.common.none')) ?></td>
            <td class="whitespace-nowrap"><?= e($member['gender'] !== null ? Gender::from((string) $member['gender'])->label() : __('admin.common.none')) ?></td>
            <td><?= $this->component('badge', ['label' => $member['profile_completed_at'] !== null ? __('members.profile_complete') : __('members.profile_incomplete'), 'tone' => $member['profile_completed_at'] !== null ? 'success' : 'warning']) ?></td>
            <td><?= $this->component('badge', ['label' => (int) $member['is_active'] === 1 ? __('admin.common.active') : __('admin.common.inactive'), 'tone' => (int) $member['is_active'] === 1 ? 'success' : 'neutral']) ?></td>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_date($member['created_at'])) ?></td>
            <td class="text-right"><a href="<?= e(route('admin.members.show', ['id' => $member['id']])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?><?= icon('arrow-right', 'size-4') ?></a></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.members.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
