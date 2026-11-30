<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class TemplateHygieneTest extends TestCase
{
    private const VIEWS_WITHOUT_CSP = ['layouts/email.php', 'layouts/pdf.php'];

    private const ICON_PATTERNS = [
        "/\\bicon\\(\\s*'([a-z0-9-]+)'/",
        "/'icon'\\s*=>\\s*'([a-z0-9-]+)'/",
        "/\\$[a-zA-Z]*[iI]con\\s*\\?\\?\\s*'([a-z0-9-]+)'/",
    ];

    public function testBrowserViewsHaveNoInlineStylesOrEventHandlers(): void
    {
        foreach ($this->viewFiles() as $relative => $path) {
            if (in_array($relative, self::VIEWS_WITHOUT_CSP, true) || str_starts_with($relative, 'emails/')) {
                continue;
            }

            $contents = (string) file_get_contents($path);

            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $contents, $relative . ' contains an inline style attribute.');
            $this->assertDoesNotMatchRegularExpression('/<style\b/i', $contents, $relative . ' contains a style element.');
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=\s*["\']/i', $contents, $relative . ' contains an inline event handler.');
        }
    }

    public function testInlineScriptsCarryNonce(): void
    {
        foreach ($this->viewFiles() as $relative => $path) {
            preg_match_all('/<script\b(?![^>]*\bsrc=)[^>]*>/i', (string) file_get_contents($path), $matches);

            foreach ($matches[0] as $tag) {
                $this->assertStringContainsString('nonce=', $tag, $relative . ' has an inline script without a nonce.');
            }
        }
    }

    public function testViewsContainNoComments(): void
    {
        foreach ($this->viewFiles() as $relative => $path) {
            $contents = (string) file_get_contents($path);

            $this->assertStringNotContainsString('<!--', $contents, $relative . ' contains an HTML comment.');
            $this->assertDoesNotMatchRegularExpression('/^\s*(\/\/|\/\*|#)/m', $contents, $relative . ' contains a PHP comment.');
        }
    }

    public function testEveryReferencedIconExistsInSprite(): void
    {
        $sprite = (string) file_get_contents(dirname(__DIR__, 3) . '/public/assets/vendor/lucide/sprite.svg');
        $sources = array_merge($this->viewFiles(), $this->phpFilesIn(dirname(__DIR__, 3) . '/app'));

        foreach ($sources as $relative => $path) {
            $contents = (string) file_get_contents($path);

            foreach (self::ICON_PATTERNS as $pattern) {
                preg_match_all($pattern, $contents, $matches);

                foreach ($matches[1] as $name) {
                    $this->assertStringContainsString('id="' . $name . '"', $sprite, "Icon [{$name}] used in {$relative} is missing from the sprite. Run npm run build.");
                }
            }
        }
    }

    private function viewFiles(): array
    {
        return $this->phpFilesIn(dirname(__DIR__, 3) . '/resources/views');
    }

    private function phpFilesIn(string $directory): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1));
                $files[$relative] = $file->getPathname();
            }
        }

        return $files;
    }
}
