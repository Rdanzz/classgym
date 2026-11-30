<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Models\PublicCatalogModel;
use App\Services\Content\PublicSiteService;

final class PageController extends Controller
{
    private const ABOUT_INSTRUCTOR_LIMIT = 4;

    public function __construct(
        private readonly PublicCatalogModel $catalog,
        private readonly PublicSiteService $site,
    ) {
    }

    public function about(): Response
    {
        return $this->view('public/about', [
            'title' => __('public.about.title'),
            'description' => $this->site->profile()['description'],
            'profile' => $this->site->profile(),
            'stats' => $this->catalog->statistics(),
            'instructors' => $this->catalog->instructors(self::ABOUT_INSTRUCTOR_LIMIT),
        ]);
    }

    public function instructors(): Response
    {
        return $this->view('public/instructors', [
            'title' => __('public.instructors.title'),
            'description' => __('public.instructors.description'),
            'instructors' => $this->catalog->instructors(),
        ]);
    }

    public function pricing(): Response
    {
        return $this->view('public/pricing', [
            'title' => __('public.pricing.title'),
            'description' => __('public.pricing.description'),
            'pricing' => $this->site->pricingByCategory(),
        ]);
    }

    public function contact(): Response
    {
        return $this->view('public/contact', [
            'title' => __('public.contact.title'),
            'description' => __('public.contact.description'),
            'profile' => $this->site->profile(),
        ]);
    }
}
