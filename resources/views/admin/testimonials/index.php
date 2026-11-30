<?php
use App\Enums\TestimonialStatus;

$this->layout('layouts/admin', ['title' => __('testimonials.admin.title'), 'breadcrumbs' => $breadcrumbs]);
$filterQuery = static fn (array $overrides): array => array_filter(array_merge(['status' => $filters['status'], 'featured' => $filters['featured'] ? '1' : null, 'q' => $filters['q']], $overrides), static fn ($value): bool => $value !== null);
$inputClass = 'block h-10 w-full rounded-control border border-line bg-white px-3 text-sm text-stone-900 focus:border-coral-500 focus:outline-none focus:ring-4 focus:ring-coral-500/15';
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('testimonials.admin.title'), 'description' => __('testimonials.admin.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <form method="get" action="<?= e(route('admin.testimonials.index')) ?>" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4 shadow-card md:flex-row md:items-center">
        <div class="flex-1">
            <label for="filter-q" class="sr-only"><?= e(__('admin.common.search')) ?></label>
            <input id="filter-q" type="search" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(__('testimonials.admin.search_placeholder')) ?>" class="<?= e($inputClass) ?>">
        </div>
        <div class="md:w-48">
            <label for="filter-status" class="sr-only"><?= e(__('admin.common.status')) ?></label>
            <select id="filter-status" name="status" class="<?= e($inputClass) ?>">
                <option value=""><?= e(__('testimonials.admin.all_statuses')) ?></option>
                <?php foreach (TestimonialStatus::cases() as $case): ?>
                <option value="<?= e($case->value) ?>" <?= $filters['status'] === $case->value ? 'selected' : '' ?>><?= e($case->label()) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-700">
            <input type="checkbox" name="featured" value="1" class="size-4 accent-coral-600" <?= $filters['featured'] ? 'checked' : '' ?>>
            <?= e(__('testimonials.admin.featured_only')) ?>
        </label>
        <div class="flex gap-2">
            <?= $this->component('button', ['label' => __('admin.common.filter'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'list-filter']) ?>
            <?= $this->component('button', ['label' => __('admin.common.reset'), 'href' => route('admin.testimonials.index'), 'variant' => 'ghost', 'size' => 'sm']) ?>
        </div>
    </form>

    <?php if ($paginator['data'] === []): ?>
    <?= $this->component('empty-state', ['icon' => 'message-square-quote', 'title' => __('testimonials.admin.empty_title'), 'description' => __('testimonials.admin.empty_description')]) ?>
    <?php else: ?>
    <div class="grid gap-4 lg:grid-cols-2">
        <?php foreach ($paginator['data'] as $testimonial): ?>
        <?php $status = TestimonialStatus::from((string) $testimonial['status']); ?>
        <article class="flex flex-col rounded-card border border-line bg-white p-5 shadow-card">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <a href="<?= e(route('admin.members.show', ['id' => $testimonial['user_id']])) ?>" class="font-semibold text-stone-900 hover:text-coral-700"><?= e($testimonial['member_name']) ?></a>
                    <p class="text-xs text-stone-500"><?= e(__('testimonials.admin.updated_at', ['time' => format_datetime($testimonial['updated_at'])])) ?></p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?>
                    <?php if ((int) $testimonial['is_featured'] === 1): ?>
                    <?= $this->component('badge', ['label' => __('testimonials.admin.featured'), 'tone' => 'coral', 'icon' => 'sparkles']) ?>
                    <?php endif ?>
                </div>
            </header>
            <div class="mt-3 flex gap-0.5 text-coral-500" role="img" aria-label="<?= e((int) $testimonial['rating'] . ' / 5') ?>">
                <?php for ($star = 1; $star <= 5; $star++): ?>
                <?php if ($star <= (int) $testimonial['rating']): ?>
                <?= icon('star', 'size-4 fill-current') ?>
                <?php else: ?>
                <?= icon('star', 'size-4 text-stone-300') ?>
                <?php endif ?>
                <?php endfor ?>
            </div>
            <p class="mt-3 flex-1 whitespace-pre-line text-sm leading-relaxed text-stone-700"><?= e($testimonial['content']) ?></p>
            <?php if ($testimonial['rejection_reason'] !== null): ?>
            <p class="mt-3 rounded-control bg-red-50 px-3 py-2 text-xs text-red-900"><?= e($testimonial['rejection_reason']) ?></p>
            <?php endif ?>
            <footer class="mt-4 flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <?php if ($status === TestimonialStatus::Pending): ?>
                <?= $this->component('button', ['label' => __('testimonials.admin.reject'), 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'circle-x', 'attributes' => ['data-modal-open' => 'reject-testimonial-' . $testimonial['id']]]) ?>
                <form method="post" action="<?= e(route('admin.testimonials.approve', ['id' => $testimonial['id']])) ?>">
                    <?= csrf_field() ?>
                    <?= $this->component('button', ['label' => __('testimonials.admin.approve'), 'type' => 'submit', 'size' => 'sm', 'icon' => 'circle-check']) ?>
                </form>
                <?php elseif ($status === TestimonialStatus::Approved): ?>
                <form method="post" action="<?= e(route('admin.testimonials.feature', ['id' => $testimonial['id']])) ?>">
                    <?= csrf_field() ?>
                    <?= $this->component('button', ['label' => __((int) $testimonial['is_featured'] === 1 ? 'testimonials.admin.unfeature' : 'testimonials.admin.feature'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'icon' => 'sparkles']) ?>
                </form>
                <?php endif ?>
            </footer>
        </article>
        <?php if ($status === TestimonialStatus::Pending): ?>
        <?php $this->startComponent('modal', ['id' => 'reject-testimonial-' . $testimonial['id'], 'title' => __('testimonials.admin.reject_title'), 'description' => __('testimonials.admin.reject_description')]) ?>
            <?php $this->startComponent('form', ['action' => route('admin.testimonials.reject', ['id' => $testimonial['id']]), 'class' => 'space-y-5']) ?>
                <?= $this->component('textarea', ['name' => 'reason', 'id' => 'reason-' . $testimonial['id'], 'label' => __('admin.fields.reason'), 'required' => true, 'rows' => 3, 'value' => '', 'attributes' => ['maxlength' => '255', 'minlength' => '10']]) ?>
                <div class="flex justify-end gap-2">
                    <?= $this->component('button', ['label' => __('admin.common.cancel'), 'variant' => 'ghost', 'attributes' => ['data-modal-close' => true]]) ?>
                    <?= $this->component('button', ['label' => __('testimonials.admin.reject'), 'type' => 'submit', 'variant' => 'danger', 'icon' => 'circle-x']) ?>
                </div>
            <?= $this->endComponent() ?>
        <?= $this->endComponent() ?>
        <?php endif ?>
        <?php endforeach ?>
    </div>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('admin.testimonials.index', $filterQuery(['page' => $page])),
    ]) ?>
    <?php endif ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
