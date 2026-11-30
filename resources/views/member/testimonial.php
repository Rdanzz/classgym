<?php
use App\Enums\TestimonialStatus;

$this->layout('layouts/member', ['title' => __('testimonials.member.title')]);
$status = $testimonial !== null ? TestimonialStatus::from((string) $testimonial['status']) : null;
$selectedRating = (int) old('rating', $testimonial['rating'] ?? 5);
$ratingErrors = errors('rating');
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('testimonials.member.title'), 'description' => __('testimonials.member.subtitle')]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<?php if (!$canWrite && $testimonial === null): ?>
<?= $this->component('empty-state', ['icon' => 'message-square-quote', 'title' => __('testimonials.member.not_eligible_title'), 'description' => __('testimonials.member.not_eligible_description'), 'actionLabel' => __('testimonials.member.choose_plan'), 'actionHref' => route('member.memberships')]) ?>
<?php else: ?>
<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <?php $this->startComponent('card', ['title' => __($testimonial === null ? 'testimonials.member.write_title' : 'testimonials.member.edit_title'), 'description' => __('testimonials.member.form_description')]) ?>
        <?php $this->startComponent('form', ['action' => route('member.testimonial.save'), 'class' => 'space-y-6']) ?>
            <fieldset <?= $ratingErrors !== [] ? 'aria-describedby="rating-error"' : '' ?>>
                <legend class="mb-2 text-sm font-medium text-stone-800"><?= e(__('testimonials.fields.rating')) ?> <span class="text-coral-600">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    <?php for ($value = 1; $value <= 5; $value++): ?>
                    <label class="flex cursor-pointer items-center gap-1.5 rounded-control border border-line bg-white px-3 py-2 text-sm font-medium text-stone-700 transition hover:border-coral-300 has-[:checked]:border-coral-500 has-[:checked]:bg-coral-50 has-[:checked]:text-coral-800">
                        <input type="radio" name="rating" value="<?= e((string) $value) ?>" class="sr-only" <?= $selectedRating === $value ? 'checked' : '' ?> required>
                        <span class="text-coral-500"><?= icon('star', 'size-4 fill-current') ?></span>
                        <span><?= e((string) $value) ?></span>
                        <span class="sr-only"><?= e(__('testimonials.member.rating_option', ['count' => $value])) ?></span>
                    </label>
                    <?php endfor ?>
                </div>
                <?php foreach ($ratingErrors as $message): ?>
                <p id="rating-error" class="mt-1.5 text-sm text-red-700"><?= e($message) ?></p>
                <?php endforeach ?>
            </fieldset>

            <?= $this->component('textarea', ['name' => 'content', 'label' => __('testimonials.fields.content'), 'hint' => __('testimonials.member.content_hint'), 'required' => true, 'rows' => 6, 'value' => old('content', $testimonial['content'] ?? ''), 'attributes' => ['minlength' => '20', 'maxlength' => '500']]) ?>

            <?php if ($testimonial !== null): ?>
            <?= $this->component('alert', ['tone' => 'warning', 'message' => __('testimonials.member.edit_warning')]) ?>
            <?php endif ?>

            <div class="flex justify-end">
                <?= $this->component('button', ['label' => __($testimonial === null ? 'testimonials.member.save' : 'testimonials.member.update'), 'type' => 'submit', 'icon' => 'send', 'attributes' => ['data-loading' => __('ui.loading')]]) ?>
            </div>
        <?= $this->endComponent() ?>
    <?= $this->endComponent() ?>

    <aside class="space-y-6">
        <?php if ($status !== null): ?>
        <?php $this->startComponent('card', ['title' => __('testimonials.member.status_title')]) ?>
            <?= $this->component('badge', ['label' => $status->label(), 'tone' => $status->tone()]) ?>
            <p class="mt-3 text-sm text-stone-600"><?= e(__('testimonials.member.status.' . $status->value)) ?></p>
            <?php if ($testimonial['rejection_reason'] !== null): ?>
            <p class="mt-3 rounded-control bg-red-50 px-3 py-2 text-sm text-red-900"><?= e(__('testimonials.member.rejection_reason', ['reason' => $testimonial['rejection_reason']])) ?></p>
            <?php endif ?>
            <?php if ((int) $testimonial['is_featured'] === 1): ?>
            <p class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700"><?= icon('sparkles', 'size-4') ?><?= e(__('testimonials.member.featured')) ?></p>
            <?php endif ?>
        <?= $this->endComponent() ?>
        <?php endif ?>
        <p class="flex gap-2 text-sm text-stone-500"><span class="mt-0.5 shrink-0"><?= icon('info', 'size-4') ?></span><?= e(__('testimonials.member.public_info')) ?></p>
    </aside>
</div>
<?php endif ?>
<?php $this->end() ?>
