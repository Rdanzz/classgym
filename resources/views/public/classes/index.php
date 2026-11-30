<?php $this->layout('layouts/public', ['title' => __('public.classes.title'), 'description' => __('public.classes.description')]) ?>

<?php $this->start('content') ?>
<?= $this->insert('public/partials/page-hero', ['eyebrow' => __('public.classes.eyebrow'), 'heading' => __('public.classes.title'), 'lead' => __('public.classes.description')]) ?>

<section class="mx-auto max-w-7xl px-5 py-14 sm:px-8">
    <nav class="scrollbar-none -mx-5 flex gap-2 overflow-x-auto px-5 pb-2 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="<?= e(__('admin.fields.category')) ?>">
        <?php $chip = 'whitespace-nowrap rounded-full border px-4 py-2 text-sm font-medium transition'; ?>
        <a href="<?= e(route('classes.index')) ?>" class="<?= e(class_list([$chip, 'border-coral-500 bg-coral-500/15 text-white' => $selectedCategory === null, 'border-white/10 text-ink-300 hover:border-white/25 hover:text-white' => $selectedCategory !== null])) ?>" <?= $selectedCategory === null ? 'aria-current="page"' : '' ?>><?= e(__('public.classes.all')) ?></a>
        <?php foreach ($categories as $category): ?>
        <?php $isSelected = $selectedCategory !== null && $selectedCategory['slug'] === $category['slug']; ?>
        <a href="<?= e(route('classes.index', ['category' => $category['slug']])) ?>" class="<?= e(class_list([$chip, 'border-coral-500 bg-coral-500/15 text-white' => $isSelected, 'border-white/10 text-ink-300 hover:border-white/25 hover:text-white' => !$isSelected])) ?>" <?= $isSelected ? 'aria-current="page"' : '' ?>><?= e($category['name']) ?></a>
        <?php endforeach ?>
    </nav>

    <?php if ($selectedCategory !== null && $selectedCategory['description'] !== null): ?>
    <p class="mt-6 max-w-2xl text-ink-400"><?= e($selectedCategory['description']) ?></p>
    <?php endif ?>

    <div class="mt-10">
        <?php if ($paginator['data'] === []): ?>
        <div class="rounded-card border border-dashed border-white/10 px-6 py-16 text-center">
            <p class="font-display text-lg font-bold text-white"><?= e(__('public.classes.empty_title')) ?></p>
            <p class="mt-1 text-sm text-ink-400"><?= e(__('public.classes.empty_description')) ?></p>
        </div>
        <?php else: ?>
        <?= $this->insert('public/partials/class-grid', ['classes' => $paginator['data']]) ?>
        <?php endif ?>
    </div>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <div class="mt-10 rounded-card bg-white p-4">
        <?= $this->component('pagination', [
            'page' => (int) $paginator['page'],
            'lastPage' => (int) $paginator['last_page'],
            'url' => static fn (int $page): string => route('classes.index', array_filter(['category' => $selectedCategory['slug'] ?? null, 'page' => $page])),
        ]) ?>
    </div>
    <?php endif ?>
</section>
<?php $this->end() ?>
