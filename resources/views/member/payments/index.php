<?php
use App\Enums\PaymentStatus;

$this->layout('layouts/member', ['title' => __('payments.title')]);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('payments.title'),
    'description' => __('payments.subtitle'),
    'actions' => $this->component('button', ['label' => __('payments.choose_plan'), 'href' => route('member.memberships'), 'icon' => 'plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <?php $this->startComponent('table', [
        'columns' => [
            ['label' => __('payments.detail.invoice')],
            ['label' => __('payments.detail.plan')],
            ['label' => __('payments.detail.amount'), 'align' => 'right'],
            ['label' => __('payments.fields.status')],
            ['label' => __('payments.fields.date')],
            ['label' => '', 'align' => 'right'],
        ],
        'empty' => $paginator['data'] === [],
        'emptyIcon' => 'receipt-text',
        'emptyTitle' => __('payments.empty_title'),
        'emptyDescription' => __('payments.empty_description'),
        'caption' => __('payments.title'),
    ]) ?>
        <?php foreach ($paginator['data'] as $payment): ?>
        <?php $status = PaymentStatus::from((string) $payment['status']); ?>
        <tr>
            <td class="whitespace-nowrap font-mono text-xs font-semibold text-stone-900"><?= e($payment['invoice_number']) ?></td>
            <td class="whitespace-nowrap"><?= e($payment['category_name']) ?> &middot; <?= e(__('ui.pricing.months', ['count' => (int) $payment['duration_months']])) ?></td>
            <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($payment['amount'])) ?></td>
            <td><?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?></td>
            <td class="whitespace-nowrap text-stone-500"><?= e(format_datetime($payment['created_at'])) ?></td>
            <td class="text-right"><a href="<?= e(route('member.payments.show', ['invoice' => $payment['invoice_number']])) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?><?= icon('arrow-right', 'size-4') ?></a></td>
        </tr>
        <?php endforeach ?>
    <?= $this->endComponent() ?>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('member.payments', ['page' => $page]),
    ]) ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
