<?php

$type = $type ?? 'bar';
$labels = $labels ?? [];
$datasets = $datasets ?? [];
$format = $format ?? 'number';
$horizontal = $horizontal ?? false;
$label = $label ?? '';
$isEmpty = $datasets === [] || array_sum(array_map(static fn (array $dataset): float => (float) array_sum($dataset['data']), $datasets)) === 0.0;
$spec = ['type' => $type, 'labels' => array_values($labels), 'datasets' => $datasets, 'format' => $format, 'horizontal' => $horizontal];
?>
<?php if ($isEmpty): ?>
<div class="flex h-64 flex-col items-center justify-center gap-2 rounded-control border border-dashed border-line text-center text-sm text-stone-500">
    <?= icon('chart-column', 'size-6 text-stone-300') ?>
    <?= e(__('reports.no_data')) ?>
</div>
<?php else: ?>
<div class="relative h-72" data-chart-wrapper>
    <canvas data-chart="<?= e(json_encode($spec, JSON_UNESCAPED_UNICODE)) ?>" role="img" aria-label="<?= e($label) ?>"></canvas>
</div>
<?php endif ?>
