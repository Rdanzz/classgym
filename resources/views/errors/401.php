<?php $this->layout('layouts/error', ['title' => __('errors.401.title')]) ?>

<?php $this->start('content') ?>
<?= $this->component('error-panel', [
    'status' => $status ?? 401,
    'icon' => 'lock-keyhole',
    'primaryAction' => has_route('login')
        ? ['label' => __('ui.actions.login'), 'href' => route('login'), 'icon' => 'log-in']
        : ['label' => __('errors.back_home'), 'href' => url('/'), 'icon' => 'house'],
    'reference' => $reference ?? null,
    'retryAfterSeconds' => $retryAfterSeconds ?? null,
    'debug' => $debug ?? null,
]) ?>
<?php $this->end() ?>
