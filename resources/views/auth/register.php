<?php $this->layout('layouts/auth', ['title' => __('auth.register.title')]) ?>

<?php $this->start('content') ?>
<h1 class="font-display text-3xl font-extrabold tracking-tight text-stone-900"><?= e(__('auth.register.title')) ?></h1>
<p class="mt-2 text-stone-500"><?= e(__('auth.register.subtitle')) ?></p>

<?php $this->startComponent('form', ['action' => route('register.store'), 'class' => 'mt-8 space-y-5']) ?>
    <?= $this->component('input', [
        'name' => 'name',
        'label' => __('auth.register.name'),
        'icon' => 'user-round',
        'required' => true,
        'attributes' => ['autocomplete' => 'name', 'maxlength' => '100', 'autofocus' => true],
    ]) ?>
    <?= $this->component('input', [
        'name' => 'email',
        'type' => 'email',
        'label' => __('auth.register.email'),
        'icon' => 'mail',
        'required' => true,
        'attributes' => ['autocomplete' => 'email', 'maxlength' => '150'],
    ]) ?>
    <div class="grid gap-5 sm:grid-cols-2">
        <?= $this->component('input', [
            'name' => 'phone',
            'type' => 'tel',
            'label' => __('auth.register.phone'),
            'icon' => 'phone',
            'required' => true,
            'hint' => __('auth.register.phone_hint'),
            'attributes' => ['autocomplete' => 'tel', 'inputmode' => 'tel', 'maxlength' => '20'],
        ]) ?>
        <?= $this->component('select', [
            'name' => 'gender',
            'label' => __('auth.register.gender'),
            'required' => true,
            'placeholder' => __('auth.register.gender_placeholder'),
            'options' => $genders,
            'hint' => __('auth.register.gender_hint'),
        ]) ?>
    </div>
    <?= $this->component('input', [
        'name' => 'password',
        'type' => 'password',
        'label' => __('auth.register.password'),
        'icon' => 'lock-keyhole',
        'required' => true,
        'hint' => __('auth.register.password_hint'),
        'attributes' => ['autocomplete' => 'new-password', 'minlength' => '8'],
    ]) ?>
    <?= $this->component('input', [
        'name' => 'password_confirmation',
        'type' => 'password',
        'label' => __('auth.register.password_confirmation'),
        'icon' => 'lock-keyhole',
        'required' => true,
        'attributes' => ['autocomplete' => 'new-password'],
    ]) ?>
    <?= $this->component('button', [
        'label' => __('auth.register.submit'),
        'type' => 'submit',
        'full' => true,
        'size' => 'lg',
        'attributes' => ['data-loading' => __('ui.loading')],
    ]) ?>
<?= $this->endComponent() ?>

<p class="mt-8 text-center text-sm text-stone-500">
    <?= e(__('auth.register.has_account')) ?>
    <a href="<?= e(route('login')) ?>" class="font-semibold text-coral-700 hover:text-coral-800"><?= e(__('auth.register.login_link')) ?></a>
</p>
<?php $this->end() ?>
