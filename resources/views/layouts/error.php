<!doctype html>
<html lang="id" data-theme="dark">
<head>
    <?= $this->component('head', ['title' => $title ?? null, 'appName' => $appName ?? null]) ?>
    <meta name="robots" content="noindex">
</head>
<body class="relative flex min-h-dvh flex-col overflow-hidden bg-ink-950 text-ink-300">
    <div class="pointer-events-none absolute inset-0 bg-grid-dark [mask-image:radial-gradient(ellipse_at_top,black_25%,transparent_70%)]"></div>
    <div class="pointer-events-none absolute left-1/2 top-0 size-[40rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-coral-600/20 blur-3xl"></div>

    <header class="relative mx-auto w-full max-w-7xl px-5 py-6 sm:px-8">
        <?= $this->component('brand', ['theme' => 'dark']) ?>
    </header>

    <main class="relative flex flex-1 items-center justify-center px-5 pb-20 pt-6 sm:px-8">
        <?= $this->section('content') ?>
    </main>
</body>
</html>
