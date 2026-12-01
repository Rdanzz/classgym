<?php

$uiStrings = [
    'loading' => __('ui.loading'),
    'noFile' => __('ui.file.no_file'),
    'confirm' => [
        'title' => __('ui.confirm.title'),
        'text' => __('ui.confirm.text'),
        'confirm' => __('ui.confirm.confirm'),
        'cancel' => __('ui.confirm.cancel'),
    ],
    'flash' => [
        'success' => __('ui.flash.success'),
        'error' => __('ui.flash.error'),
        'close' => __('ui.flash.close'),
    ],
];
?>
<script type="application/json" id="ui-strings" nonce="<?= e(nonce()) ?>"><?= json_encode($uiStrings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('vendor/sweetalert2/sweetalert2.min.js')) ?>" defer></script>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
