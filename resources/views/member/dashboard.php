<?php $this->layout('layouts/member', ['title' => __('ui.nav.dashboard')]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('member.dashboard.greeting', ['name' => explode(' ', $userName)[0]]),
    'description' => __('member.dashboard.subtitle'),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?= $this->component('empty-state', [
    'icon' => 'dumbbell',
    'title' => __('member.dashboard.empty_title'),
    'description' => __('member.dashboard.empty_description'),
]) ?>
<?php $this->end() ?>
