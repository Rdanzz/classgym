<?php
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/admin', ['title' => $membership['category_name'], 'breadcrumbs' => $breadcrumbs]);
$isSuspended = $status === MembershipStatus::Suspended;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'eyebrow' => $membership['category_name'],
    'title' => $membership['member_name'],
    'description' => $membership['member_email'],
    'actions' => $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="space-y-6">
        <?php if ($isSuspended): ?>
        <?= $this->component('alert', ['tone' => 'error', 'message' => __('memberships.admin.suspended_info', ['time' => format_datetime($membership['suspended_at']), 'admin' => $membership['suspended_by_name'] ?? '-', 'reason' => (string) $membership['suspension_reason']])]) ?>
        <?php endif ?>

        <div class="grid gap-4 sm:grid-cols-3">
            <?= $this->component('stat-card', ['label' => __('memberships.admin.starts_on'), 'value' => format_with_pattern($membership['starts_on'], 'd MMM yyyy'), 'icon' => 'calendar-check', 'tone' => 'info']) ?>
            <?= $this->component('stat-card', ['label' => __('memberships.admin.ends_on'), 'value' => format_with_pattern($membership['ends_on'], 'd MMM yyyy'), 'icon' => 'calendar-x', 'tone' => 'coral']) ?>
            <?= $this->component('stat-card', ['label' => __('memberships.admin.periods'), 'value' => (string) count($periods), 'icon' => 'layers', 'tone' => 'success']) ?>
        </div>

        <?= $this->component('membership-periods', ['periods' => $periods, 'today' => $today, 'showInvoice' => true, 'description' => __('memberships.admin.periods_description')]) ?>

        <div>
            <h2 class="mb-4 font-display text-lg font-bold text-stone-900"><?= e(__('memberships.admin.payments')) ?></h2>
            <?php $this->startComponent('table', [
                'columns' => [
                    ['label' => __('memberships.admin.invoice')],
                    ['label' => __('payments.checkout.duration')],
                    ['label' => __('payments.detail.amount'), 'align' => 'right'],
                    ['label' => __('admin.common.status')],
                    ['label' => '', 'align' => 'right'],
                ],
                'empty' => $payments === [],
            ]) ?>
                <?php foreach ($payments as $payment): ?>
                <?php $paymentStatus = PaymentStatus::from((string) $payment['status']); ?>
                <tr>
                    <td class="whitespace-nowrap font-mono text-xs font-semibold text-stone-900"><?= e($payment['invoice_number']) ?></td>
                    <td class="whitespace-nowrap"><?= e(__('ui.pricing.months', ['count' => (int) $payment['duration_months']])) ?></td>
                    <td class="whitespace-nowrap text-right tabular-nums"><?= e(format_rupiah($payment['amount'])) ?></td>
                    <td><?= $this->component('badge', ['label' => $paymentStatus->label(), 'tone' => $paymentStatus->tone()]) ?></td>
                    <td class="text-right"><a href="<?= e(route('admin.payments.show', ['id' => $payment['id']])) ?>" class="text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?></a></td>
                </tr>
                <?php endforeach ?>
            <?= $this->endComponent() ?>
        </div>
    </div>

    <aside class="space-y-6">
        <?php $this->startComponent('card', ['title' => __('memberships.admin.manage')]) ?>
            <p class="mb-4 text-sm text-stone-500"><?= e(__('memberships.admin.manage_hint')) ?></p>
            <?php if ($isSuspended): ?>
            <?= $this->component('button', ['label' => __('memberships.admin.reactivate'), 'full' => true, 'icon' => 'rotate-ccw', 'attributes' => ['data-modal-open' => 'reactivate-membership']]) ?>
            <?php else: ?>
            <?= $this->component('button', ['label' => __('memberships.admin.suspend'), 'variant' => 'danger', 'full' => true, 'icon' => 'pause', 'attributes' => ['data-modal-open' => 'suspend-membership']]) ?>
            <?php endif ?>
            <div class="mt-3"><?= $this->component('button', ['label' => __('payments.admin.view_member'), 'href' => route('admin.members.show', ['id' => $membership['user_id']]), 'variant' => 'secondary', 'full' => true, 'icon' => 'user-round']) ?></div>
        <?= $this->endComponent() ?>
    </aside>
</div>

<?php if ($isSuspended): ?>
<?php $this->startComponent('modal', ['id' => 'reactivate-membership', 'title' => __('memberships.admin.reactivate_title'), 'description' => __('memberships.admin.reactivate_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.memberships.reactivate', ['id' => $membership['id']]), 'class' => 'space-y-5']) ?>
        <?= $this->component('textarea', ['name' => 'reason', 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('memberships.admin.reactivate'), 'type' => 'submit', 'icon' => 'rotate-ccw']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php else: ?>
<?php $this->startComponent('modal', ['id' => 'suspend-membership', 'title' => __('memberships.admin.suspend_title'), 'description' => __('memberships.admin.suspend_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.memberships.suspend', ['id' => $membership['id']]), 'class' => 'space-y-5']) ?>
        <?= $this->component('textarea', ['name' => 'reason', 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('memberships.admin.suspend'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'pause']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php endif ?>
<?php $this->end() ?>
