<?php $this->layout('layouts/auth', ['title' => __('auth.reset.title')]) ?>

<?php $this->start('content') ?>
<span class="flex size-12 items-center justify-center rounded-card bg-coral-50 text-coral-700"><?= icon('shield-check', 'size-6') ?></span>
<h1 class="mt-6 font-display text-3xl font-extrabold tracking-tight text-stone-900"><?= e(__('auth.reset.title')) ?></h1>
<p class="mt-2 text-stone-500"><?= e(__('auth.reset.subtitle')) ?></p>

<?php $this->startComponent('form', ['action' => route('password.update'), 'class' => 'mt-8 space-y-5']) ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <?php foreach (errors('token') as $message): ?>
    <?= $this->component('alert', ['tone' => 'error', 'message' => $message]) ?>
    <?php endforeach ?>
    <?= $this->component('input', [
        'name' => 'password',
        'type' => 'password',
        'label' => __('auth.reset.password'),
        'icon' => 'lock-keyhole',
        'required' => true,
        'hint' => __('auth.register.password_hint'),
        'attributes' => ['autocomplete' => 'new-password', 'minlength' => '8', 'autofocus' => true],
    ]) ?>
    <?= $this->component('input', [
        'name' => 'password_confirmation',
        'type' => 'password',
        'label' => __('auth.reset.password_confirmation'),
        'icon' => 'lock-keyhole',
        'required' => true,
        'attributes' => ['autocomplete' => 'new-password'],
    ]) ?>
    <?= $this->component('button', [
        'label' => __('auth.reset.submit'),
        'type' => 'submit',
        'full' => true,
        'size' => 'lg',
        'attributes' => ['data-loading' => __('ui.loading')],
    ]) ?>
<?= $this->endComponent() ?>
<?php $this->end() ?>
