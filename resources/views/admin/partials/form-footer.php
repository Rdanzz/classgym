<div class="flex flex-wrap items-center justify-end gap-2 border-t border-line pt-6">
    <?= $this->component('button', ['label' => __('admin.common.cancel'), 'href' => $cancelUrl ?? route('admin.dashboard'), 'variant' => 'ghost']) ?>
    <?= $this->component('button', ['label' => __('admin.common.save'), 'type' => 'submit', 'icon' => 'check', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
</div>
