<?php $this->layout('layouts/member', ['title' => __('profile.complete.title')]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'eyebrow' => __('profile.title'),
    'title' => __('profile.complete.title'),
    'description' => __('profile.complete.subtitle'),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="max-w-3xl">
    <?php $this->startComponent('card') ?>
        <?php $this->startComponent('form', ['action' => route('member.profile.complete.store'), 'class' => 'space-y-6']) ?>
            <?= $this->insert('member/partials/checkout-fields', ['profile' => $profile, 'required' => true]) ?>
            <div class="flex justify-end border-t border-line pt-6">
                <?= $this->component('button', ['label' => __('profile.complete.submit'), 'type' => 'submit', 'iconRight' => 'arrow-right', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
            </div>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>
</div>
<?php $this->end() ?>
