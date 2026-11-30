<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Models\PublicCatalogModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Content\PopularClassService;
use App\Services\Content\PublicSiteService;

final class HomeController extends Controller
{
    private const FEATURED_LIMIT = 6;

    private const SESSION_PREVIEW_LIMIT = 5;

    private const INSTRUCTOR_LIMIT = 4;

    private const TESTIMONIAL_LIMIT = 3;

    public function __construct(
        private readonly PublicCatalogModel $catalog,
        private readonly PublicSiteService $site,
        private readonly PopularClassService $popular,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    public function index(): Response
    {
        $this->generator->ensureFresh();
        $now = $this->clock->now();
        $profile = $this->site->profile();

        return $this->view('public/home', [
            'title' => $profile['name'],
            'description' => $profile['tagline'],
            'profile' => $profile,
            'featuredClasses' => $this->catalog->featuredClasses(self::FEATURED_LIMIT),
            'popularClasses' => $this->popular->popular(),
            'sessions' => $this->catalog->upcomingSessions(
                $now,
                $this->clock->today()->modify('+' . (int) $this->config->get('classes.generation_days_ahead', 7) . ' days'),
                null,
                null,
                self::SESSION_PREVIEW_LIMIT,
            ),
            'instructors' => $this->catalog->instructors(self::INSTRUCTOR_LIMIT),
            'pricing' => $this->site->pricingByCategory(),
            'testimonials' => $this->catalog->featuredTestimonials(self::TESTIMONIAL_LIMIT),
            'stats' => $this->catalog->statistics(),
        ]);
    }
}
