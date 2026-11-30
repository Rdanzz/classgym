<?php

$columns = $columns ?? [];
$isEmpty = $empty ?? false;
$emptyTitle = $emptyTitle ?? __('ui.empty.title');
$emptyDescription = $emptyDescription ?? __('ui.empty.description');
$emptyIcon = $emptyIcon ?? 'inbox';
$caption = $caption ?? null;

$alignments = ['left' => 'text-left', 'right' => 'text-right', 'center' => 'text-center'];
?>
<div class="overflow-hidden rounded-card border border-line bg-white shadow-card">
    <?php if ($isEmpty): ?>
    <?= $this->component('empty-state', ['icon' => $emptyIcon, 'title' => $emptyTitle, 'description' => $emptyDescription, 'bordered' => false]) ?>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-line text-sm">
            <?php if ($caption !== null): ?>
            <caption class="sr-only"><?= e($caption) ?></caption>
            <?php endif ?>
            <thead class="bg-stone-50/80">
                <tr>
                    <?php foreach ($columns as $column): ?>
                    <th scope="col" class="<?= e(class_list([
                        'whitespace-nowrap px-5 py-3 text-xs font-semibold uppercase tracking-wide text-stone-500',
                        $alignments[$column['align'] ?? 'left'] ?? 'text-left',
                    ])) ?>"><?= e($column['label'] ?? '') ?></th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-stone-700 [&_td]:px-5 [&_td]:py-3.5 [&_tr:hover]:bg-stone-50/60">
                <?= $slot ?? '' ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
</div>
