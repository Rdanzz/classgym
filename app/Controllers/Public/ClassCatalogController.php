<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Models\GymClassModel;
use App\Models\MembershipModel;
use App\Models\PublicCatalogModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Content\PublicSiteService;
use DateTimeImmutable;

final class ClassCatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(
        private readonly PublicCatalogModel $catalog,
        private readonly PublicSiteService $site,
        private readonly GymClassModel $classes,
        private readonly MembershipModel $memberships,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
        private readonly Config $config,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function index(Request $request): Response
    {
        $categories = $this->catalog->categories();
        $selected = $this->selectedCategory($categories, $request->query('category'));
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('public/classes/index', [
            'title' => __('public.classes.title'),
            'description' => __('public.classes.description'),
            'categories' => $categories,
            'selectedCategory' => $selected,
            'paginator' => $this->classes->paginate($this->catalog->classesQuery($selected !== null ? (int) $selected['id'] : null), $page, self::PER_PAGE),
        ]);
    }

    public function show(string $slug): Response
    {
        $this->generator->ensureFresh();
        $class = $this->catalog->classBySlug($slug) ?? throw new NotFoundHttpException();

        return $this->view('public/classes/show', [
            'title' => $class['name'],
            'description' => $class['summary'],
            'class' => $class,
            'weeklySchedules' => $this->catalog->weeklySchedulesForClass((int) $class['id']),
            'sessions' => $this->catalog->upcomingSessions($this->clock->now(), $this->lastBookableDate(), null, (int) $class['id']),
            'pricing' => $this->site->pricingByCategory((int) $class['category_id'])[0] ?? null,
        ]);
    }

    public function join(string $slug): Response
    {
        $class = $this->catalog->classBySlug($slug) ?? throw new NotFoundHttpException();
        $hasAccess = $this->memberships->hasCurrentOrFutureAccess($this->currentUserId(), (int) $class['category_id'], $this->clock->today());

        if ($hasAccess) {
            return $this->redirect($this->urls->route('member.schedule', ['class' => $class['slug']]));
        }

        $this->flash('success', __('public.classes.choose_plan_first', ['category' => $class['category_name']]));

        return $this->redirect($this->urls->route('member.memberships', ['category' => $class['category_slug']]) . '#' . $class['category_slug']);
    }

    private function selectedCategory(array $categories, mixed $slug): ?array
    {
        foreach ($categories as $category) {
            if (is_string($slug) && $category['slug'] === $slug) {
                return $category;
            }
        }

        return null;
    }

    private function lastBookableDate(): DateTimeImmutable
    {
        return $this->clock->today()->modify('+' . (int) $this->config->get('classes.generation_days_ahead', 7) . ' days');
    }
}
