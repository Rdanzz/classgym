<?php

$id = $id ?? '';
$hint = $hint ?? null;
$messages = $messages ?? [];
?>
<?php if ($messages !== []): ?>
<p id="<?= e($id) ?>-error" class="flex items-start gap-1.5 text-sm text-red-700">
    <?= icon('circle-alert', 'mt-0.5 size-4 shrink-0') ?>
    <span><?= e($messages[0]) ?></span>
</p>
<?php elseif ($hint !== null): ?>
<p id="<?= e($id) ?>-hint" class="text-sm text-stone-500"><?= e($hint) ?></p>
<?php endif ?>
