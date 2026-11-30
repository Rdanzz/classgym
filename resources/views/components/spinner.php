<?php

$size = $size ?? 'size-5';
$label = $label ?? __('ui.loading');
?>
<span class="inline-flex items-center gap-2" role="status">
    <span class="<?= e(class_list(['animate-spin rounded-full border-2 border-current border-r-transparent', $size])) ?>" aria-hidden="true"></span>
    <span class="sr-only"><?= e($label) ?></span>
</span>
