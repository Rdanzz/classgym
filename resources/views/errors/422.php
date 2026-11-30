<?php $this->layout('layouts/error', ['title' => __('errors.422.title')]) ?>

<?php $this->start('content') ?>
<?= $this->component('error-panel', [
    'status' => $status ?? 422,
    'icon' => 'file-warning',
    'reference' => $reference ?? null,
    'retryAfterSeconds' => $retryAfterSeconds ?? null,
    'debug' => $debug ?? null,
]) ?>
<?php $this->end() ?>
