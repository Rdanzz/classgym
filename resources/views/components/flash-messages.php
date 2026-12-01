<?php

$messages = array_filter([
    'success' => (string) ($flashSuccess ?? ''),
    'error' => (string) ($flashError ?? ''),
], static fn (string $message): bool => $message !== '');
$wrapperClass = $wrapperClass ?? '';
?>
<?php if ($messages !== []): ?>
<div hidden data-flash-messages>
    <?php foreach ($messages as $tone => $message): ?>
    <p data-flash data-flash-tone="<?= e($tone) ?>"><?= e($message) ?></p>
    <?php endforeach ?>
</div>
<noscript>
    <div class="<?= e(class_list([$wrapperClass, 'space-y-3'])) ?>">
        <?php foreach ($messages as $tone => $message): ?>
        <?= $this->component('alert', ['tone' => $tone, 'message' => $message]) ?>
        <?php endforeach ?>
    </div>
</noscript>
<?php endif ?>
