<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Exceptions\ViewNotFoundException;
use App\Core\View\ViewRenderer;
use LogicException;
use Tests\Support\TestCase;

final class ViewRendererTest extends TestCase
{
    private string $viewsPath;

    private ViewRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewsPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-views-' . bin2hex(random_bytes(4));
        mkdir($this->viewsPath . '/layouts', 0777, true);
        mkdir($this->viewsPath . '/components', 0777, true);
        mkdir($this->viewsPath . '/pages', 0777, true);

        $this->writeView('layouts/base', '<html><title><?= e($title) ?></title><body><?= $this->section(\'content\') ?></body></html>');
        $this->writeView('components/badge', '<span><?= e($label) ?></span>');
        $this->writeView('pages/show', "<?php \$this->layout('layouts/base', ['title' => \$heading]) ?>\n<?php \$this->start('content') ?><h1><?= e(\$heading) ?></h1><?= \$this->component('badge', ['label' => \$heading]) ?><?php \$this->end() ?>");
        $this->writeView('pages/unclosed', "<?php \$this->start('content') ?>open");

        $this->renderer = new ViewRenderer($this->viewsPath);
    }

    protected function tearDown(): void
    {
        foreach (['layouts/base', 'components/badge', 'pages/show', 'pages/unclosed'] as $view) {
            unlink($this->viewsPath . '/' . $view . '.php');
        }

        foreach (['layouts', 'components', 'pages', ''] as $directory) {
            rmdir($this->viewsPath . '/' . $directory);
        }

        parent::tearDown();
    }

    public function testRendersViewInsideLayoutWithEscaping(): void
    {
        $html = $this->renderer->render('pages/show', ['heading' => '<b>Yoga</b>']);

        $this->assertSame(
            '<html><title>&lt;b&gt;Yoga&lt;/b&gt;</title><body><h1>&lt;b&gt;Yoga&lt;/b&gt;</h1><span>&lt;b&gt;Yoga&lt;/b&gt;</span></body></html>',
            $html,
        );
    }

    public function testSharedDataIsAvailableToViews(): void
    {
        $this->renderer->share('heading', 'Pilates');

        $this->assertStringContainsString('<h1>Pilates</h1>', $this->renderer->render('pages/show'));
    }

    public function testRejectsTraversalInViewNames(): void
    {
        $this->expectException(ViewNotFoundException::class);

        $this->renderer->render('../secret');
    }

    public function testUnclosedSectionFailsWithoutLeakingBuffers(): void
    {
        $level = ob_get_level();

        try {
            $this->renderer->render('pages/unclosed');
            $this->fail('Expected an exception for the unclosed section.');
        } catch (LogicException) {
            $this->assertSame($level, ob_get_level());
        }
    }

    private function writeView(string $name, string $contents): void
    {
        file_put_contents($this->viewsPath . '/' . $name . '.php', $contents);
    }
}
