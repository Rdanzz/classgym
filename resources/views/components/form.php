<?php

$action = $action ?? '';
$attributes = $attributes ?? [];
$upload = $upload ?? false;
$extraClass = $class ?? 'space-y-5';
?>
<form method="post" action="<?= e($action) ?>" class="<?= e($extraClass) ?>" <?= html_attributes(array_merge([
    'enctype' => $upload ? 'multipart/form-data' : null,
    'novalidate' => true,
], $attributes)) ?>>
    <?= csrf_field() ?>
    <?= $slot ?? '' ?>
</form>
