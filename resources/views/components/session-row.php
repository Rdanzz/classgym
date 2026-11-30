<?php

$className = $className ?? '';
$category = $category ?? '';
$instructor = $instructor ?? '';
$startsAt = $startsAt ?? null;
$endsAt = $endsAt ?? null;
$capacity = (int) ($capacity ?? 0);
$registered = (int) ($registered ?? 0);
$womenOnly = $womenOnly ?? false;
$action = $action ?? null;
$unavailableReason = $unavailableReason ?? null;
$theme = $theme ?? 'light';

$remaining = max(0, $capacity - $registered);
$isFull = $remaining === 0;
$fillPercent = $capacity > 0 ? (int) round(min(100, $registered / $capacity * 100)) : 0;
$isDark = $theme === 'dark';
?>
<div class="<?= e(class_list([
    'grid grid-cols-[auto_1fr] items-center gap-x-4 gap-y-3 rounded-card border p-4 sm:grid-cols-[auto_1fr_auto] sm:p-5',
    'border-white/8 bg-ink-900' => $isDark,
    'border-line bg-white shadow-card' => !$isDark,
])) ?>">
    <div class="<?= e(class_list([
        'flex w-16 flex-col items-center rounded-control py-2 text-center',
        'bg-white/5' => $isDark,
        'bg-stone-100' => !$isDark,
    ])) ?>">
        <span class="<?= e(class_list(['font-display text-lg font-bold tabular-nums', 'text-white' => $isDark, 'text-stone-900' => !$isDark])) ?>"><?= e(format_time($startsAt)) ?></span>
        <span class="<?= e(class_list(['text-xs tabular-nums', 'text-ink-400' => $isDark, 'text-stone-500' => !$isDark])) ?>"><?= e(format_time($endsAt)) ?></span>
    </div>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2">
            <p class="<?= e(class_list(['font-semibold', 'text-white' => $isDark, 'text-stone-900' => !$isDark])) ?>"><?= e($className) ?></p>
            <?php if ($womenOnly): ?>
            <?= $this->component('badge', ['label' => __('ui.class.women_only'), 'tone' => 'coral', 'icon' => 'venus']) ?>
            <?php endif ?>
        </div>
        <p class="<?= e(class_list(['mt-0.5 text-sm', 'text-ink-400' => $isDark, 'text-stone-500' => !$isDark])) ?>">
            <?= e($category) ?> &middot; <?= e(__('ui.class.with_instructor', ['name' => $instructor])) ?>
        </p>
        <div class="mt-2.5 flex items-center gap-3">
            <div class="<?= e(class_list(['h-1.5 w-28 overflow-hidden rounded-full', 'bg-white/10' => $isDark, 'bg-stone-200' => !$isDark])) ?>">
                <progress class="sr-only" max="<?= e((string) $capacity) ?>" value="<?= e((string) $registered) ?>"></progress>
                <div class="<?= e(class_list([
                    'h-full rounded-full',
                    'bg-coral-500' => !$isFull,
                    'bg-stone-400' => $isFull,
                    'w-0' => $fillPercent === 0,
                    'w-1/4' => $fillPercent > 0 && $fillPercent <= 25,
                    'w-1/2' => $fillPercent > 25 && $fillPercent <= 50,
                    'w-3/4' => $fillPercent > 50 && $fillPercent < 100,
                    'w-full' => $fillPercent >= 100,
                ])) ?>"></div>
            </div>
            <span class="<?= e(class_list([
                'text-xs font-medium',
                'text-coral-700' => !$isFull && !$isDark,
                'text-coral-300' => !$isFull && $isDark,
                'text-stone-500' => $isFull,
            ])) ?>">
                <?= e($isFull ? __('ui.class.full') : __('ui.class.slots_left', ['count' => $remaining])) ?>
            </span>
        </div>
    </div>
    <div class="col-span-2 sm:col-span-1 sm:justify-self-end">
        <?php if ($action !== null): ?>
        <?= $action ?>
        <?php elseif ($unavailableReason !== null): ?>
        <span class="<?= e(class_list(['inline-flex items-center gap-1.5 text-sm', 'text-ink-400' => $isDark, 'text-stone-500' => !$isDark])) ?>">
            <?= icon('lock', 'size-4') ?><?= e($unavailableReason) ?>
        </span>
        <?php endif ?>
    </div>
</div>
