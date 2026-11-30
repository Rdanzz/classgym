<?php $this->layout('layouts/auth', ['title' => __('auth.login.title')]) ?>

<?php $this->start('content') ?>
<h1 class="font-display text-3xl font-extrabold tracking-tight text-stone-900"><?= e(__('auth.login.title')) ?></h1>
<p class="mt-2 text-stone-500"><?= e(__('auth.login.subtitle')) ?></p>

<?php $this->startComponent('form', ['action' => route('login.attempt'), 'class' => 'mt-8 space-y-5']) ?>
    <?= $this->component('input', [
        'name' => 'email',
        'type' => 'email',
        'label' => __('auth.login.email'),
        'icon' => 'mail',
        'required' => true,
        'attributes' => ['autocomplete' => 'email', 'autofocus' => true, 'maxlength' => '150'],
    ]) ?>
    <div class="space-y-2">
        <?= $this->component('input', [
            'name' => 'password',
            'type' => 'password',
            'label' => __('auth.login.password'),
            'icon' => 'lock-keyhole',
            'required' => true,
            'attributes' => ['autocomplete' => 'current-password'],
        ]) ?>
        <div class="text-right">
            <a href="<?= e(route('password.request')) ?>" class="text-sm font-medium text-coral-700 hover:text-coral-800"><?= e(__('auth.login.forgot')) ?></a>
        </div>
    </div>
    <?= $this->component('button', [
        'label' => __('auth.login.submit'),
        'type' => 'submit',
        'full' => true,
        'size' => 'lg',
        'attributes' => ['data-loading' => __('ui.loading')],
    ]) ?>
<?= $this->endComponent() ?>

<p class="mt-8 text-center text-sm text-stone-500">
    <?= e(__('auth.login.no_account')) ?>
    <a href="<?= e(route('register')) ?>" class="font-semibold text-coral-700 hover:text-coral-800"><?= e(__('auth.login.register_link')) ?></a>
</p>
<?php $this->end() ?>
