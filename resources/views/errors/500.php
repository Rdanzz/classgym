<?php $this->layout('layouts/error', ['title' => __('errors.500.title')]) ?>

<?php $this->start('content') ?>
<?= $this->component('error-panel', [
    'status' => $status ?? 500,
    'icon' => 'server-crash',
    'reference' => $reference ?? null,
    'retryAfterSeconds' => $retryAfterSeconds ?? null,
    'debug' => $debug ?? null,
]) ?>
<?php $this->end() ?>
