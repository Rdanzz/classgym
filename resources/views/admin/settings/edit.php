<?php
$this->layout('layouts/admin', ['title' => __('admin.settings.title'), 'breadcrumbs' => $breadcrumbs]);
$field = static fn (string $key): string => str_replace('.', '_', $key);
$value = static fn (string $key): ?string => old(str_replace('.', '_', $key), $settings[$key] ?? null);
$sections = [
    'identity' => [['gym.name', 'input', true], ['gym.tagline', 'input', false], ['gym.description', 'textarea', false], ['gym.vision', 'textarea', false], ['gym.mission', 'textarea', false]],
    'hero' => [['hero.title', 'input', false], ['hero.subtitle', 'textarea', false]],
    'about' => [['about.content', 'textarea', false], ['about.facilities', 'textarea', false]],
    'contact' => [['contact.address', 'textarea', false], ['contact.phone', 'tel', false], ['contact.whatsapp', 'tel', false], ['contact.email', 'email', false], ['contact.maps_embed_url', 'url', false]],
    'hours' => [['hours.weekdays', 'input', false], ['hours.weekend', 'input', false]],
    'social' => [['social.instagram', 'url', false], ['social.tiktok', 'url', false], ['social.facebook', 'url', false]],
];
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('admin.settings.title'), 'description' => __('admin.settings.description')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php $this->startComponent('form', ['action' => route('admin.settings.update'), 'upload' => true, 'class' => 'max-w-4xl space-y-6']) ?>
    <?php foreach ($sections as $section => $fields): ?>
    <?php $this->startComponent('card', ['title' => __('admin.settings.sections.' . $section)]) ?>
        <div class="grid gap-5 sm:grid-cols-2">
            <?php foreach ($fields as [$key, $type, $required]): ?>
            <div class="<?= e($type === 'textarea' || $type === 'url' ? 'sm:col-span-2' : '') ?>">
                <?php if ($type === 'textarea'): ?>
                <?= $this->component('textarea', ['name' => $field($key), 'label' => __('admin.settings.fields.' . $field($key)), 'required' => $required, 'rows' => 3, 'value' => $value($key)]) ?>
                <?php else: ?>
                <?= $this->component('input', ['name' => $field($key), 'type' => $type === 'input' ? 'text' : $type, 'label' => __('admin.settings.fields.' . $field($key)), 'required' => $required, 'value' => $value($key)]) ?>
                <?php endif ?>
            </div>
            <?php endforeach ?>
            <?php if ($section === 'identity'): ?>
            <div class="sm:col-span-2">
                <?= $this->insert('admin/partials/image-field', [
                    'name' => 'logo',
                    'removeName' => 'remove_logo',
                    'label' => __('admin.settings.logo'),
                    'hint' => __('admin.settings.logo_hint'),
                    'removeLabel' => __('admin.settings.remove_logo'),
                    'accept' => '.png,.webp',
                    'currentPath' => $settings['gym.logo_path'] ?? null,
                ]) ?>
            </div>
            <?php endif ?>
        </div>
    <?= $this->endComponent() ?>
    <?php if ($section === 'identity'): ?>
    <?php $this->startComponent('card', ['title' => __('admin.settings.sections.branch')]) ?>
        <div class="grid gap-5 sm:grid-cols-2">
            <?= $this->component('input', ['name' => 'branch_name', 'label' => __('admin.settings.fields.branch_name'), 'required' => true, 'value' => old('branch_name', $branch['name'] ?? null)]) ?>
            <?= $this->component('input', ['name' => 'branch_phone', 'type' => 'tel', 'label' => __('admin.settings.fields.branch_phone'), 'value' => old('branch_phone', $branch['phone'] ?? null)]) ?>
            <div class="sm:col-span-2">
                <?= $this->component('textarea', ['name' => 'branch_address', 'label' => __('admin.settings.fields.branch_address'), 'required' => true, 'rows' => 2, 'value' => old('branch_address', $branch['address'] ?? null)]) ?>
            </div>
        </div>
    <?= $this->endComponent() ?>
    <?php endif ?>
    <?php endforeach ?>

    <div class="sticky bottom-0 -mx-4 border-t border-line bg-surface/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-card sm:border sm:px-6">
        <div class="flex justify-end">
            <?= $this->component('button', ['label' => __('admin.common.save'), 'type' => 'submit', 'icon' => 'check', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
        </div>
    </div>
<?= $this->endComponent() ?>
<?php $this->end() ?>
