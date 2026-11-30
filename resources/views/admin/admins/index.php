<?php $this->layout('layouts/admin', ['title' => __('admin.admins.title'), 'breadcrumbs' => $breadcrumbs]) ?>

<?php $this->start('header') ?>
<?= $this->component('page-header', [
    'title' => __('admin.admins.title'),
    'description' => __('admin.admins.description'),
    'actions' => $this->component('button', ['label' => __('admin.admins.create'), 'href' => route('admin.admins.create'), 'icon' => 'user-plus']),
]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php $this->startComponent('table', [
    'columns' => [
        ['label' => __('admin.fields.name')],
        ['label' => __('admin.fields.last_login')],
        ['label' => __('admin.common.status')],
        ['label' => __('admin.common.actions'), 'align' => 'right'],
    ],
]) ?>
    <?php foreach ($admins as $admin): ?>
    <?php $isSelf = (int) $admin['id'] === $currentAdminId; $isActive = (int) $admin['is_active'] === 1; ?>
    <tr>
        <td>
            <div class="flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-full bg-ink-950 font-display text-sm font-bold text-white"><?= e(mb_strtoupper(mb_substr((string) $admin['name'], 0, 1))) ?></span>
                <div>
                    <p class="font-medium text-stone-900"><?= e($admin['name']) ?><?php if ($isSelf): ?> <span class="ml-1 text-xs font-normal text-coral-700">(<?= e(__('admin.admins.you')) ?>)</span><?php endif ?></p>
                    <p class="text-xs text-stone-500"><?= e($admin['email']) ?></p>
                </div>
            </div>
        </td>
        <td class="whitespace-nowrap text-stone-500"><?= e($admin['last_login_at'] !== null ? format_datetime($admin['last_login_at']) : __('admin.admins.never')) ?></td>
        <td>
            <?= $this->insert('admin/partials/status-badge', ['isActive' => $isActive]) ?>
            <?php if (!$isActive && $admin['deactivation_reason'] !== null): ?>
            <p class="mt-1 max-w-xs text-xs text-stone-500"><?= e($admin['deactivation_reason']) ?></p>
            <?php endif ?>
        </td>
        <td>
            <div class="flex items-center justify-end gap-2">
                <?php if (!$isSelf): ?>
                <?= $this->component('button', ['label' => __('admin.admins.reset_action'), 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'key-round', 'attributes' => ['data-modal-open' => 'reset-admin-' . $admin['id']]]) ?>
                <?php if ($isActive): ?>
                <?= $this->component('button', ['label' => __('admin.common.deactivate'), 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'user-x', 'attributes' => ['data-modal-open' => 'deactivate-admin-' . $admin['id']]]) ?>
                <?php else: ?>
                <form method="post" action="<?= e(route('admin.admins.activate', ['id' => $admin['id']])) ?>">
                    <?= csrf_field() ?>
                    <?= $this->component('button', ['label' => __('admin.common.activate'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'user-check']) ?>
                </form>
                <?php endif ?>
                <?php endif ?>
            </div>
        </td>
    </tr>
    <?php endforeach ?>
<?= $this->endComponent() ?>

<?php foreach ($admins as $admin): ?>
<?php if ((int) $admin['id'] === $currentAdminId) { continue; } ?>
<?php $this->startComponent('modal', ['id' => 'deactivate-admin-' . $admin['id'], 'title' => __('admin.admins.deactivate_title'), 'description' => __('admin.admins.deactivate_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.admins.deactivate', ['id' => $admin['id']]), 'class' => 'space-y-5']) ?>
        <p class="text-sm font-medium text-stone-900"><?= e($admin['name']) ?> &middot; <span class="font-normal text-stone-500"><?= e($admin['email']) ?></span></p>
        <?= $this->component('textarea', ['name' => 'reason', 'id' => 'reason-' . $admin['id'], 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('admin.common.deactivate'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'user-x']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php $this->startComponent('modal', ['id' => 'reset-admin-' . $admin['id'], 'title' => __('admin.admins.reset_title'), 'description' => __('admin.admins.reset_description')]) ?>
    <?php $this->startComponent('form', ['action' => route('admin.admins.reset-password', ['id' => $admin['id']]), 'class' => 'space-y-5']) ?>
        <p class="text-sm font-medium text-stone-900"><?= e($admin['name']) ?> &middot; <span class="font-normal text-stone-500"><?= e($admin['email']) ?></span></p>
        <?= $this->component('input', ['name' => 'password', 'id' => 'password-' . $admin['id'], 'type' => 'password', 'label' => __('admin.fields.password'), 'required' => true, 'hint' => __('admin.admins.password_hint'), 'attributes' => ['autocomplete' => 'new-password', 'minlength' => '12']]) ?>
        <?= $this->component('input', ['name' => 'password_confirmation', 'id' => 'password-confirmation-' . $admin['id'], 'type' => 'password', 'label' => __('admin.fields.password_confirmation'), 'required' => true, 'attributes' => ['autocomplete' => 'new-password']]) ?>
        <div class="flex justify-end gap-2">
            <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
            <?= $this->component('button', ['label' => __('admin.admins.reset_action'), 'type' => 'submit', 'icon' => 'key-round']) ?>
        </div>
    <?= $this->endComponent() ?>
<?= $this->endComponent() ?>
<?php endforeach ?>
<?php $this->end() ?>
