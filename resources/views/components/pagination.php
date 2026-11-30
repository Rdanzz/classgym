<?php

$page = (int) ($page ?? 1);
$lastPage = (int) ($lastPage ?? 1);
$url = $url ?? static fn (int $target): string => '?page=' . $target;

if ($lastPage <= 1) {
    return;
}

$window = array_values(array_unique(array_filter(
    [1, $page - 1, $page, $page + 1, $lastPage],
    static fn (int $candidate): bool => $candidate >= 1 && $candidate <= $lastPage,
)));
sort($window);

$linkBase = 'inline-flex h-9 min-w-9 items-center justify-center rounded-control px-3 text-sm font-medium transition';
?>
<nav class="flex flex-wrap items-center justify-between gap-3" aria-label="<?= e(__('ui.pagination.label')) ?>">
    <p class="text-sm text-stone-500"><?= e(__('ui.pagination.summary', ['page' => $page, 'last' => $lastPage])) ?></p>
    <ul class="flex items-center gap-1">
        <li>
            <?php if ($page > 1): ?>
            <a href="<?= e($url($page - 1)) ?>" class="<?= e($linkBase . ' text-stone-700 hover:bg-stone-100') ?>" rel="prev">
                <?= icon('chevron-left', 'size-4') ?><span class="sr-only"><?= e(__('ui.pagination.previous')) ?></span>
            </a>
            <?php endif ?>
        </li>
        <?php $previous = 0; foreach ($window as $number): ?>
        <?php if ($number - $previous > 1): ?>
        <li class="px-1 text-stone-400" aria-hidden="true">...</li>
        <?php endif ?>
        <li>
            <?php if ($number === $page): ?>
            <span class="<?= e($linkBase . ' bg-ink-950 text-white') ?>" aria-current="page"><?= e((string) $number) ?></span>
            <?php else: ?>
            <a href="<?= e($url($number)) ?>" class="<?= e($linkBase . ' text-stone-700 hover:bg-stone-100') ?>"><?= e((string) $number) ?></a>
            <?php endif ?>
        </li>
        <?php $previous = $number; endforeach ?>
        <li>
            <?php if ($page < $lastPage): ?>
            <a href="<?= e($url($page + 1)) ?>" class="<?= e($linkBase . ' text-stone-700 hover:bg-stone-100') ?>" rel="next">
                <span class="sr-only"><?= e(__('ui.pagination.next')) ?></span><?= icon('chevron-right', 'size-4') ?>
            </a>
            <?php endif ?>
        </li>
    </ul>
</nav>
