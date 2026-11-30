<?php

$tone = $tone ?? 'info';
$title = $title ?? null;
$message = $message ?? '';
$dismissible = $dismissible ?? false;

$tones = [
    'success' => ['classes' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'iconClass' => 'text-emerald-600', 'icon' => 'circle-check'],
    'error' => ['classes' => 'border-red-200 bg-red-50 text-red-900', 'iconClass' => 'text-red-600', 'icon' => 'circle-alert'],
    'warning' => ['classes' => 'border-amber-200 bg-amber-50 text-amber-900', 'iconClass' => 'text-amber-600', 'icon' => 'triangle-alert'],
    'info' => ['classes' => 'border-sky-200 bg-sky-50 text-sky-900', 'iconClass' => 'text-sky-600', 'icon' => 'info'],
];

$selectedTone = $tones[$tone] ?? $tones['info'];
$toneClasses = $selectedTone['classes'];
$iconClass = $selectedTone['iconClass'];
$iconName = $selectedTone['icon'];
?>
<div class="<?= e(class_list(['flex animate-fade-in items-start gap-3 rounded-card border px-4 py-3.5 text-sm', $toneClasses])) ?>"
     role="<?= $tone === 'error' ? 'alert' : 'status' ?>" data-alert>
    <span class="<?= e(class_list(['mt-px shrink-0', $iconClass])) ?>"><?= icon($iconName, 'size-5') ?></span>
    <div class="min-w-0 flex-1">
        <?php if ($title !== null): ?>
        <p class="font-semibold"><?= e($title) ?></p>
        <?php endif ?>
        <p class="<?= $title !== null ? 'mt-0.5 opacity-90' : '' ?>"><?= e($message) ?></p>
    </div>
    <?php if ($dismissible): ?>
    <button type="button" class="-m-1 shrink-0 rounded-md p-1 opacity-60 transition hover:opacity-100" data-alert-dismiss aria-label="<?= e(__('ui.dismiss')) ?>">
        <?= icon('x', 'size-4') ?>
    </button>
    <?php endif ?>
</div>
