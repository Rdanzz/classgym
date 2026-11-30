<?php
$this->layout('layouts/member', ['title' => __('payments.checkout.title')]);
$selectedBank = (string) old('bank_account_id', count($bankAccounts) === 1 ? (string) $bankAccounts[0]['id'] : '');
$bankErrors = errors('bank_account_id');
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('payments.checkout.title'),
    'description' => __('payments.checkout.subtitle'),
    'actions' => $this->component('button', ['label' => __('payments.checkout.back'), 'href' => route('member.memberships') . '#' . $plan['category_slug'], 'variant' => 'ghost', 'icon' => 'arrow-left']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php $this->startComponent('form', ['action' => route('member.checkout.store', ['planId' => $plan['id']]), 'class' => 'grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]', 'attributes' => ['data-confirm' => __('payments.checkout.confirm')]]) ?>
    <?php $this->startComponent('card', ['title' => __('payments.checkout.bank_title'), 'description' => __('payments.checkout.bank_description')]) ?>
        <?php if ($bankAccounts === []): ?>
        <?= $this->component('alert', ['tone' => 'warning', 'message' => __('payments.checkout.no_bank')]) ?>
        <?php else: ?>
        <fieldset class="space-y-3" <?= $bankErrors !== [] ? 'aria-describedby="bank_account_id-error"' : '' ?>>
            <legend class="sr-only"><?= e(__('payments.fields.bank_account')) ?></legend>
            <?php foreach ($bankAccounts as $bank): ?>
            <label class="flex cursor-pointer items-center gap-4 rounded-card border border-line bg-white p-4 transition hover:border-coral-300 has-[:checked]:border-coral-500 has-[:checked]:bg-coral-50/50 has-[:checked]:ring-4 has-[:checked]:ring-coral-500/10">
                <input type="radio" name="bank_account_id" value="<?= e((string) $bank['id']) ?>" class="size-4 accent-coral-600" <?= $selectedBank === (string) $bank['id'] ? 'checked' : '' ?> required>
                <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-stone-100 text-stone-600"><?= icon('landmark', 'size-5') ?></span>
                <span class="min-w-0">
                    <span class="block font-semibold text-stone-900"><?= e($bank['bank_name']) ?></span>
                    <span class="block font-mono text-sm tabular-nums text-stone-700"><?= e($bank['account_number']) ?></span>
                    <span class="block text-xs text-stone-500"><?= e(__('payments.detail.account_holder', ['name' => $bank['account_holder']])) ?></span>
                </span>
            </label>
            <?php endforeach ?>
            <?php foreach ($bankErrors as $message): ?>
            <p id="bank_account_id-error" class="text-sm text-red-700"><?= e($message) ?></p>
            <?php endforeach ?>
        </fieldset>
        <?php endif ?>
    <?= $this->endComponent() ?>

    <aside class="space-y-4">
        <?php $this->startComponent('card', ['title' => __('payments.detail.summary')]) ?>
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.checkout.plan')) ?></dt><dd class="font-medium text-stone-900"><?= e($plan['category_name']) ?></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-stone-500"><?= e(__('payments.checkout.duration')) ?></dt><dd class="font-medium text-stone-900"><?= e(__('ui.pricing.months', ['count' => (int) $plan['duration_months']])) ?></dd></div>
                <div class="flex items-baseline justify-between gap-4 border-t border-line pt-3"><dt class="text-stone-500"><?= e(__('payments.checkout.total')) ?></dt><dd class="font-display text-xl font-bold tabular-nums text-stone-900"><?= e(format_rupiah($plan['price'])) ?></dd></div>
            </dl>
            <ul class="mt-5 space-y-2 border-t border-line pt-4 text-xs text-stone-500">
                <?php foreach ([0, 1, 2] as $index): ?>
                <li class="flex gap-2"><span class="mt-0.5 shrink-0 text-coral-600"><?= icon('circle-check', 'size-3.5') ?></span><?= e(__('payments.checkout.notes.' . $index)) ?></li>
                <?php endforeach ?>
            </ul>
            <div class="mt-5">
                <?= $this->component('button', ['label' => __('payments.checkout.submit'), 'type' => 'submit', 'full' => true, 'iconRight' => 'arrow-right', 'attributes' => array_filter(['data-loading' => __('ui.loading'), 'disabled' => $bankAccounts === [] ? 'disabled' : null])]) ?>
            </div>
        <?= $this->endComponent() ?>
    </aside>
<?= $this->endComponent() ?>
<?php $this->end() ?>
