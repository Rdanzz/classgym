<?php

$items = $items ?? [];
$lastIndex = array_key_last($items);
?>
<nav aria-label="<?= e(__('ui.breadcrumb')) ?>">
    <ol class="flex flex-wrap items-center gap-1.5 text-sm text-stone-500">
        <?php foreach ($items as $index => $item): ?>
        <li class="flex items-center gap-1.5">
            <?php if ($index === $lastIndex || empty($item['href'])): ?>
            <span class="font-medium text-stone-800" <?= $index === $lastIndex ? 'aria-current="page"' : '' ?>><?= e($item['label'] ?? '') ?></span>
            <?php else: ?>
            <a href="<?= e($item['href']) ?>" class="transition hover:text-coral-700"><?= e($item['label'] ?? '') ?></a>
            <?php endif ?>
            <?php if ($index !== $lastIndex): ?>
            <?= icon('chevron-right', 'size-3.5 text-stone-400') ?>
            <?php endif ?>
        </li>
        <?php endforeach ?>
    </ol>
</nav>
