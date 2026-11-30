<?php

$for = $for ?? '';
$required = $required ?? false;
?>
<label for="<?= e($for) ?>" class="flex items-center justify-between gap-2 text-sm font-medium text-stone-800">
    <span><?= e($label ?? '') ?><?php if ($required): ?> <span class="text-coral-700" aria-hidden="true">*</span><?php endif ?></span>
    <?php if (!$required && ($showOptional ?? false)): ?>
    <span class="text-xs font-normal text-stone-500"><?= e(__('ui.optional')) ?></span>
    <?php endif ?>
</label>
