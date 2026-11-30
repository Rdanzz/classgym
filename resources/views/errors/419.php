<?php $this->layout('layouts/error', ['title' => __('errors.419.title')]) ?>

<?php $this->start('content') ?>
<?= $this->component('error-panel', [
    'status' => $status ?? 419,
    'icon' => 'timer-reset',
    'secondaryAction' => ['label' => __('ui.actions.back'), 'href' => url('/'), 'icon' => 'arrow-left'],
    'reference' => $reference ?? null,
    'retryAfterSeconds' => $retryAfterSeconds ?? null,
    'debug' => $debug ?? null,
]) ?>
<?php $this->end() ?>
