<?php
use App\Enums\MembershipStatus;

$this->layout('layouts/member', ['title' => __('payments.memberships.title')]);
$today = now()->format('Y-m-d');
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('payments.memberships.title'),
    'description' => __('payments.memberships.subtitle'),
    'actions' => $this->component('button', ['label' => __('payments.title'), 'href' => route('member.payments'), 'variant' => 'secondary', 'icon' => 'receipt-text']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php if ($pricing === []): ?>
<?= $this->component('empty-state', ['icon' => 'badge-check', 'title' => __('payments.memberships.empty_title'), 'description' => __('payments.memberships.empty_description')]) ?>
<?php else: ?>
<div class="grid gap-6 lg:grid-cols-2">
    <?php foreach ($pricing as $group): ?>
    <?php
    $membership = $membershipsByCategory[$group['category_id']] ?? null;
    $running = $runningByCategory[$group['category_id']] ?? null;
    $isHighlighted = $highlightSlug === $group['slug'];
    $membershipState = null;

    if ($membership !== null) {
        $status = $membership['status'];
        $membershipState = [
            'label' => $status->label(),
            'tone' => $status->tone(),
            'note' => match ($status) {
                MembershipStatus::Active => __('memberships.card.active_until', ['date' => format_date($membership['ends_on'])]),
                MembershipStatus::Expired => __('memberships.card.expired_on', ['date' => format_date($membership['ends_on'])]),
                MembershipStatus::Suspended => null,
            },
        ];
    }
    ?>
    <section id="<?= e($group['slug']) ?>" class="<?= e(class_list([
        'scroll-mt-24 rounded-card border bg-white shadow-card',
        'border-coral-300 ring-4 ring-coral-500/10' => $isHighlighted,
        'border-line' => !$isHighlighted,
    ])) ?>">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <div class="min-w-0">
                <h2 class="font-display text-lg font-bold text-stone-900"><?= e($group['category']) ?></h2>
                <?php if ($group['description'] !== null): ?>
                <p class="mt-0.5 text-sm text-stone-500"><?= e($group['description']) ?></p>
                <?php endif ?>
            </div>
            <?php if ($membershipState !== null): ?>
            <div class="text-right">
                <?= $this->component('badge', ['label' => $membershipState['label'], 'tone' => $membershipState['tone']]) ?>
                <?php if ($membershipState['note'] !== null): ?>
                <p class="mt-1 text-xs text-stone-500"><?= e($membershipState['note']) ?></p>
                <?php endif ?>
            </div>
            <?php endif ?>
        </header>
        <div class="space-y-3 p-5 sm:p-6">
            <?php if ($running !== null): ?>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-control border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <span><?= e(__('payments.memberships.running', ['invoice' => $running['invoice_number']])) ?></span>
                <a href="<?= e(route('member.payments.show', ['invoice' => $running['invoice_number']])) ?>" class="inline-flex items-center gap-1 font-semibold text-amber-900 underline-offset-4 hover:underline"><?= e(__('payments.memberships.view_running')) ?><?= icon('arrow-right', 'size-4') ?></a>
            </div>
            <?php endif ?>
            <?php if ($membership !== null && $membership['status'] === MembershipStatus::Suspended): ?>
            <p class="rounded-control border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900"><?= e(__('memberships.card.suspended', ['date' => format_date($membership['suspended_at'])])) ?></p>
            <?php endif ?>
            <?php if ($membership !== null && $membership['periods'] !== []): ?>
            <details class="group rounded-control border border-line">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-semibold text-stone-800">
                    <span><?= e(__('memberships.card.periods')) ?> (<?= e((string) count($membership['periods'])) ?>)</span>
                    <span class="text-stone-400 transition group-open:rotate-180"><?= icon('chevron-down', 'size-4') ?></span>
                </summary>
                <ul class="divide-y divide-line border-t border-line">
                    <?php foreach ($membership['periods'] as $period): ?>
                    <?php $isCurrent = $period['starts_on'] <= $today && $period['ends_on'] >= $today; ?>
                    <li class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                        <span class="<?= e($isCurrent ? 'font-semibold text-stone-900' : 'text-stone-600') ?>"><?= e(format_with_pattern($period['starts_on'], 'd MMM yyyy')) ?> - <?= e(format_with_pattern($period['ends_on'], 'd MMM yyyy')) ?></span>
                        <?php if ($isCurrent): ?>
                        <?= $this->component('badge', ['label' => __('memberships.card.current'), 'tone' => 'success']) ?>
                        <?php elseif ($period['starts_on'] > $today): ?>
                        <?= $this->component('badge', ['label' => __('memberships.card.upcoming'), 'tone' => 'info']) ?>
                        <?php endif ?>
                    </li>
                    <?php endforeach ?>
                </ul>
            </details>
            <p class="text-xs text-stone-500"><?= e(__('payments.memberships.renew_hint')) ?></p>
            <?php endif ?>
            <ul class="divide-y divide-line rounded-control border border-line">
                <?php foreach ($group['plans'] as $plan): ?>
                <li class="flex items-center justify-between gap-4 px-4 py-3">
                    <div>
                        <p class="text-sm font-semibold text-stone-900"><?= e(__('ui.pricing.months', ['count' => $plan['months']])) ?></p>
                        <p class="text-sm tabular-nums text-stone-600"><?= e(format_rupiah($plan['price'])) ?></p>
                    </div>
                    <?php if ($running === null): ?>
                    <?= $this->component('button', ['label' => __('payments.memberships.select'), 'href' => route('member.checkout', ['planId' => $plan['id']]), 'size' => 'sm', 'variant' => 'secondary', 'iconRight' => 'arrow-right']) ?>
                    <?php endif ?>
                </li>
                <?php endforeach ?>
            </ul>
        </div>
    </section>
    <?php endforeach ?>
</div>
<?php endif ?>
<?php $this->end() ?>
