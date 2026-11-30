<?php

$name = $name ?? '';
$specialization = $specialization ?? '';
$photoUrl = $photoUrl ?? null;

$initials = implode('', array_map(
    static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)),
    array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2),
));
?>
<article class="group relative overflow-hidden rounded-card border border-white/8 bg-ink-900">
    <div class="relative aspect-[3/4] overflow-hidden bg-ink-800">
        <?php if ($photoUrl !== null): ?>
        <img src="<?= e($photoUrl) ?>" alt="<?= e($name) ?>" loading="lazy" class="size-full object-cover grayscale-[35%] transition duration-500 group-hover:scale-105 group-hover:grayscale-0">
        <?php else: ?>
        <div class="flex size-full items-center justify-center bg-coral-glow">
            <span class="font-display text-5xl font-extrabold text-white/80"><?= e($initials) ?></span>
        </div>
        <?php endif ?>
        <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/20 to-transparent"></div>
    </div>
    <div class="absolute inset-x-0 bottom-0 p-5">
        <p class="font-display text-lg font-bold text-white"><?= e($name) ?></p>
        <p class="mt-0.5 text-sm font-medium text-coral-300"><?= e($specialization) ?></p>
    </div>
</article>
