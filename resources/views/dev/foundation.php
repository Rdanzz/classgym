<?php $this->layout('layouts/minimal', ['title' => __('dev.foundation.title')]) ?>

<?php $this->start('content') ?>
<main>
    <h1><?= e(__('dev.foundation.title')) ?></h1>
    <p><?= e(__('dev.foundation.description')) ?></p>

    <form method="post" action="<?= e(route('dev.foundation.submit')) ?>" novalidate>
        <?= csrf_field() ?>
        <?php foreach (['name' => 'text', 'email' => 'email', 'phone' => 'tel', 'note' => 'text'] as $field => $type): ?>
            <p>
                <label for="<?= e($field) ?>"><?= e(__('validation.attributes.' . $field)) ?></label><br>
                <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>" value="<?= e(old($field)) ?>">
                <?php foreach (errors($field) as $message): ?>
                    <br><small role="alert"><?= e($message) ?></small>
                <?php endforeach ?>
            </p>
        <?php endforeach ?>
        <button type="submit"><?= e(__('dev.foundation.submit')) ?></button>
    </form>
    <p><?= e(__('dev.foundation.csrf_hint')) ?></p>

    <h2><?= e(__('dev.foundation.error_pages')) ?></h2>
    <ul>
        <?php foreach ([401, 403, 404, 419, 422, 429, 500] as $status): ?>
            <li><a href="<?= e(route('dev.error', ['status' => $status])) ?>"><?= e((string) $status) ?></a></li>
        <?php endforeach ?>
    </ul>
</main>
<?php $this->end() ?>
