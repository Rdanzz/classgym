<?php $this->layout('layouts/minimal', ['title' => $appName]) ?>

<?php $this->start('content') ?>
<main>
    <h1><?= e($appName) ?></h1>
    <p><?= e(__('general.tagline')) ?></p>
    <p><?= e(__('general.under_construction')) ?></p>
</main>
<?php $this->end() ?>
