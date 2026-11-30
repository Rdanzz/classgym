<?php
$this->layout('layouts/admin', ['title' => $session['class_name'], 'breadcrumbs' => $breadcrumbs]);
$isCancelled = $session['status'] === 'cancelled';
$isLocked = $isCancelled || $isCompleted;
$state = $isCancelled ? 'cancelled' : ($isCompleted ? 'completed' : 'upcoming');
$stateTones = ['upcoming' => 'info', 'completed' => 'neutral', 'cancelled' => 'danger'];
$registrationTones = ['registered' => 'coral', 'cancelled_by_member' => 'neutral', 'cancelled_by_gym' => 'danger'];
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'eyebrow' => $session['category_name'],
    'title' => $session['class_name'],
    'description' => format_datetime($session['starts_at']) . ' - ' . format_time($session['ends_at']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <?= $this->component('stat-card', ['label' => __('sessions.fields.registered'), 'value' => $session['registered_count'] . ' / ' . $session['capacity'], 'icon' => 'users', 'tone' => 'coral']) ?>
            <?= $this->component('stat-card', ['label' => __('sessions.fields.instructor'), 'value' => $session['instructor_name'], 'icon' => 'user-star', 'tone' => 'info']) ?>
            <div class="flex flex-col justify-between gap-4 rounded-card border border-line bg-white p-5 shadow-card">
                <p class="text-sm font-medium text-stone-500"><?= e(__('sessions.fields.status')) ?></p>
                <div>
                    <?= $this->component('badge', ['label' => __('sessions.states.' . $state), 'tone' => $stateTones[$state]]) ?>
                    <?php if ((int) $session['is_women_only'] === 1): ?>
                    <?= $this->component('badge', ['label' => __('ui.class.women_only'), 'tone' => 'coral', 'icon' => 'venus']) ?>
                    <?php endif ?>
                </div>
            </div>
        </div>

        <?php if ($isCancelled): ?>
        <?= $this->component('alert', ['tone' => 'error', 'message' => __('sessions.detail.cancelled_info', ['time' => format_datetime($session['cancelled_at']), 'reason' => (string) $session['cancellation_reason']])]) ?>
        <?php endif ?>

        <div>
            <h2 class="mb-1 font-display text-lg font-bold text-stone-900"><?= e(__('sessions.detail.participants')) ?></h2>
            <p class="mb-4 text-sm text-stone-500"><?= e(__('sessions.detail.participants_description')) ?></p>
            <?php $this->startComponent('table', [
                'columns' => [
                    ['label' => __('sessions.detail.member')],
                    ['label' => __('sessions.detail.phone')],
                    ['label' => __('sessions.detail.registered_at')],
                    ['label' => __('sessions.fields.status')],
                ],
                'empty' => $participants === [],
                'emptyIcon' => 'users',
                'emptyTitle' => __('sessions.detail.no_participants'),
                'emptyDescription' => __('sessions.detail.no_participants_description'),
            ]) ?>
                <?php foreach ($participants as $participant): ?>
                <tr>
                    <td>
                        <p class="font-medium text-stone-900"><?= e($participant['member_name']) ?></p>
                        <p class="text-xs text-stone-500"><?= e($participant['member_email']) ?></p>
                    </td>
                    <td class="whitespace-nowrap tabular-nums"><?= e($participant['member_phone'] ?? __('admin.common.none')) ?></td>
                    <td class="whitespace-nowrap text-stone-500"><?= e(format_datetime($participant['registered_at'])) ?></td>
                    <td><?= $this->component('badge', ['label' => __('enums.registration_status.' . $participant['status']), 'tone' => $registrationTones[$participant['status']] ?? 'neutral']) ?></td>
                </tr>
                <?php endforeach ?>
            <?= $this->endComponent() ?>
        </div>
    </div>

    <aside>
        <?php $this->startComponent('card', ['title' => __('sessions.detail.manage')]) ?>
            <?php if ($isLocked): ?>
            <?= $this->component('alert', ['tone' => 'info', 'message' => __('sessions.detail.locked', ['state' => mb_strtolower(__('sessions.states.' . $state))])]) ?>
            <?php else: ?>
            <div class="space-y-6">
                <?php $this->startComponent('form', ['action' => route('admin.sessions.instructor', ['id' => $session['id']]), 'class' => 'space-y-3']) ?>
                    <?= $this->component('select', ['name' => 'instructor_id', 'label' => __('sessions.detail.change_instructor'), 'hint' => __('sessions.detail.change_instructor_hint'), 'options' => $instructorOptions, 'value' => old('instructor_id', $session['instructor_id'])]) ?>
                    <?= $this->component('button', ['label' => __('sessions.detail.save_instructor'), 'type' => 'submit', 'variant' => 'secondary', 'full' => true, 'icon' => 'user-round-cog']) ?>
                <?= $this->endComponent() ?>

                <?php $this->startComponent('form', ['action' => route('admin.sessions.capacity', ['id' => $session['id']]), 'class' => 'space-y-3 border-t border-line pt-6']) ?>
                    <?= $this->component('input', ['name' => 'capacity', 'type' => 'number', 'label' => __('sessions.detail.change_capacity'), 'hint' => __('sessions.detail.change_capacity_hint', ['count' => (int) $session['registered_count']]), 'value' => old('capacity', $session['capacity']), 'attributes' => ['min' => (string) max(1, (int) $session['registered_count']), 'max' => '500']]) ?>
                    <?= $this->component('button', ['label' => __('sessions.detail.save_capacity'), 'type' => 'submit', 'variant' => 'secondary', 'full' => true, 'icon' => 'users']) ?>
                <?= $this->endComponent() ?>

                <div class="border-t border-line pt-6">
                    <?= $this->component('button', ['label' => __('sessions.detail.cancel_session'), 'variant' => 'danger', 'full' => true, 'icon' => 'calendar-x', 'attributes' => ['data-modal-open' => 'cancel-session']]) ?>
                </div>
            </div>
            <?php endif ?>
        <?= $this->endComponent() ?>
    </aside>
</div>

<?php if (!$isLocked): ?>
<?php $this->startComponent('modal', ['id' => 'cancel-session', 'title' => __('sessions.detail.cancel_title'), 'description' => __('sessions.detail.cancel_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.sessions.cancel', ['id' => $session['id']]), 'class' => 'space-y-5']) ?>
        <?= $this->component('textarea', ['name' => 'reason', 'label' => __('sessions.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('sessions.detail.cancel_session'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'calendar-x']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php endif ?>
<?php $this->end() ?>
