<?php

declare(strict_types=1);

namespace App\Core\View;

use LogicException;
use Throwable;

final class Template
{
    private ?string $layout = null;

    private array $layoutData = [];

    private array $sections = [];

    private array $sectionStack = [];

    private array $componentStack = [];

    public function __construct(private readonly ViewRenderer $renderer)
    {
    }

    public function render(string $view, array $data, array $inheritedSections = []): string
    {
        $this->sections = $inheritedSections;
        $content = $this->evaluate($this->renderer->resolvePath($view), $data);

        if ($this->layout === null) {
            return $content;
        }

        if (!isset($this->sections['content']) && trim($content) !== '') {
            $this->sections['content'] = $content;
        }

        return (new self($this->renderer))->render(
            $this->layout,
            array_merge($data, $this->layoutData),
            $this->sections,
        );
    }

    public function layout(string $view, array $data = []): void
    {
        $this->layout = $view;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }

    public function end(): void
    {
        $name = array_pop($this->sectionStack);

        if ($name === null) {
            throw new LogicException('Cannot end a section without starting one.');
        }

        $this->sections[$name] = (string) ob_get_clean();
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]) && trim($this->sections[$name]) !== '';
    }

    public function component(string $name, array $props = []): string
    {
        return $this->renderer->render('components/' . $name, $props);
    }

    public function startComponent(string $name, array $props = []): void
    {
        $this->componentStack[] = [$name, $props];
        $this->sectionStack[] = 'component:' . $name;
        ob_start();
    }

    public function endComponent(): string
    {
        $section = array_pop($this->sectionStack);
        $component = array_pop($this->componentStack);

        if ($component === null || $section !== 'component:' . $component[0]) {
            throw new LogicException('Cannot end a component without starting one.');
        }

        [$name, $props] = $component;
        $props['slot'] = (string) ob_get_clean();

        return $this->component($name, $props);
    }

    public function insert(string $view, array $data = []): string
    {
        return $this->renderer->render($view, $data);
    }

    private function evaluate(string $path, array $data): string
    {
        $level = ob_get_level();
        ob_start();

        try {
            (function (string $templatePath, array $templateData): void {
                extract($templateData, EXTR_SKIP);
                require $templatePath;
            })->call($this, $path, $data);
        } catch (Throwable $exception) {
            $this->discardBuffersAbove($level);

            throw $exception;
        }

        if ($this->sectionStack !== []) {
            $this->discardBuffersAbove($level);

            throw new LogicException('Unclosed section [' . end($this->sectionStack) . '].');
        }

        return (string) ob_get_clean();
    }

    private function discardBuffersAbove(int $level): void
    {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
}
