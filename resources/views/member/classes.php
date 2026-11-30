<?php
use App\Services\Classes\ClassRegistrationService;

$this->layout('layouts/member', ['title' => __('registrations.my_classes.title')]);
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('registrations.my_classes.title'),
    'description' => __('registrations.my_classes.subtitle'),
    'actions' => $this->component('button', ['label' => __('registrations.my_classes.open_schedule'), 'href' => route('member.schedule'), 'icon' => 'calendar-days']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-10">
    <section>
        <h2 class="mb-4 font-display text-lg font-bold text-stone-900"><?= e(__('registrations.my_classes.upcoming')) ?></h2>
        <?php if ($upcoming === []): ?>
        <?= $this->component('empty-state', ['icon' => 'dumbbell', 'title' => __('registrations.my_classes.empty_upcoming_title'), 'description' => __('registrations.my_classes.empty_upcoming_description'), 'actionLabel' => __('registrations.my_classes.open_schedule'), 'actionHref' => route('member.schedule')]) ?>
        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($upcoming as $registration): ?>
            <?php $inProgress = (string) $registration['starts_at'] <= $now; ?>
            <article class="flex flex-col gap-4 rounded-card border border-line bg-white p-4 shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="flex items-center gap-4">
                    <div class="flex w-16 shrink-0 flex-col items-center rounded-control bg-coral-50 py-2 text-center">
                        <span class="text-xs font-semibold uppercase text-coral-700"><?= e(format_with_pattern($registration['session_date'], 'EEE')) ?></span>
                        <span class="font-display text-xl font-bold tabular-nums text-stone-900"><?= e(format_with_pattern($registration['session_date'], 'dd')) ?></span>
                        <span class="text-xs text-stone-500"><?= e(format_with_pattern($registration['session_date'], 'MMM')) ?></span>
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-stone-900"><?= e($registration['class_name']) ?></p>
                        <p class="text-sm text-stone-500"><?= e(format_time($registration['starts_at'])) ?> - <?= e(format_time($registration['ends_at'])) ?> &middot; <?= e($registration['instructor_name']) ?></p>
                        <p class="text-xs text-stone-500"><?= e($registration['category_name']) ?> &middot; <?= e($registration['branch_name']) ?></p>
                    </div>
                </div>
                <div class="sm:text-right">
                    <?php if ($inProgress): ?>
                    <?= $this->component('badge', ['label' => __('registrations.my_classes.in_progress'), 'tone' => 'info']) ?>
                    <?php elseif ($registration['can_cancel']): ?>
                    <form method="post" action="<?= e(route('member.registrations.cancel', ['registrationId' => $registration['id']])) ?>" data-confirm="<?= e(__('registrations.my_classes.cancel_confirm')) ?>">
                        <?= csrf_field() ?>
                        <?= $this->component('button', ['label' => __('registrations.my_classes.cancel'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'x', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                    </form>
                    <?php else: ?>
                    <p class="inline-flex items-center gap-1.5 text-sm text-stone-500"><?= icon('lock', 'size-4') ?><?= e(__('registrations.my_classes.cancel_closed')) ?></p>
                    <?php endif ?>
                </div>
            </article>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </section>

    <section>
        <h2 class="mb-4 font-display text-lg font-bold text-stone-900"><?= e(__('registrations.my_classes.history')) ?></h2>
        <?php if ($history['data'] === []): ?>
        <p class="rounded-card border border-dashed border-line bg-white px-6 py-8 text-center text-sm text-stone-500"><?= e(__('registrations.my_classes.empty_history')) ?></p>
        <?php else: ?>
        <ul class="divide-y divide-line rounded-card border border-line bg-white shadow-card">
            <?php foreach ($history['data'] as $registration): ?>
            <?php $status = ClassRegistrationService::displayStatus($registration, $now); ?>
            <li class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                <div class="min-w-0">
                    <p class="font-medium text-stone-900"><?= e($registration['class_name']) ?></p>
                    <p class="text-sm text-stone-500"><?= e(format_datetime($registration['starts_at'])) ?> &middot; <?= e($registration['instructor_name']) ?></p>
                    <?php if ($registration['cancellation_reason'] !== null): ?>
                    <p class="mt-1 text-xs text-stone-500"><?= e(__('registrations.my_classes.cancel_reason', ['reason' => $registration['cancellation_reason']])) ?></p>
                    <?php endif ?>
                </div>
                <?= $this->component('badge', ['label' => __('enums.registration_status.' . $status), 'tone' => ClassRegistrationService::statusTone($status)]) ?>
            </li>
            <?php endforeach ?>
        </ul>
        <?php if ((int) $history['last_page'] > 1): ?>
        <div class="mt-4">
            <?= $this->component('pagination', ['page' => (int) $history['page'], 'lastPage' => (int) $history['last_page'], 'url' => static fn (int $page): string => route('member.classes', ['page' => $page])]) ?>
        </div>
        <?php endif ?>
        <?php endif ?>
    </section>
</div>
<?php $this->end() ?>
