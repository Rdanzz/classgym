<?php $this->layout('layouts/auth', ['title' => __('auth.reset.invalid_title')]) ?>

<?php $this->start('content') ?>
<span class="flex size-12 items-center justify-center rounded-card bg-red-50 text-red-700"><?= icon('link-2-off', 'size-6') ?></span>
<h1 class="mt-6 font-display text-3xl font-extrabold tracking-tight text-stone-900"><?= e(__('auth.reset.invalid_title')) ?></h1>
<p class="mt-2 text-stone-500"><?= e(__('auth.reset_invalid')) ?></p>

<div class="mt-8 flex flex-wrap gap-3">
    <?= $this->component('button', ['label' => __('auth.reset.request_new'), 'href' => route('password.request'), 'icon' => 'refresh-cw']) ?>
    <?= $this->component('button', ['label' => __('auth.forgot.back'), 'href' => route('login'), 'variant' => 'secondary']) ?>
</div>
<?php $this->end() ?>
