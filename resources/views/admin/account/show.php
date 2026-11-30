<?php $this->layout('layouts/admin', ['title' => __('admin.account.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('admin.account.title'), 'description' => __('admin.account.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="grid max-w-4xl gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
    <?php $this->startComponent('card') ?>
        <div class="flex flex-col items-center text-center">
            <span class="flex size-20 items-center justify-center rounded-full bg-ink-950 font-display text-2xl font-bold text-white"><?= e(mb_strtoupper(mb_substr((string) $admin['name'], 0, 1))) ?></span>
            <p class="mt-4 font-display text-lg font-bold text-stone-900"><?= e($admin['name']) ?></p>
            <p class="text-sm text-stone-500"><?= e($admin['email']) ?></p>
            <div class="mt-3"><?= $this->component('badge', ['label' => __('enums.user_role.admin'), 'tone' => 'coral']) ?></div>
        </div>
    <?= $this->endComponent() ?>

    <?php $this->startComponent('card', ['title' => __('profile.password.title'), 'description' => __('profile.password.description')]) ?>
        <?php $this->startComponent('form', ['action' => route('admin.account.password'), 'class' => 'space-y-5']) ?>
            <?= $this->component('input', ['name' => 'current_password', 'type' => 'password', 'label' => __('profile.password.current'), 'icon' => 'lock-keyhole', 'required' => true, 'attributes' => ['autocomplete' => 'current-password']]) ?>
            <?= $this->component('input', ['name' => 'password', 'type' => 'password', 'label' => __('profile.password.new'), 'icon' => 'lock-keyhole', 'required' => true, 'hint' => __('auth.register.password_hint'), 'attributes' => ['autocomplete' => 'new-password', 'minlength' => '8']]) ?>
            <?= $this->component('input', ['name' => 'password_confirmation', 'type' => 'password', 'label' => __('profile.password.confirmation'), 'icon' => 'lock-keyhole', 'required' => true, 'attributes' => ['autocomplete' => 'new-password']]) ?>
            <div class="flex justify-end">
                <?= $this->component('button', ['label' => __('profile.password.submit'), 'type' => 'submit', 'icon' => 'key-round', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
            </div>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
