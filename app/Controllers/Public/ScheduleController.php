<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Models\PublicCatalogModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Content\PublicSiteService;

final class ScheduleController extends Controller
{
    public function __construct(
        private readonly PublicCatalogModel $catalog,
        private readonly PublicSiteService $site,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->generator->ensureFresh();

        $today = $this->clock->today();
        $daysAhead = (int) $this->config->get('classes.generation_days_ahead', 7);
        $dates = [];

        for ($offset = 0; $offset <= $daysAhead; $offset++) {
            $dates[] = $today->modify('+' . $offset . ' days')->format('Y-m-d');
        }

        $categories = $this->catalog->categories();
        $categorySlug = $request->query('category');
        $selectedCategory = null;

        foreach ($categories as $category) {
            if (is_string($categorySlug) && $category['slug'] === $categorySlug) {
                $selectedCategory = $category;
            }
        }

        $selectedDate = in_array($request->query('date'), $dates, true) ? (string) $request->query('date') : null;
        $sessions = $this->catalog->upcomingSessions(
            $this->clock->now(),
            $today->modify('+' . $daysAhead . ' days'),
            $selectedCategory !== null ? (int) $selectedCategory['id'] : null,
        );

        if ($selectedDate !== null) {
            $sessions = array_values(array_filter($sessions, static fn (array $session): bool => $session['session_date'] === $selectedDate));
        }

        return $this->view('public/schedule', [
            'title' => __('public.schedule.title'),
            'description' => __('public.schedule.description'),
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'dates' => $dates,
            'selectedDate' => $selectedDate,
            'sessionsByDate' => $this->site->sessionsByDate($sessions),
        ]);
    }
}
