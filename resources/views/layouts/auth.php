<!doctype html>
<html lang="id">
<head>
    <?= $this->component('head', ['title' => $title ?? null, 'appName' => $appName ?? null]) ?>
</head>
<body class="min-h-dvh bg-surface text-stone-700">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
        <aside class="relative hidden overflow-hidden bg-ink-950 lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16">
            <div class="pointer-events-none absolute inset-0 bg-grid-dark [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
            <div class="pointer-events-none absolute -right-32 -top-32 size-[32rem] rounded-full bg-coral-600/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-20 size-[26rem] rounded-full bg-rose-300/10 blur-3xl"></div>

            <div class="relative"><?= $this->component('brand', ['theme' => 'dark']) ?></div>

            <div class="relative max-w-lg">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-coral-400"><?= e(__('ui.auth_panel.eyebrow')) ?></p>
                <h2 class="mt-4 font-display text-4xl font-extrabold leading-[1.1] tracking-tight text-white xl:text-5xl"><?= e(__('ui.auth_panel.headline')) ?></h2>
                <ul class="mt-10 space-y-4">
                    <?php foreach ([0, 1, 2] as $index): ?>
                    <li class="flex gap-3.5 text-[0.9375rem] leading-relaxed text-ink-300">
                        <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-coral-500/15 text-coral-400"><?= icon('check', 'size-3.5') ?></span>
                        <?= e(__('ui.auth_panel.points.' . $index)) ?>
                    </li>
                    <?php endforeach ?>
                </ul>
            </div>

            <p class="relative text-xs text-ink-500">&copy; <?= e(now()->format('Y')) ?> <?= e($appName ?? 'Hihu Gym') ?></p>
        </aside>

        <main class="flex flex-col px-5 py-8 sm:px-10 lg:justify-center lg:px-16 xl:px-24">
            <div class="mb-10 lg:hidden"><?= $this->component('brand', ['theme' => 'light']) ?></div>
            <div class="mx-auto w-full max-w-md">
                <?php if (!empty($flashSuccess) || !empty($flashError)): ?>
                <div class="mb-6"><?= $this->component('flash-messages', ['flashSuccess' => $flashSuccess ?? null, 'flashError' => $flashError ?? null]) ?></div>
                <?php endif ?>
                <?= $this->section('content') ?>
            </div>
        </main>
    </div>

    <?= $this->component('scripts') ?>
</body>
</html>
