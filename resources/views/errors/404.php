<?php $this->layout('layouts/error', ['title' => __('errors.404.title')]) ?>

<?php $this->start('content') ?>
<?= $this->component('error-panel', [
    'status' => $status ?? 404,
    'icon' => 'compass',
    'reference' => $reference ?? null,
    'retryAfterSeconds' => $retryAfterSeconds ?? null,
    'debug' => $debug ?? null,
]) ?>
<?php $this->end() ?>
