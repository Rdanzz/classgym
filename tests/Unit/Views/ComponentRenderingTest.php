<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Core\Session\Session;
use App\Core\View\ViewRenderer;
use Tests\Support\TestCase;

final class ComponentRenderingTest extends TestCase
{
    private ViewRenderer $views;

    private Session $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->views = $this->container->make(ViewRenderer::class);
        $this->session = $this->container->make(Session::class);
        $this->session->start();
    }

    public function testInputRepopulatesEscapedOldValueAndShowsFirstError(): void
    {
        $this->session->flashNow('_old_input', ['full_name' => '"><img src=x onerror=alert(1)>']);
        $this->session->flashNow('_errors', ['full_name' => ['Nama <b>tidak</b> valid.', 'Kedua']]);

        $html = $this->views->render('components/input', ['name' => 'full_name', 'label' => 'Nama']);

        $this->assertStringContainsString('value="&quot;&gt;&lt;img src=x onerror=alert(1)&gt;"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="full_name-error"', $html);
        $this->assertStringContainsString('Nama &lt;b&gt;tidak&lt;/b&gt; valid.', $html);
        $this->assertStringNotContainsString('Kedua', $html);
    }

    public function testPasswordInputNeverRepopulates(): void
    {
        $this->session->flashNow('_old_input', ['password' => 'secret-password']);

        $html = $this->views->render('components/input', ['name' => 'password', 'type' => 'password', 'label' => 'Password']);

        $this->assertStringNotContainsString('secret-password', $html);
    }

    public function testFlashMessagesRenderHiddenModalDataWithNoscriptFallback(): void
    {
        $html = $this->views->render('components/flash-messages', ['flashSuccess' => 'Data <b>tersimpan</b>.', 'flashError' => 'Gagal menyimpan.', 'wrapperClass' => 'mb-6']);

        $this->assertStringContainsString('<div hidden data-flash-messages>', $html);
        $this->assertStringContainsString('data-flash-tone="success">Data &lt;b&gt;tersimpan&lt;/b&gt;.</p>', $html);
        $this->assertStringContainsString('data-flash-tone="error">Gagal menyimpan.</p>', $html);
        $this->assertStringContainsString('<noscript>', $html);
        $this->assertStringContainsString('class="mb-6 space-y-3"', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function testFlashMessagesRenderNothingWithoutMessages(): void
    {
        $html = $this->views->render('components/flash-messages', ['flashSuccess' => null, 'flashError' => '']);

        $this->assertSame('', trim($html));
    }

    public function testButtonRendersAnchorWhenHrefGiven(): void
    {
        $anchor = $this->views->render('components/button', ['label' => 'Join', 'href' => '/classes']);
        $button = $this->views->render('components/button', ['label' => 'Simpan', 'type' => 'submit']);

        $this->assertStringContainsString('<a href="/classes"', $anchor);
        $this->assertStringContainsString('<button type="submit"', $button);
    }

    public function testFormComponentIncludesCsrfTokenAndSlot(): void
    {
        $this->writeTemporaryView('tmp-test-form', "<?php \$this->startComponent('form', ['action' => '/save']) ?><input name=\"title\"><?= \$this->endComponent() ?>");

        $html = $this->views->render('tmp-test-form');

        $this->removeTemporaryView('tmp-test-form');

        $this->assertStringContainsString('method="post" action="/save"', $html);
        $this->assertMatchesRegularExpression('/name="_token" value="[0-9a-f]{64}"/', $html);
        $this->assertStringContainsString('<input name="title">', $html);
    }

    public function testBadgeFallsBackToNeutralToneForUnknownValues(): void
    {
        $html = $this->views->render('components/badge', ['label' => 'X', 'tone' => 'unknown']);

        $this->assertStringContainsString('bg-stone-100', $html);
    }

    public function testPaginationRendersNothingForSinglePage(): void
    {
        $this->assertSame('', trim($this->views->render('components/pagination', ['page' => 1, 'lastPage' => 1])));
    }

    public function testPaginationMarksCurrentPage(): void
    {
        $html = $this->views->render('components/pagination', [
            'page' => 2,
            'lastPage' => 5,
            'url' => static fn (int $page): string => '/list?page=' . $page,
        ]);

        $this->assertStringContainsString('aria-current="page">2</span>', $html);
        $this->assertStringContainsString('href="/list?page=3"', $html);
    }

    private function writeTemporaryView(string $name, string $contents): void
    {
        file_put_contents($this->app->basePath('resources/views/' . $name . '.php'), $contents);
    }

    private function removeTemporaryView(string $name): void
    {
        unlink($this->app->basePath('resources/views/' . $name . '.php'));
    }
}
