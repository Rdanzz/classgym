<?php

declare(strict_types=1);

namespace App\Core\Http;

final class RedirectResponse extends Response
{
    public function __construct(string $url, int $status = 302)
    {
        parent::__construct('', $status, ['Location' => $url]);
    }

    public function targetUrl(): string
    {
        return (string) $this->header('Location');
    }
}
