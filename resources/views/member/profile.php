<?php
$this->layout('layouts/member', ['title' => __('profile.title')]);
$isComplete = $profile['profile_completed_at'] !== null;
$isVerified = $profile['email_verified_at'] !== null;
$initials = mb_strtoupper(mb_substr((string) $profile['name'], 0, 1));
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('profile.title'),
    'description' => __('profile.subtitle'),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
    <aside class="space-y-6">
        <?php $this->startComponent('card') ?>
            <div class="flex flex-col items-center text-center">
                <?php if ($profile['photo_path'] !== null): ?>
                <img src="<?= e(route('member.profile.photo.show')) ?>" alt="<?= e(__('profile.photo.alt')) ?>" class="size-24 rounded-full object-cover ring-4 ring-coral-50">
                <?php else: ?>
                <span class="flex size-24 items-center justify-center rounded-full bg-coral-600 font-display text-3xl font-bold text-white ring-4 ring-coral-50"><?= e($initials) ?></span>
                <?php endif ?>
                <p class="mt-4 font-display text-lg font-bold text-stone-900"><?= e($profile['name']) ?></p>
                <p class="text-sm text-stone-500"><?= e($profile['email']) ?></p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <?= $this->component('badge', ['label' => __($isComplete ? 'profile.status.complete' : 'profile.status.incomplete'), 'tone' => $isComplete ? 'success' : 'warning']) ?>
                    <?= $this->component('badge', ['label' => __($isVerified ? 'profile.status.email_verified' : 'profile.status.email_unverified'), 'tone' => $isVerified ? 'success' : 'warning']) ?>
                </div>
            </div>
            <?php $this->startComponent('form', ['action' => route('member.profile.photo'), 'upload' => true, 'class' => 'mt-6 space-y-3 border-t border-line pt-6']) ?>
                <?= $this->component('file-input', [
                    'name' => 'photo',
                    'label' => __('profile.photo.title'),
                    'hint' => __('profile.photo.description'),
                    'accept' => '.jpg,.jpeg,.png,.webp',
                    'required' => true,
                    'preview' => true,
                ]) ?>
                <?= $this->component('button', ['label' => __('profile.photo.upload'), 'type' => 'submit', 'variant' => 'secondary', 'full' => true, 'icon' => 'upload', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
            <?= $this->endComponent() ?>
        <?= $this->endComponent() ?>
    </aside>

    <div class="space-y-6">
        <?php $this->startComponent('card', ['title' => __('profile.sections.personal'), 'description' => __('profile.sections.personal_description')]) ?>
            <?php $this->startComponent('form', ['action' => route('member.profile.update'), 'class' => 'space-y-6']) ?>
                <div class="grid gap-5 sm:grid-cols-2">
                    <?= $this->component('input', ['name' => 'name', 'label' => __('profile.fields.name'), 'required' => true, 'value' => old('name', $profile['name']), 'attributes' => ['maxlength' => '100', 'autocomplete' => 'name']]) ?>
                    <?= $this->component('input', ['name' => 'phone', 'type' => 'tel', 'label' => __('profile.fields.phone'), 'icon' => 'phone', 'required' => true, 'value' => old('phone', $profile['phone']), 'attributes' => ['maxlength' => '20', 'inputmode' => 'tel']]) ?>
                    <div class="space-y-1.5">
                        <p class="text-sm font-medium text-stone-800"><?= e(__('profile.fields.email')) ?></p>
                        <p class="flex h-11 items-center rounded-control border border-line bg-stone-50 px-3.5 text-sm text-stone-600"><?= e($profile['email']) ?></p>
                    </div>
                    <div class="space-y-1.5">
                        <p class="text-sm font-medium text-stone-800"><?= e(__('profile.fields.gender')) ?></p>
                        <p class="flex h-11 items-center rounded-control border border-line bg-stone-50 px-3.5 text-sm text-stone-600"><?= e($genderLabel) ?></p>
                        <p class="text-sm text-stone-500"><?= e(__('profile.fields.gender_hint')) ?></p>
                    </div>
                </div>

                <div class="border-t border-line pt-6">
                    <h3 class="font-display text-base font-bold text-stone-900"><?= e(__('profile.sections.emergency')) ?></h3>
                    <p class="mb-5 mt-0.5 text-sm text-stone-500"><?= e(__('profile.sections.emergency_description')) ?></p>
                    <?= $this->insert('member/partials/checkout-fields', ['profile' => $profile, 'required' => $isComplete]) ?>
                </div>

                <div class="flex justify-end">
                    <?= $this->component('button', ['label' => __('profile.save'), 'type' => 'submit', 'icon' => 'check', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                </div>
            <?= $this->endComponent() ?>
        <?= $this->endComponent() ?>

        <div class="grid gap-6 xl:grid-cols-2">
            <?php $this->startComponent('card', ['title' => __('profile.email.title'), 'description' => __('profile.email.description')]) ?>
                <?php if ($pendingEmail !== null): ?>
                <div class="mb-5"><?= $this->component('alert', ['tone' => 'info', 'message' => __('profile.email.pending', ['email' => $pendingEmail])]) ?></div>
                <?php endif ?>
                <?php $this->startComponent('form', ['action' => route('member.email.update'), 'class' => 'space-y-5']) ?>
                    <?= $this->component('input', ['name' => 'new_email', 'type' => 'email', 'label' => __('profile.email.new'), 'icon' => 'mail', 'required' => true, 'attributes' => ['maxlength' => '150', 'autocomplete' => 'email']]) ?>
                    <?= $this->component('input', ['name' => 'email_password', 'type' => 'password', 'label' => __('profile.password.current'), 'icon' => 'lock-keyhole', 'required' => true, 'attributes' => ['autocomplete' => 'current-password']]) ?>
                    <?= $this->component('button', ['label' => __('profile.email.submit'), 'type' => 'submit', 'variant' => 'secondary', 'icon' => 'send', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                <?= $this->endComponent() ?>
            <?= $this->endComponent() ?>

            <?php $this->startComponent('card', ['title' => __('profile.password.title'), 'description' => __('profile.password.description')]) ?>
                <?php $this->startComponent('form', ['action' => route('member.password.update'), 'class' => 'space-y-5']) ?>
                    <?= $this->component('input', ['name' => 'current_password', 'type' => 'password', 'label' => __('profile.password.current'), 'icon' => 'lock-keyhole', 'required' => true, 'attributes' => ['autocomplete' => 'current-password']]) ?>
                    <?= $this->component('input', ['name' => 'password', 'type' => 'password', 'label' => __('profile.password.new'), 'icon' => 'lock-keyhole', 'required' => true, 'hint' => __('auth.register.password_hint'), 'attributes' => ['autocomplete' => 'new-password', 'minlength' => '8']]) ?>
                    <?= $this->component('input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('profile.password.confirmation'), 'icon' => 'lock-keyhole', 'required' => true, 'attributes' => ['autocomplete' => 'new-password']]) ?>
                    <?= $this->component('button', ['label' => __('profile.password.submit'), 'type' => 'submit', 'variant' => 'secondary', 'icon' => 'key-round', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
                <?= $this->endComponent() ?>
            <?= $this->endComponent() ?>
        </div>
    </div>
</div>
<?php $this->end() ?>
