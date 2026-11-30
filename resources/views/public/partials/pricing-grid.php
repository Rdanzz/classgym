<?php

$pricing = $pricing ?? [];
$viewer = $authUser ?? null;
$featuredSlug = $featuredSlug ?? ($pricing[0]['slug'] ?? null);
$singleColumn = $singleColumn ?? false;

$actionFor = static function (array $group) use ($viewer): ?string {
    if ($viewer === null) {
        return route('register');
    }

    return ($viewer['role'] ?? '') === 'member' ? route('member.memberships', ['category' => $group['slug']]) . '#' . $group['slug'] : null;
};
?>
<div class="<?= e($singleColumn ? 'grid gap-6' : 'grid gap-6 md:grid-cols-2 xl:grid-cols-3') ?>">
    <?php foreach ($pricing as $group): ?>
    <?= $this->component('pricing-card', [
        'category' => $group['category'],
        'description' => $group['description'],
        'plans' => $group['plans'],
        'featured' => $group['slug'] === $featuredSlug,
        'actionHref' => $actionFor($group),
        'anchor' => $group['slug'],
    ]) ?>
    <?php endforeach ?>
</div>
