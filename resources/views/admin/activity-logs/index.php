<?php
use App\Enums\ActorRole;

$this->layout('layouts/admin', ['title' => __('activity.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge($filters, $overrides), static fn ($value): bool => $value !== null && $value !== '');
$inputClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('activity.title'), 'description' => __('activity.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.activity-logs.index')) ?>" class="grid gap-3 rounded-card border border-line bg-white p-4 shadow-card md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_10rem_14rem_9.5rem_9.5rem_auto] xl:items-end">
        <div>
            <label for="filter-actor" class="sr-only"><?= e(__('activity.actor')) ?></label>
            <input id="filter-actor" type="search" name="actor" value="<?= e($filters['actor']) ?>" maxlength="100" placeholder="<?= e(__('activity.actor_placeholder')) ?>" class="<?= e($inputClass) ?>">
        </div>
        <div>
            <label for="filter-role" class="sr-only"><?= e(__('activity.actor')) ?></label>
            <select id="filter-role" name="role" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('activity.all_roles')) ?></option>
                <?php foreach (ActorRole::cases() as $case): ?>
                <option value="<?= e($case->value) ?>" <?= $filters['role'] === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div>
            <label for="filter-action" class="sr-only"><?= e(__('activity.action')) ?></label>
            <select id="filter-action" name="action" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('activity.all_actions')) ?></option>
                <?php foreach ($actions as $action): ?>
                <option value="<?= e($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= e($action) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div>
            <label for="filter-from" class="sr-only"><?= e(__('activity.from')) ?></label>
            <input id="filter-from" type="date" name="from" value="<?= e($filters['from']) ?>" class="<?= e($inputClass) ?>" aria-label="<?= e(__('activity.from')) ?>">
        </div>
        <div>
            <label for="filter-to" class="sr-only"><?= e(__('activity.to')) ?></label>
            <input id="filter-to" type="date" name="to" value="<?= e($filters['to']) ?>" class="<?= e($inputClass) ?>" aria-label="<?= e(__('activity.to')) ?>">
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.activity-logs.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [['label' => __('activity.time')], ['label' => __('activity.actor')], ['label' => __('activity.action')], ['label' => __('activity.description')]],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'history',
        'emptyTitle' => __('activity.empty_title'),
        'emptyDescription' => __('activity.empty_description'),
        'caption' => __('activity.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $log): ?>
        <tr>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_datetime($log['created_at'])) ?></td>
            <td>
                <p class="font-medium text-stone-900"><?= e($log['actor_name'] ?? __('activity.system_actor')) ?></p>
                <p class="text-xs text-stone-500"><?= e(ActorRole::from((string) $log['actor_role'])->label()) ?><?php if ($log['ip_address'] !== null): ?> &middot; <?= e($log['ip_address']) ?><?php endif ?></p>
            </td>
            <td class="whitespace-nowrap"><code class="rounded bg-stone-100 px-1.5 py-0.5 font-mono text-xs text-stone-700"><?= e($log['action']) ?></code></td>
            <td class="text-stone-700"><?= e($log['description']) ?></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.activity-logs.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
