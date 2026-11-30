<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\FileResponse;
use App\Core\Http\Response;
use App\Services\Content\TestimonialService;
use App\Services\Storage\StoragePathResolver;

final class MediaController extends Controller
{
    private const PUBLIC_CACHE = 'public, max-age=604800';

    private const MIME_BY_EXTENSION = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public const PATH_PATTERN = '[a-z0-9_-]+(?:/[a-z0-9_-]+)*\.(?:jpg|png|webp)';

    private const TESTIMONIAL_PHOTO_CACHE = 'public, max-age=3600';

    public function __construct(
        private readonly StoragePathResolver $paths,
        private readonly TestimonialService $testimonials,
    ) {
    }

    public function testimonialPhoto(string $testimonialId): Response
    {
        $file = $this->testimonials->publicPhoto((int) $testimonialId);

        return new FileResponse($file['path'], $file['mime'], 'testimonial-photo', 'inline', self::TESTIMONIAL_PHOTO_CACHE);
    }

    public function show(string $path): Response
    {
        if (!$this->paths->exists(StoragePathResolver::VISIBILITY_PUBLIC, $path)) {
            throw new NotFoundHttpException();
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return new FileResponse(
            $this->paths->absolute(StoragePathResolver::VISIBILITY_PUBLIC, $path),
            self::MIME_BY_EXTENSION[$extension],
            basename($path),
            'inline',
            self::PUBLIC_CACHE,
        );
    }
}
