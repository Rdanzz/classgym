<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Application;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Core\View\ViewRenderer;
use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfExporter
{
    public function __construct(
        private readonly ViewRenderer $views,
        private readonly Application $app,
        private readonly Clock $clock,
    ) {
    }

    public function render(string $view, array $data): string
    {
        $html = $this->views->render($view, array_merge($data, [
            'generatedLabel' => __('reports.generated_at', ['time' => format_datetime($this->clock->now())]),
        ]));

        $cacheDirectory = $this->app->basePath('storage/framework/dompdf');

        if (!is_dir($cacheDirectory)) {
            mkdir($cacheDirectory, 0775, true);
        }

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setFontCache($cacheDirectory);
        $options->setTempDir($cacheDirectory);
        $options->setChroot([$this->app->basePath('resources/views')]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function export(string $filename, string $view, array $data): Response
    {
        return new Response($this->render($view, $data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . (preg_replace('/[^A-Za-z0-9_-]+/', '-', $filename) ?? 'report') . '.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
