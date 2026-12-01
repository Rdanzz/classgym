<?php
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;

$this->layout('layouts/member', ['title' => __('ui.nav.dashboard')]);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('member.dashboard.greeting', ['name' => explode(' ', trim($userName))[0]]),
    'description' => __('member.dashboard.subtitle'),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-8">
    <?php if (!$profileComplete): ?>
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
        <span class="flex items-center gap-2"><?= icon('user-round-pen', 'size-4') ?><?= e(__('member.dashboard.complete_profile')) ?></span>
        <a href="<?= e(route('member.profile.complete')) ?>" class="font-semibold underline-offset-4 hover:underline"><?= e(__('member.dashboard.complete_profile_action')) ?></a>
    </div>
    <?php endif ?>

    <section>
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="font-display text-lg font-bold text-stone-900"><?= e(__('member.dashboard.memberships')) ?></h2>
            <a href="<?= e(route('member.memberships')) ?>" class="text-sm font-semibold text-coral-700 hover:text-coral-800"><?= e(__('member.dashboard.view_all')) ?></a>
        </div>
        <?php if ($memberships === []): ?>
        <?= $this->component('empty-state', ['icon' => 'badge-check', 'title' => __('member.dashboard.no_membership_title'), 'description' => __('member.dashboard.no_membership_description'), 'actionLabel' => __('member.dashboard.choose_plan'), 'actionHref' => route('member.memberships')]) ?>
        <?php else: ?>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($memberships as $membership): ?>
            <?php $status = $membership['status']; ?>
            <article class="rounded-card border border-line bg-white p-5 shadow-card">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-display text-base font-bold text-stone-900"><?= e($membership['category_name']) ?></p>
                    <?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?>
                </div>
                <p class="mt-3 text-sm text-stone-600"><?= e(__('member.dashboard.ends_on', ['date' => format_date($membership['ends_on'])])) ?></p>
                <?php if ($status === MembershipStatus::Active): ?>
                <p class="mt-1 font-display text-2xl font-bold tabular-nums text-coral-700"><?= e($membership['days_left'] === 0 ? __('member.dashboard.ends_today') : __('member.dashboard.days_left', ['count' => $membership['days_left']])) ?></p>
                <?php endif ?>
            </article>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </section>

    <?php if ($actionPayments !== []): ?>
    <section>
        <h2 class="mb-4 font-display text-lg font-bold text-stone-900"><?= e(__('member.dashboard.action_payments')) ?></h2>
        <ul class="space-y-3">
            <?php foreach ($actionPayments as $payment): ?>
            <?php $paymentStatus = PaymentStatus::from((string) $payment['status']); ?>
            <li class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-amber-200 bg-white px-5 py-4 shadow-card">
                <div>
                    <p class="font-medium text-stone-900"><?= e($payment['category_name']) ?> &middot; <?= e(__('ui.pricing.months', ['count' => (int) $payment['duration_months']])) ?></p>
                    <p class="text-sm text-stone-500"><?= e($payment['invoice_number']) ?><?php if ($payment['upload_deadline_at'] !== null): ?> &middot; <?= e(__('payments.detail.deadline')) ?> <?= e(format_datetime($payment['upload_deadline_at'])) ?><?php endif ?></p>
                </div>
                <div class="flex items-center gap-3">
                    <?= $this->component('badge', ['label' => $paymentStatus->label(), 'tone' => $paymentStatus->tone()]) ?>
                    <?= $this->component('button', ['label' => __('member.dashboard.pay_now'), 'href' => route('member.payments.show', ['invoice' => $payment['invoice_number']]), 'size' => 'sm', 'iconRight' => 'arrow-right']) ?>
                </div>
            </li>
            <?php endforeach ?>
        </ul>
    </section>
    <?php endif ?>

    <div class="grid gap-6 lg:grid-cols-2">
        <?php $this->startComponent('card', ['title' => __('member.dashboard.upcoming'), 'padding' => false, 'actions' => $this->component('button', ['label' => __('member.dashboard.open_schedule'), 'href' => route('member.schedule'), 'variant' => 'ghost', 'size' => 'sm'])]) ?>
            <?php if ($upcoming === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('member.dashboard.no_upcoming')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($upcoming as $registration): ?>
                <li class="flex items-center gap-4 px-5 py-3 sm:px-6">
                    <div class="flex w-14 shrink-0 flex-col items-center rounded-control bg-coral-50 py-1.5 text-center">
                        <span class="text-[0.6875rem] font-semibold uppercase text-coral-700"><?= e(format_with_pattern($registration['session_date'], 'EEE')) ?></span>
                        <span class="font-display text-lg font-bold tabular-nums text-stone-900"><?= e(format_with_pattern($registration['session_date'], 'dd')) ?></span>
                    </div>
                    <div class="min-w-0">
                        <p class="font-medium text-stone-900"><?= e($registration['class_name']) ?></p>
                        <p class="text-sm text-stone-500"><?= e(format_time($registration['starts_at'])) ?> - <?= e(format_time($registration['ends_at'])) ?> &middot; <?= e($registration['instructor_name']) ?></p>
                    </div>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>

        <?php $this->startComponent('card', ['title' => __('member.dashboard.activity'), 'padding' => false]) ?>
            <?php if ($activity === []): ?>
            <p class="p-5 text-sm text-stone-500 sm:p-6"><?= e(__('member.dashboard.no_activity')) ?></p>
            <?php else: ?>
            <ul class="divide-y divide-line">
                <?php foreach ($activity as $entry): ?>
                <li class="px-5 py-3 sm:px-6">
                    <p class="text-sm text-stone-800"><?= e($entry['description']) ?></p>
                    <p class="text-xs text-stone-400"><?= e(format_datetime($entry['created_at'])) ?></p>
                </li>
                <?php endforeach ?>
            </ul>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </div>
</div>
<?php $this->end() ?>
