<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= e($title ?? ($appName ?? 'Hihu Gym')) ?></title>
    <style>
        @page { margin: 28mm 16mm 20mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #292524; }
        header.report-header { position: fixed; top: -20mm; left: 0; right: 0; height: 14mm; border-bottom: 2px solid #d9343a; }
        header.report-header .brand { font-size: 14pt; font-weight: bold; color: #0b0b0f; }
        header.report-header .brand span { color: #b4232a; }
        header.report-header .meta { position: absolute; right: 0; top: 2mm; font-size: 8pt; color: #78716c; text-align: right; }
        footer.report-footer { position: fixed; bottom: -12mm; left: 0; right: 0; font-size: 8pt; color: #78716c; text-align: center; }
        h1 { font-size: 15pt; margin: 0 0 4mm; color: #0b0b0f; }
        p.subtitle { margin: 0 0 6mm; color: #57534e; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6mm; }
        th { background: #f5f5f4; text-align: left; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.5px; color: #57534e; padding: 2.5mm 3mm; border-bottom: 1px solid #e7e5e4; }
        td { padding: 2.5mm 3mm; border-bottom: 1px solid #e7e5e4; }
        td.number, th.number { text-align: right; }
        tr.total td { font-weight: bold; border-top: 2px solid #292524; }
    </style>
</head>
<body>
    <header class="report-header">
        <div class="brand">HIHU <span>GYM CLUB</span></div>
        <div class="meta"><?= e($generatedLabel ?? '') ?></div>
    </header>
    <footer class="report-footer"><?= e($appName ?? 'Hihu Gym') ?></footer>
    <main>
        <?= $this->section('content') ?>
    </main>
</body>
</html>
