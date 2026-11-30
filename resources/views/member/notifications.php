<?php
$this->layout('layouts/member', ['title' => __('notifications.center.title')]);
$chip = 'rounded-full border px-3.5 py-1.5 text-sm font-medium transition';
$active = 'border-ink-950 bg-ink-950 text-white';
$idle = 'border-line bg-white text-stone-600 hover:border-stone-300 hover:text-stone-900';
$actions = $unreadTotal > 0
    ? $this->component('form', [
        'action' => route('member.notifications.read-all'),
        'class' => '',
        'slot' => $this->component('button', ['label' => __('notifications.center.mark_all'), 'type' => 'submit', 'variant' => 'secondary', 'icon' => 'check-check']),
    ])
    : null;
?>

<?php $this->start('header') ?>
<?= $this->component('page-header', ['title' => __('notifications.center.title'), 'description' => __('notifications.center.subtitle'), 'actions' => $actions]) ?>
<?php $this->end() ?>

<?php $this->start('content') ?>
<div class="space-y-5">
    <nav class="flex flex-wrap items-center gap-2" aria-label="<?= e(__('notifications.center.title')) ?>">
        <a href="<?= e(route('member.notifications')) ?>" class="<?= e(class_list([$chip, $active => !$unreadOnly, $idle => $unreadOnly])) ?>"><?= e(__('notifications.center.all')) ?></a>
        <a href="<?= e(route('member.notifications', ['filter' => 'unread'])) ?>" class="<?= e(class_list([$chip, $active => $unreadOnly, $idle => !$unreadOnly])) ?>"><?= e(__('notifications.center.unread')) ?></a>
        <?php if ($unreadTotal > 0): ?>
        <span class="text-sm text-stone-500"><?= e(__('notifications.center.unread_count', ['count' => $unreadTotal])) ?></span>
        <?php endif ?>
    </nav>

    <?php if ($paginator['data'] === []): ?>
    <?= $this->component('empty-state', [
        'icon' => 'bell',
        'title' => __($unreadOnly ? 'notifications.center.empty_unread_title' : 'notifications.center.empty_title'),
        'description' => __($unreadOnly ? 'notifications.center.empty_unread_description' : 'notifications.center.empty_description'),
    ]) ?>
    <?php else: ?>
    <ul class="divide-y divide-line overflow-hidden rounded-card border border-line bg-white shadow-card">
        <?php foreach ($paginator['data'] as $notification): ?>
        <?php $isUnread = $notification['read_at'] === null; ?>
        <li class="<?= e(class_list(['flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between', 'bg-coral-50/40' => $isUnread])) ?>">
            <div class="flex min-w-0 gap-3">
                <span class="<?= e(class_list(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-coral-600' => $isUnread, 'bg-transparent' => !$isUnread])) ?>" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p class="<?= e(class_list(['text-sm text-stone-900', 'font-semibold' => $isUnread, 'font-medium' => !$isUnread])) ?>">
                        <?= e($notification['title']) ?>
                        <?php if ($isUnread): ?>
                        <span class="sr-only"><?= e(__('notifications.center.new')) ?></span>
                        <?php endif ?>
                    </p>
                    <p class="mt-0.5 text-sm text-stone-600"><?= e($notification['body']) ?></p>
                    <p class="mt-1 text-xs text-stone-400"><?= e(format_datetime($notification['created_at'])) ?></p>
                </div>
            </div>
            <?php if ($isUnread || $notification['link_path'] !== null): ?>
            <form method="post" action="<?= e(route('member.notifications.read', ['notificationId' => $notification['id']])) ?>" class="shrink-0 pl-5 sm:pl-0">
                <?= csrf_field() ?>
                <?php if ($notification['link_path'] !== null): ?>
                <?= $this->component('button', ['label' => __('notifications.center.open'), 'type' => 'submit', 'variant' => 'secondary', 'size' => 'sm', 'iconRight' => 'arrow-right']) ?>
                <?php else: ?>
                <?= $this->component('button', ['label' => __('notifications.center.mark_read'), 'type' => 'submit', 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'check']) ?>
                <?php endif ?>
            </form>
            <?php endif ?>
        </li>
        <?php endforeach ?>
    </ul>

    <?php if ((int) $paginator['last_page'] > 1): ?>
    <?= $this->component('pagination', [
        'page' => (int) $paginator['page'],
        'lastPage' => (int) $paginator['last_page'],
        'url' => static fn (int $page): string => route('member.notifications', array_filter(['filter' => $unreadOnly ? 'unread' : null, 'page' => $page])),
    ]) ?>
    <?php endif ?>
    <?php endif ?>
</div>
<?php $this->end() ?>
