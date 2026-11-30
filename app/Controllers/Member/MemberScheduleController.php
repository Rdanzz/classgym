<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Models\ClassSessionModel;
use App\Models\PublicCatalogModel;
use App\Services\Classes\ClassRegistrationService;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Classes\RegistrationEligibilityChecker;
use App\Services\Content\PublicSiteService;

final class MemberScheduleController extends Controller
{
    public function __construct(
        private readonly ClassRegistrationService $registrations,
        private readonly ClassSessionModel $sessions,
        private readonly PublicCatalogModel $catalog,
        private readonly PublicSiteService $site,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->generator->ensureFresh();

        $context = $this->registrations->context($this->currentUserId());
        $today = $this->clock->today();
        $dates = [];

        for ($offset = 0; $offset <= RegistrationEligibilityChecker::OPEN_DAYS_AHEAD; $offset++) {
            $dates[] = $today->modify('+' . $offset . ' days')->format('Y-m-d');
        }

        $memberCategories = array_values(array_filter(
            $this->catalog->categories(),
            static fn (array $category): bool => isset($context['access'][(int) $category['id']]),
        ));
        $selectedCategory = $this->findBySlug($memberCategories, $request->query('category'));
        $selectedClass = is_string($request->query('class')) ? $this->catalog->classBySlug((string) $request->query('class')) : null;
        $selectedDate = in_array($request->query('date'), $dates, true) ? (string) $request->query('date') : null;

        if ($selectedClass !== null && !isset($context['access'][(int) $selectedClass['category_id']])) {
            $selectedClass = null;
        }

        $categoryIds = $selectedCategory !== null
            ? [(int) $selectedCategory['id']]
            : ($selectedClass !== null ? [(int) $selectedClass['category_id']] : array_map('intval', array_column($memberCategories, 'id')));

        $sessions = $this->registrations->annotate(
            $this->sessions->bookable($this->clock->now(), $today->modify('+' . RegistrationEligibilityChecker::OPEN_DAYS_AHEAD . ' days'), $categoryIds, $selectedClass !== null ? (int) $selectedClass['id'] : null, $selectedDate),
            $context,
        );

        return $this->view('member/schedule', [
            'title' => __('registrations.schedule.title'),
            'categories' => $memberCategories,
            'selectedCategory' => $selectedCategory,
            'selectedClass' => $selectedClass,
            'dates' => $dates,
            'selectedDate' => $selectedDate,
            'sessionsByDate' => $this->site->sessionsByDate($sessions),
        ]);
    }

    private function findBySlug(array $categories, mixed $slug): ?array
    {
        foreach ($categories as $category) {
            if (is_string($slug) && $category['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }
}
