<?= $this->component('badge', [
    'label' => __(($isActive ?? false) ? 'admin.common.active' : 'admin.common.inactive'),
    'tone' => ($isActive ?? false) ? 'success' : 'neutral',
]) ?>
