<?php $this->layout('layouts/auth', ['title' => __('auth.forgot.title')]) ?>

<?php $this->start('content') ?>
<span class="flex size-12 items-center justify-center rounded-card bg-coral-50 text-coral-700"><?= icon('key-round', 'size-6') ?></span>
<h1 class="mt-6 font-display text-3xl font-extrabold tracking-tight text-stone-900"><?= e(__('auth.forgot.title')) ?></h1>
<p class="mt-2 text-stone-500"><?= e(__('auth.forgot.subtitle')) ?></p>

<?php $this->startComponent('form', ['action' => route('password.email'), 'class' => 'mt-8 space-y-5']) ?>
    <?= $this->component('input', [
        'name' => 'email',
        'type' => 'email',
        'label' => __('auth.forgot.email'),
        'icon' => 'mail',
        'required' => true,
        'attributes' => ['autocomplete' => 'email', 'autofocus' => true, 'maxlength' => '150'],
    ]) ?>
    <?= $this->component('button', [
        'label' => __('auth.forgot.submit'),
        'type' => 'submit',
        'full' => true,
        'size' => 'lg',
        'attributes' => ['data-loading' => __('ui.loading')],
    ]) ?>
<?= $this->endComponent() ?>

<p class="mt-8 text-center text-sm">
    <a href="<?= e(route('login')) ?>" class="inline-flex items-center gap-1.5 font-semibold text-coral-700 hover:text-coral-800"><?= icon('arrow-left', 'size-4') ?><?= e(__('auth.forgot.back')) ?></a>
</p>
<?php $this->end() ?>
