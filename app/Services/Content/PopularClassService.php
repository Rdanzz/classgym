<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Core\Support\Clock;
use App\Models\PublicCatalogModel;

final class PopularClassService
{
    public const MINIMUM_CLASSES = 4;

    public const MAXIMUM_CLASSES = 6;

    private const WINDOW_DAYS = 30;

    public function __construct(
        private readonly PublicCatalogModel $catalog,
        private readonly Clock $clock,
    ) {
    }

    public function popular(): array
    {
        $classes = $this->catalog->popularClasses(
            $this->clock->now()->modify('-' . self::WINDOW_DAYS . ' days'),
            self::MAXIMUM_CLASSES,
        );

        return count($classes) >= self::MINIMUM_CLASSES ? $classes : [];
    }
}
