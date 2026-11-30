<?php $this->layout('layouts/admin', [
    'title' => __('ui.admin_nav.dashboard'),
    'breadcrumbs' => [['label' => __('ui.admin_nav.admin_panel')], ['label' => __('ui.admin_nav.dashboard')]],
]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('ui.admin_nav.dashboard'),
    'description' => __('admin.dashboard.subtitle', ['name' => $userName]),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?= $this->component('empty-state', [
    'icon' => 'layout-dashboard',
    'title' => __('admin.dashboard.empty_title'),
    'description' => __('admin.dashboard.empty_description'),
]) ?>
<?php $this->end() ?>
