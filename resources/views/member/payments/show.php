<?php
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/member', ['title' => __('payments.detail.title', ['invoice' => $payment['invoice_number']])]);
$status = PaymentStatus::from((string) $payment['status']);
$deadline = $payment['upload_deadline_at'] !== null ? format_datetime($payment['upload_deadline_at']) : null;
$infoTone = match ($status) {
    PaymentStatus::Approved => 'success',
    PaymentStatus::Rejected, PaymentStatus::RejectedFinal => 'error',
    PaymentStatus::AwaitingUpload => 'warning',
    default => 'info',
};
$uploadsLeft = max(0, $maxUploads - (int) $payment['upload_count']);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'eyebrow' => $payment['invoice_number'],
    'title' => $payment['category_name'] . ' · ' . __('ui.pricing.months', ['count' => (int) $payment['duration_months']]),
    'actions' => $this->component('button', ['label' => __('payments.detail.back'), 'href' => route('member.payments'), 'variant' => 'ghost', 'icon' => 'arrow-left']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="space-y-6">
        <?= $this->component('alert', ['tone' => $infoTone, 'title' => $status->label(), 'message' => __('payments.status_info.' . $status->value, ['deadline' => $deadline ?? '-'])]) ?>

        <?php if ($canUpload): ?>
        <?php $this->startComponent('card', ['title' => __('payments.upload.title'), 'description' => __('payments.upload.description')]) ?>
            <?php $this->startComponent('form', ['action' => route('member.payments.proofs.store', ['invoice' => $payment['invoice_number']]), 'upload' => true, 'class' => 'space-y-5']) ?>
                <?= $this->component('file-input', ['name' => 'proof', 'label' => __('payments.fields.proof'), 'hint' => __('payments.upload.hint'), 'accept' => '.jpg,.jpeg,.png,.pdf', 'required' => true]) ?>
                <div class="grid gap-5 sm:grid-cols-2">
                    <?= $this->component('input', ['name' => 'sender_name', 'label' => __('payments.fields.sender_name'), 'required' => true, 'attributes' => ['maxlength' => '100', 'autocomplete' => 'name']]) ?>
                    <?= $this->component('input', ['name' => 'sender_bank', 'label' => __('payments.fields.sender_bank'), 'required' => true, 'attributes' => ['maxlength' => '50']]) ?>
                    <?= $this->component('input', ['name' => 'transfer_date', 'type' => 'date', 'label' => __('payments.fields.transfer_date'), 'required' => true, 'value' => old('transfer_date', now()->format('Y-m-d')), 'attributes' => ['max' => now()->format('Y-m-d'), 'min' => substr((string) $payment['created_at'], 0, 10)]]) ?>
                    <?= $this->component('input', ['name' => 'transfer_amount', 'type' => 'number', 'label' => __('payments.fields.transfer_amount'), 'required' => true, 'value' => old('transfer_amount', (string) $payment['amount']), 'attributes' => ['min' => '1', 'step' => '1', 'inputmode' => 'numeric']]) ?>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-stone-500"><?= e(__('payments.detail.uploads_left', ['count' => $uploadsLeft, 'max' => $maxUploads])) ?></p>
                    <?= $this->component('button', ['label' => __('payments.upload.submit'), 'type' => 'submit', 'icon' => 'upload', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                </div>
            <?= $this->endComponent() ?>
        <?= $this->endComponent() ?>
        <?php endif ?>

        <?php if ($periods !== []): ?>
        <?= $this->component('membership-periods', ['periods' => $periods]) ?>
        <?php endif ?>

        <?php $this->startComponent('card', ['title' => __('payments.detail.proofs')]) ?>
            <?php if ($proofs === []): ?>
            <p class="text-sm text-stone-500"><?= e(__('payments.detail.no_proofs')) ?></p>
            <?php else: ?>
            <ol class="space-y-4">
                <?php foreach (array_reverse($proofs) as $proof): ?>
                <?php $proofStatus = PaymentProofStatus::from((string) $proof['status']); ?>
                <li class="rounded-card border border-line p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-stone-900"><?= e(__('payments.detail.attempt', ['number' => (int) $proof['attempt_number']])) ?></p>
                            <p class="text-xs text-stone-500"><?= e(format_datetime($proof['created_at'])) ?></p>
                        </div>
                        <?= $this->component('badge', ['label' => $proofStatus->label(), 'tone' => $proofStatus->tone()]) ?>
                    </div>
                    <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.sender_name')) ?></dt><dd class="text-stone-900"><?= e($proof['sender_name']) ?></dd></div>
                        <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.sender_bank')) ?></dt><dd class="text-stone-900"><?= e($proof['sender_bank']) ?></dd></div>
                        <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.transfer_date')) ?></dt><dd class="text-stone-900"><?= e(format_date($proof['transfer_date'])) ?></dd></div>
                        <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.transfer_amount')) ?></dt><dd class="tabular-nums text-stone-900"><?= e(format_rupiah($proof['transfer_amount'])) ?></dd></div>
                    </dl>
                    <?php if ($proof['rejection_reason'] !== null): ?>
                    <div class="mt-3 rounded-control bg-red-50 px-3 py-2 text-sm text-red-900">
                        <span class="font-semibold"><?= e(__('payments.detail.rejection_reason')) ?>:</span> <?= e($proof['rejection_reason']) ?>
                    </div>
                    <?php endif ?>
                    <a href="<?= e(route('member.payments.proofs.show', ['invoice' => $payment['invoice_number'], 'attempt' => (int) $proof['attempt_number']])) ?>" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= icon('file-text', 'size-4') ?><?= e(__('payments.detail.view_file')) ?></a>
                </li>
                <?php endforeach ?>
            </ol>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </div>

    <aside class="space-y-6">
        <?php $this->startComponent('card', ['title' => __('payments.detail.summary')]) ?>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.invoice')) ?></dt><dd class="font-mono text-xs font-semibold text-stone-900"><?= e($payment['invoice_number']) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.fields.status')) ?></dt><dd><?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.created_at')) ?></dt><dd class="text-right text-stone-900"><?= e(format_datetime($payment['created_at'])) ?></dd></div>
                <?php if ($deadline !== null): ?>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.deadline')) ?></dt><dd class="text-right font-semibold text-coral-700"><?= e($deadline) ?></dd></div>
                <?php endif ?>
                <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-stone-500"><?= e(__('payments.detail.amount')) ?></dt><dd class="font-display text-xl font-bold tabular-nums text-stone-900"><?= e(format_rupiah($payment['amount'])) ?></dd></div>
            </dl>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('payments.detail.bank')]) ?>
            <p class="font-semibold text-stone-900"><?= e($payment['bank_name']) ?></p>
            <p class="mt-1 font-mono text-lg font-semibold tabular-nums tracking-wide text-stone-900"><?= e($payment['bank_account_number']) ?></p>
            <p class="text-sm text-stone-500"><?= e(__('payments.detail.account_holder', ['name' => $payment['bank_account_holder']])) ?></p>
        <?= $this->endComponent() ?>

        <?php if ($canCancel): ?>
        <form method="post" action="<?= e(route('member.payments.cancel', ['invoice' => $payment['invoice_number']])) ?>" data-confirm="<?= e(__('payments.detail.cancel_confirm')) ?>">
            <?= csrf_field() ?>
            <?= $this->component('button', ['label' => __('payments.detail.cancel'), 'type' => 'submit', 'variant' => 'secondary', 'full' => true, 'icon' => 'x', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
        </form>
        <?php endif ?>
    </aside>
</div>
<?php $this->end() ?>
