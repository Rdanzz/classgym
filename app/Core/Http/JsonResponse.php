<?php

declare(strict_types=1);

namespace App\Core\Http;

final class JsonResponse extends Response
{
    private const ENCODING_FLAGS = JSON_THROW_ON_ERROR
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT;

    public function __construct(private readonly array $data, int $status = 200, array $headers = [])
    {
        parent::__construct(
            json_encode($data, self::ENCODING_FLAGS),
            $status,
            array_merge(['Content-Type' => 'application/json; charset=UTF-8'], $headers),
        );
    }

    public function data(): array
    {
        return $this->data;
    }
}
