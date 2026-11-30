<?php
use App\Enums\MembershipStatus;
use App\Services\Membership\MembershipService;

$this->layout('layouts/admin', ['title' => __('memberships.admin.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge(['status' => $filters['status'], 'category' => $filters['category'], 'q' => $filters['q']], $overrides), static fn ($value): bool => $value !== null && $value !== '');
$selectClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('memberships.admin.title'), 'description' => __('memberships.admin.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.memberships.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card lg:flex-row lg:items-end">
        <div class="flex-1">
            <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
            <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(__('memberships.admin.search_placeholder')) ?>" class="<?= e($selectClass) ?>">
        </div>
        <div class="lg:w-48">
            <label for="filter-category" class="sr-only"><?= e(__('admin.fields.category')) ?></label>
            <select id="filter-category" name="category" class="<?= e($selectClass) ?>">
                <option value=""><?= e(__('admin.common.all_categories')) ?></option>
                <?php foreach ($categoryOptions as $id => $name): ?>
                <option value="<?= e((string) $id) ?>" <?= (string) $filters['category'] === (string) $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="lg:w-44">
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="<?= e($selectClass) ?>">
                <option value=""><?= e(__('admin.common.all_statuses')) ?></option>
                <?php foreach (MembershipStatus::cases() as $case): ?>
                <option value="<?= e($case->value) ?>" <?= $filters['status'] === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.memberships.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('memberships.admin.member')],
            ['label' => __('memberships.admin.category')],
            ['label' => __('memberships.admin.period')],
            ['label' => __('admin.common.status')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'badge-check',
        'emptyTitle' => __('memberships.admin.empty_title'),
        'emptyDescription' => __('memberships.admin.empty_description'),
        'caption' => __('memberships.admin.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $membership): ?>
        <?php $status = MembershipService::statusOf($membership); ?>
        <tr>
            <td>
                <p class="font-medium text-stone-900"><?= e($membership['member_name']) ?></p>
                <p class="text-xs text-stone-500"><?= e($membership['member_email']) ?></p>
            </td>
            <td class="whitespace-nowrap"><?= e($membership['category_name']) ?></td>
            <td class="whitespace-nowrap text-stone-600"><?= e(format_date($membership['starts_on'])) ?> - <?= e(format_date($membership['ends_on'])) ?></td>
            <td><?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?></td>
            <td class="text-right"><a href="<?= e(route('admin.memberships.show', ['id' => $membership['id']])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?><?= icon('arrow-right', 'size-4') ?></a></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.memberships.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
