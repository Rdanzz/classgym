<?php $this->layout('layouts/public', ['title' => __('public.instructors.title'), 'description' => __('public.instructors.description')]) ?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.instructors.eyebrow'), 'heading' => __('public.instructors.title'), 'lead' => __('public.instructors.description')]) ?>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
    <?php if ($instructors === []): ?>
    <div class="rounded-card border border-dashed border-white/10 px-6 py-16 text-center">
        <p class="font-display text-lg font-bold text-white"><?= e(__('public.instructors.empty_title')) ?></p>
        <p class="mt-1 text-sm text-ink-400"><?= e(__('public.instructors.empty_description')) ?></p>
    </div>
    <?php else: ?>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($instructors as $instructor): ?>
        <article class="flex flex-col overflow-hidden rounded-card border border-white/8 bg-ink-900">
            <?= $this->component('instructor-card', ['name' => $instructor['name'], 'specialization' => $instructor['specialization'], 'photoUrl' => media_url($instructor['photo_path'])]) ?>
            <div class="flex flex-1 flex-col gap-4 p-5">
                <?php if ($instructor['bio'] !== null): ?>
                <p class="text-sm leading-relaxed text-ink-400"><?= e($instructor['bio']) ?></p>
                <?php endif ?>
                <?php if ($instructor['class_names'] !== null): ?>
                <div class="mt-auto">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-ink-500"><?= e(__('public.instructors.teaches')) ?></p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <?php foreach (explode('|', (string) $instructor['class_names']) as $className): ?>
                        <?= $this->component('badge', ['label' => $className, 'tone' => 'dark', 'dot' => false]) ?>
                        <?php endforeach ?>
                    </div>
                </div>
                <?php endif ?>
            </div>
        </article>
        <?php endforeach ?>
    </div>
    <?php endif ?>
</section>
<?php $this->end() ?>
