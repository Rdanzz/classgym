<?php
use App\Enums\Gender;
use App\Enums\PaymentStatus;

$this->layout('layouts/admin', ['title' => $member['name'], 'breadcrumbs' => $breadcrumbs]);
$isActive = (int) $member['is_active'] === 1;
$initial = mb_strtoupper(mb_substr((string) $member['name'], 0, 1));
$none = __('admin.common.none');
$details = [
    __('members.fields.phone') => $member['phone'] ?? $none,
    __('members.fields.gender') => $member['gender'] !== null ? Gender::from((string) $member['gender'])->label() : $none,
    __('members.fields.birth_date') => $member['birth_date'] !== null ? format_date($member['birth_date']) : $none,
    __('members.fields.address') => $member['address'] ?? $none,
    __('members.fields.emergency_contact') => $member['emergency_contact_name'] !== null ? $member['emergency_contact_name'] . ' · ' . $member['emergency_contact_phone'] : $none,
    __('members.fields.joined_at') => format_datetime($member['created_at']),
    __('members.fields.last_login') => $member['last_login_at'] !== null ? format_datetime($member['last_login_at']) : $none,
];
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => $member['name'],
    'description' => $member['email'],
    'actions' => $this->component('badge', ['label' => $isActive ? __('admin.common.active') : __('admin.common.inactive'), 'tone' => $isActive ? 'success' : 'neutral']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="space-y-6">
        <?php if (!$isActive && $member['deactivated_at'] !== null): ?>
        <?= $this->component('alert', ['tone' => 'error', 'message' => __('members.deactivated_info', ['time' => format_datetime($member['deactivated_at']), 'reason' => (string) $member['deactivation_reason']])]) ?>
        <?php endif ?>

        <?php $this->startComponent('card', ['title' => __('members.sections.profile')]) ?>
            <div class="flex flex-col gap-6 sm:flex-row">
                <div class="shrink-0">
                    <?php if ($member['photo_path'] !== null): ?>
                    <img src="<?= e(route('admin.members.photo', ['id' => $member['id']])) ?>" alt="" class="size-20 rounded-full object-cover ring-4 ring-coral-50">
                    <?php else: ?>
                    <span class="flex size-20 items-center justify-center rounded-full bg-coral-600 font-display text-2xl font-bold text-white ring-4 ring-coral-50"><?= e($initial) ?></span>
                    <?php endif ?>
                </div>
                <dl class="grid flex-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <?php foreach ($details as $label => $value): ?>
                    <div>
                        <dt class="text-xs text-stone-500"><?= e($label) ?></dt>
                        <dd class="mt-0.5 break-words text-stone-900"><?= e($value) ?></dd>
                    </div>
                    <?php endforeach ?>
                    <div>
                        <dt class="text-xs text-stone-500"><?= e(__('members.fields.email_status')) ?></dt>
                        <dd class="mt-1"><?= $this->component('badge', ['label' => $member['email_verified_at'] !== null ? __('members.email_verified') : __('members.email_unverified'), 'tone' => $member['email_verified_at'] !== null ? 'success' : 'warning']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-stone-500"><?= e(__('members.fields.profile')) ?></dt>
                        <dd class="mt-1"><?= $this->component('badge', ['label' => $member['profile_completed_at'] !== null ? __('members.profile_complete') : __('members.profile_incomplete'), 'tone' => $member['profile_completed_at'] !== null ? 'success' : 'warning']) ?></dd>
                    </div>
                </dl>
            </div>
            <div class="mt-6 rounded-control border border-amber-200 bg-amber-50/60 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-amber-900"><?= icon('heart-pulse', 'size-4') ?><?= e(__('members.fields.health_notes')) ?></p>
                <?php if ($member['health_notes'] !== null && $member['health_notes'] !== ''): ?>
                <p class="mt-2 whitespace-pre-line text-sm text-stone-800"><?= e($member['health_notes']) ?></p>
                <p class="mt-2 text-xs text-amber-800"><?= e(__('members.health_notes_logged')) ?></p>
                <?php else: ?>
                <p class="mt-2 text-sm text-stone-500"><?= e(__('members.no_health_notes')) ?></p>
                <?php endif ?>
            </div>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('members.sections.memberships'), 'padding' => false]) ?>
            <?php if ($memberships === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('members.no_memberships')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($memberships as $membership): ?>
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                    <div>
                        <p class="font-medium text-stone-900"><?= e($membership['category_name']) ?></p>
                        <p class="text-sm text-stone-500"><?= e(format_date($membership['starts_on'])) ?> - <?= e(format_date($membership['ends_on'])) ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <?= $this->component('badge', ['label' => $membership['status']->label(), 'tone' => $membership['status']->tone()]) ?>
                        <a href="<?= e(route('admin.memberships.show', ['id' => $membership['id']])) ?>" class="text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?></a>
                    </div>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('members.sections.payments'), 'padding' => false]) ?>
            <?php if ($payments === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('members.no_payments')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($payments as $payment): ?>
                <?php $paymentStatus = PaymentStatus::from((string) $payment['status']); ?>
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-6">
                    <div>
                        <p class="font-mono text-xs font-semibold text-stone-900"><?= e($payment['invoice_number']) ?></p>
                        <p class="text-sm text-stone-500"><?= e($payment['category_name']) ?> &middot; <?= e(__('ui.pricing.months', ['count' => (int) $payment['duration_months']])) ?> &middot; <?= e(format_rupiah($payment['amount'])) ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <?= $this->component('badge', ['label' => $paymentStatus->label(), 'tone' => $paymentStatus->tone()]) ?>
                        <a href="<?= e(route('admin.payments.show', ['id' => $payment['id']])) ?>" class="text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('payments.view')) ?></a>
                    </div>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </div>

    <aside class="space-y-6">
        <?php $this->startComponent('card', ['title' => __('members.sections.account')]) ?>
            <?php if ($isActive): ?>
            <?= $this->component('button', ['label' => __('members.deactivate'), 'variant' => 'danger', 'full' => true, 'icon' => 'user-x', 'attributes' => ['data-modal-open' => 'deactivate-member']]) ?>
            <?php else: ?>
            <form method="post" action="<?= e(route('admin.members.activate', ['id' => $member['id']])) ?>" data-confirm="<?= e(__('members.activate_confirm')) ?>">
                <?= csrf_field() ?>
                <?= $this->component('button', ['label' => __('members.activate'), 'type' => 'submit', 'full' => true, 'icon' => 'user-check']) ?>
            </form>
            <?php endif ?>

            <?php $this->startComponent('form', ['action' => route('admin.members.gender', ['id' => $member['id']]), 'class' => 'mt-6 space-y-3 border-t border-line pt-6']) ?>
                <?= $this->component('select', ['name' => 'gender', 'label' => __('members.change_gender'), 'hint' => __('members.change_gender_hint'), 'options' => $genderOptions, 'value' => old('gender', (string) $member['gender'])]) ?>
                <?= $this->component('button', ['label' => __('members.save_gender'), 'type' => 'submit', 'variant' => 'secondary', 'full' => true, 'icon' => 'check']) ?>
            <?= $this->endComponent() ?>
        <?= $this->endComponent() ?>
    </aside>
</div>

<?php if ($isActive): ?>
<?php $this->startComponent('modal', ['id' => 'deactivate-member', 'title' => __('members.deactivate_title'), 'description' => __('members.deactivate_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.members.deactivate', ['id' => $member['id']]), 'class' => 'space-y-5']) ?>
        <?= $this->component('textarea', ['name' => 'reason', 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('members.deactivate'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'user-x']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php endif ?>
<?php $this->end() ?>
