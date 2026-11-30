<?php

$user = $authUser ?? null;
?>
<?php if ($user !== null && ($user['email_verified_at'] ?? null) === null): ?>
<div class="flex flex-col gap-4 rounded-card border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5" role="status">
    <div class="flex items-start gap-3">
        <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700"><?= icon('mail-warning', 'size-5') ?></span>
        <div>
            <p class="font-semibold text-amber-950"><?= e(__('auth.verify_banner.title')) ?></p>
            <p class="mt-0.5 text-sm text-amber-900/90"><?= e(__('auth.verify_banner.message', ['email' => (string) $user['email']])) ?></p>
        </div>
    </div>
    <form method="post" action="<?= e(route('verification.send')) ?>" class="shrink-0">
        <?= csrf_field() ?>
        <?= $this->component('button', [
            'label' => __('auth.verify_banner.resend'),
            'type' => 'submit',
            'variant' => 'secondary',
            'size' => 'sm',
            'icon' => 'send',
            'attributes' => ['data-loading' => __('ui.loading')],
        ]) ?>
    </form>
</div>
<?php endif ?>
