<?php

declare(strict_types=1);

namespace App\Core\Http;

class Response
{
    private array $headers = [];

    public function __construct(
        protected string $content = '',
        protected int $status = 200,
        array $headers = [],
    ) {
        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    public static function html(string $content, int $status = 200): self
    {
        return new self($content, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function content(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)][1] ?? null;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }

    public function setHeader(string $name, string $value): static
    {
        $this->headers[strtolower($name)] = [$name, str_replace(["\r", "\n"], '', $value)];

        return $this;
    }

    public function removeHeader(string $name): static
    {
        unset($this->headers[strtolower($name)]);

        return $this;
    }

    public function headers(): array
    {
        $headers = [];

        foreach ($this->headers as [$name, $value]) {
            $headers[$name] = $value;
        }

        return $headers;
    }

    public function isRedirect(): bool
    {
        return $this->status >= 300 && $this->status < 400 && $this->hasHeader('Location');
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);

            foreach ($this->headers as [$name, $value]) {
                header($name . ': ' . $value, true);
            }
        }

        $this->sendContent();
    }

    protected function sendContent(): void
    {
        echo $this->content;
    }
}
