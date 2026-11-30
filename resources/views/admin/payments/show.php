<?php
use App\Enums\PaymentProofStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/admin', ['title' => $payment['invoice_number'], 'breadcrumbs' => $breadcrumbs]);
$status = PaymentStatus::from((string) $payment['status']);
$mismatch = $latestProof !== null && (int) $latestProof['transfer_amount'] !== (int) $payment['amount'];
$isFinalAttempt = (int) $payment['upload_count'] >= $maxUploads;
$isPdf = $latestProof !== null && $latestProof['file_mime'] === 'application/pdf';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'eyebrow' => $payment['invoice_number'],
    'title' => $payment['category_name'] . ' · ' . __('ui.pricing.months', ['count' => (int) $payment['duration_months']]),
    'description' => $payment['member_name'] . ' · ' . format_rupiah($payment['amount']),
    'actions' => $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
    <div class="space-y-6">
        <?php if ($mismatch): ?>
        <?= $this->component('alert', ['tone' => 'warning', 'message' => __('payments.admin.mismatch_warning', ['transfer' => format_rupiah($latestProof['transfer_amount']), 'amount' => format_rupiah($payment['amount'])])]) ?>
        <?php endif ?>

        <?php if ($latestProof !== null): ?>
        <?php $this->startComponent('card', ['title' => __('payments.admin.proof_preview'), 'description' => __('payments.detail.attempt', ['number' => (int) $latestProof['attempt_number']]) . ' · ' . format_datetime($latestProof['created_at'])]) ?>
            <?php $proofUrl = route('admin.payments.proofs.show', ['id' => $payment['id'], 'attempt' => (int) $latestProof['attempt_number']]); ?>
            <?php if ($isPdf): ?>
            <div class="flex flex-col items-center gap-3 rounded-control border border-dashed border-line px-6 py-10 text-center">
                <span class="text-coral-700"><?= icon('file-text', 'size-8') ?></span>
                <?= $this->component('button', ['label' => __('payments.admin.open_pdf'), 'href' => $proofUrl, 'variant' => 'secondary', 'icon' => 'external-link', 'attributes' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            </div>
            <?php else: ?>
            <a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener" class="block overflow-hidden rounded-control border border-line bg-stone-50">
                <img src="<?= e($proofUrl) ?>" alt="<?= e(__('payments.admin.proof_preview')) ?>" class="mx-auto max-h-[32rem] w-auto object-contain">
            </a>
            <p class="mt-2 text-xs text-stone-500"><?= e(__('payments.admin.open_file')) ?></p>
            <?php endif ?>
            <dl class="mt-5 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.sender_name')) ?></dt><dd class="font-medium text-stone-900"><?= e($latestProof['sender_name']) ?></dd></div>
                <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.sender_bank')) ?></dt><dd class="font-medium text-stone-900"><?= e($latestProof['sender_bank']) ?></dd></div>
                <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.transfer_date')) ?></dt><dd class="font-medium text-stone-900"><?= e(format_date($latestProof['transfer_date'])) ?></dd></div>
                <div><dt class="text-xs text-stone-500"><?= e(__('payments.fields.transfer_amount')) ?></dt><dd class="<?= e($mismatch ? 'font-semibold tabular-nums text-amber-700' : 'font-medium tabular-nums text-stone-900') ?>"><?= e(format_rupiah($latestProof['transfer_amount'])) ?></dd></div>
            </dl>
        <?= $this->endComponent() ?>
        <?php endif ?>

        <?php if ($periods !== []): ?>
        <?= $this->component('membership-periods', ['periods' => $periods]) ?>
        <?php endif ?>

        <?php $this->startComponent('card', ['title' => __('payments.detail.proofs')]) ?>
            <?php if ($proofs === []): ?>
            <p class="text-sm text-stone-500"><?= e(__('payments.detail.no_proofs')) ?></p>
            <?php else: ?>
            <ol class="divide-y divide-line">
                <?php foreach (array_reverse($proofs) as $proof): ?>
                <?php $proofStatus = PaymentProofStatus::from((string) $proof['status']); ?>
                <li class="flex flex-wrap items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="font-medium text-stone-900"><?= e(__('payments.detail.attempt', ['number' => (int) $proof['attempt_number']])) ?> <span class="text-xs font-normal text-stone-500">&middot; <?= e(format_datetime($proof['created_at'])) ?></span></p>
                        <p class="text-sm text-stone-600"><?= e($proof['sender_name']) ?> &middot; <?= e($proof['sender_bank']) ?> &middot; <?= e(format_rupiah($proof['transfer_amount'])) ?></p>
                        <?php if ($proof['rejection_reason'] !== null): ?>
                        <p class="mt-1 text-sm text-red-800"><?= e(__('payments.detail.rejection_reason')) ?>: <?= e($proof['rejection_reason']) ?></p>
                        <?php endif ?>
                        <a href="<?= e(route('admin.payments.proofs.show', ['id' => $payment['id'], 'attempt' => (int) $proof['attempt_number']])) ?>" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-coral-700 hover:text-coral-800"><?= icon('file-text', 'size-4') ?><?= e(__('payments.detail.view_file')) ?></a>
                    </div>
                    <?= $this->component('badge', ['label' => $proofStatus->label(), 'tone' => $proofStatus->tone()]) ?>
                </li>
                <?php endforeach ?>
            </ol>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </div>

    <aside class="space-y-6">
        <?php $this->startComponent('card', ['title' => __('payments.admin.review')]) ?>
            <?php if ($isReviewable): ?>
            <p class="mb-4 text-sm text-stone-500"><?= e(__('payments.admin.review_description', ['attempt' => (int) $latestProof['attempt_number'], 'max' => $maxUploads])) ?></p>
            <div class="space-y-3">
                <form method="post" action="<?= e(route('admin.payments.approve', ['id' => $payment['id']])) ?>" data-confirm="<?= e(__('payments.admin.approve_confirm')) ?>">
                    <?= csrf_field() ?>
                    <?= $this->component('button', ['label' => __('payments.admin.approve'), 'type' => 'submit', 'full' => true, 'icon' => 'circle-check', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                </form>
                <?= $this->component('button', ['label' => __('payments.admin.reject'), 'variant' => 'secondary', 'full' => true, 'icon' => 'circle-x', 'attributes' => ['data-modal-open' => 'reject-payment']]) ?>
            </div>
            <?php else: ?>
            <?= $this->component('alert', ['tone' => 'info', 'message' => __('payments.admin.not_reviewable')]) ?>
            <?php endif ?>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('payments.detail.summary')]) ?>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.admin.member')) ?></dt><dd class="text-right"><a href="<?= e(route('admin.members.show', ['id' => $payment['user_id']])) ?>" class="font-medium text-coral-700 hover:text-coral-800"><?= e($payment['member_name']) ?></a><span class="block text-xs text-stone-500"><?= e($payment['member_email']) ?></span></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.admin.contact')) ?></dt><dd class="tabular-nums text-stone-900"><?= e($payment['member_phone'] ?? __('admin.common.none')) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.created_at')) ?></dt><dd class="text-right text-stone-900"><?= e(format_datetime($payment['created_at'])) ?></dd></div>
                <?php if ($payment['upload_deadline_at'] !== null): ?>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.deadline')) ?></dt><dd class="text-right text-stone-900"><?= e(format_datetime($payment['upload_deadline_at'])) ?></dd></div>
                <?php endif ?>
                <?php if ($payment['approved_at'] !== null): ?>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.admin.approved_at')) ?></dt><dd class="text-right text-stone-900"><?= e(format_datetime($payment['approved_at'])) ?><span class="block text-xs text-stone-500"><?= e($payment['approved_by_name'] ?? '') ?></span></dd></div>
                <?php endif ?>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.detail.bank')) ?></dt><dd class="text-right text-stone-900"><?= e($payment['bank_name']) ?><span class="block font-mono text-xs"><?= e($payment['bank_account_number']) ?></span></dd></div>
                <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-stone-500"><?= e(__('payments.detail.amount')) ?></dt><dd class="font-display text-xl font-bold tabular-nums text-stone-900"><?= e(format_rupiah($payment['amount'])) ?></dd></div>
            </dl>
            <?php if ($payment['membership_id'] !== null): ?>
            <div class="mt-4"><?= $this->component('button', ['label' => __('payments.admin.view_membership'), 'href' => route('admin.memberships.show', ['id' => $payment['membership_id']]), 'variant' => 'secondary', 'size' => 'sm', 'full' => true, 'icon' => 'badge-check']) ?></div>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </aside>
</div>

<?php if ($isReviewable): ?>
<?php $this->startComponent('modal', ['id' => 'reject-payment', 'title' => __('payments.admin.reject_title'), 'description' => __('payments.admin.reject_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.payments.reject', ['id' => $payment['id']]), 'class' => 'space-y-5']) ?>
        <?php if ($isFinalAttempt): ?>
        <?= $this->component('alert', ['tone' => 'warning', 'message' => __('payments.admin.reject_final_warning')]) ?>
        <?php endif ?>
        <?= $this->component('textarea', ['name' => 'reason', 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('payments.admin.reject'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'circle-x']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php endif ?>
<?php $this->end() ?>
