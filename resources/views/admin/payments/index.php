<?php
use App\Enums\PaymentStatus;

$this->layout('layouts/admin', ['title' => __('payments.admin.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge(['status' => $filters['status'], 'q' => $filters['q']], $overrides), static fn ($value): bool => $value !== null);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('payments.admin.title'),
    'description' => __('payments.admin.subtitle'),
    'actions' => $pendingCount > 0 ? $this->component('badge', ['label' => __('payments.admin.pending_count', ['count' => $pendingCount]), 'tone' => 'warning']) : null,
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.payments.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card sm:flex-row sm:items-end">
        <div class="flex-1">
            <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
            <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(__('payments.admin.search_placeholder')) ?>" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
        </div>
        <div class="sm:w-56">
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15">
                <option value=""><?= e(__('payments.admin.all_statuses')) ?></option>
                <?php foreach (PaymentStatus::cases() as $case): ?>
                <option value="<?= e($case->value) ?>" <?= $filters['status'] === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.payments.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('payments.detail.invoice')],
            ['label' => __('payments.admin.member')],
            ['label' => __('payments.detail.plan')],
            ['label' => __('payments.detail.amount'), 'align' => 'right'],
            ['label' => __('payments.fields.status')],
            ['label' => __('payments.fields.date')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'receipt-text',
        'emptyTitle' => __('payments.admin.empty_title'),
        'emptyDescription' => __('payments.admin.empty_description'),
        'caption' => __('payments.admin.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $payment): ?>
        <?php
        $status = PaymentStatus::from((string) $payment['status']);
        $mismatch = $payment['latest_transfer_amount'] !== null && (int) $payment['latest_transfer_amount'] !== (int) $payment['amount'];
        ?>
        <tr>
            <td class="whitespace-nowrap font-mono text-xs font-semibold text-stone-900"><?= e($payment['invoice_number']) ?></td>
            <td>
                <p class="font-medium text-stone-900"><?= e($payment['member_name']) ?></p>
                <p class="text-xs text-stone-500"><?= e($payment['member_email']) ?></p>
            </td>
            <td class="whitespace-nowrap"><?= e($payment['category_name']) ?> &middot; <?= e(__('ui.pricing.months', ['count' => (int) $payment['duration_months']])) ?></td>
            <td class="whitespace-nowrap text-right">
                <p class="tabular-nums"><?= e(format_rupiah($payment['amount'])) ?></p>
                <?php if ($mismatch): ?>
                <p class="mt-0.5 inline-flex items-center gap-1 text-xs font-semibold text-amber-700"><?= icon('triangle-alert', 'size-3.5') ?><?= e(__('payments.admin.amount_mismatch')) ?></p>
                <?php endif ?>
            </td>
            <td><?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?></td>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_datetime($payment['created_at'])) ?></td>
            <td class="text-right"><a href="<?= e(route('admin.payments.show', ['id' => $payment['id']])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e($status === PaymentStatus::Pending ? __('payments.admin.review') : __('payments.view')) ?><?= icon('arrow-right', 'size-4') ?></a></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.payments.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
