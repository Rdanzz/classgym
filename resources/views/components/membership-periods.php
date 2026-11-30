<?php

$periods = $periods ?? [];
$today = $today ?? now()->format('Y-m-d');
$showInvoice = $showInvoice ?? false;
$title = $title ?? __('payments.periods.title');
$description = $description ?? __('payments.periods.description');
?>
<?php $this->startComponent('card', ['title' => $title, 'description' => $description, 'padding' => false]) ?>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-line text-sm">
            <thead class="bg-stone-50/80">
                <tr>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-500"><?= e(__('payments.periods.number')) ?></th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-500"><?= e(__('payments.periods.range')) ?></th>
                    <?php if ($showInvoice): ?>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-500"><?= e(__('memberships.admin.invoice')) ?></th>
                    <?php endif ?>
                    <th scope="col" class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-stone-500"><?= e(__('payments.periods.amount')) ?></th>
                    <th scope="col" class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-stone-500"><?= e(__('admin.common.status')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-stone-700">
                <?php foreach ($periods as $index => $period): ?>
                <?php
                $state = match (true) {
                    $period['ends_on'] < $today => ['label' => __('memberships.card.past'), 'tone' => 'neutral'],
                    $period['starts_on'] > $today => ['label' => __('memberships.card.upcoming'), 'tone' => 'info'],
                    default => ['label' => __('memberships.card.current'), 'tone' => 'success'],
                };
                ?>
                <tr>
                    <td class="whitespace-nowrap px-5 py-3 font-medium text-stone-900"><?= e((string) ($showInvoice ? $index + 1 : (int) $period['period_number'])) ?></td>
                    <td class="whitespace-nowrap px-5 py-3"><?= e(format_with_pattern($period['starts_on'], 'd MMM yyyy')) ?> - <?= e(format_with_pattern($period['ends_on'], 'd MMM yyyy')) ?></td>
                    <?php if ($showInvoice): ?>
                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs"><?= e($period['invoice_number'] ?? '') ?></td>
                    <?php endif ?>
                    <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums"><?= e(format_rupiah($period['amount'])) ?></td>
                    <td class="px-5 py-3"><?= $this->component('badge', ['label' => $state['label'], 'tone' => $state['tone']]) ?></td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?= $this->endComponent() ?>
