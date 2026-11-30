<?php

$routePrefix = $routePrefix ?? '';
$id = (int) ($id ?? 0);
$isActive = (bool) ($isActive ?? true);
$buttonBase = 'inline-flex size-8 items-center justify-center rounded-control transition';
?>
<div class="flex items-center justify-end gap-1">
    <a href="<?= e(route($routePrefix . '.edit', ['id' => $id])) ?>" class="<?= e($buttonBase . ' text-stone-500 hover:bg-stone-100 hover:text-stone-900') ?>" title="<?= e(__('admin.common.edit')) ?>">
        <?= icon('pencil', 'size-4') ?><span class="sr-only"><?= e(__('admin.common.edit')) ?></span>
    </a>
    <form method="post" action="<?= e(route($routePrefix . '.toggle', ['id' => $id])) ?>" data-confirm="<?= e(__('admin.common.confirm_toggle')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="<?= e($buttonBase . ' text-stone-500 hover:bg-stone-100 hover:text-stone-900') ?>" title="<?= e(__($isActive ? 'admin.common.deactivate' : 'admin.common.activate')) ?>">
            <?= $isActive ? icon('eye-off', 'size-4') : icon('eye', 'size-4') ?><span class="sr-only"><?= e(__($isActive ? 'admin.common.deactivate' : 'admin.common.activate')) ?></span>
        </button>
    </form>
    <form method="post" action="<?= e(route($routePrefix . '.destroy', ['id' => $id])) ?>" data-confirm="<?= e(__('admin.common.confirm_delete')) ?>" data-confirm-tone="danger">
        <?= csrf_field() ?>
        <button type="submit" class="<?= e($buttonBase . ' text-red-600 hover:bg-red-50 hover:text-red-700') ?>" title="<?= e(__('admin.common.delete')) ?>">
            <?= icon('trash-2', 'size-4') ?><span class="sr-only"><?= e(__('admin.common.delete')) ?></span>
        </button>
    </form>
</div>
