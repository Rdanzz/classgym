<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\TestimonialStatus;
use App\Models\TestimonialModel;
use App\Services\Content\TestimonialService;
use App\Validators\Admin\ReasonValidator;

final class TestimonialController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly TestimonialService $testimonials,
        private readonly TestimonialModel $model,
    ) {
    }

    public function index(Request $request): Response
    {
        $requested = $request->query('status', TestimonialStatus::Pending->value);
        $status = in_array($requested, TestimonialStatus::values(), true) ? (string) $requested : null;
        $featuredOnly = $request->query('featured') === '1';
        $search = is_string($request->query('q')) ? mb_substr(trim((string) $request->query('q')), 0, 100) : '';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('admin/testimonials/index', [
            'title' => __('testimonials.admin.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('testimonials.admin.title')],
            ],
            'filters' => ['status' => $status ?? '', 'featured' => $featuredOnly, 'q' => $search],
            'paginator' => $this->model->paginate($this->model->adminListQuery($status, $featuredOnly, $search), $page, self::PER_PAGE),
        ]);
    }

    public function approve(string $id): Response
    {
        $this->testimonials->approve((int) $id, $this->currentUserId());
        $this->flash('success', __('testimonials.admin.approved'));

        return $this->back();
    }

    public function reject(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->testimonials->reject((int) $id, $this->currentUserId(), $data['reason']);
        $this->flash('success', __('testimonials.admin.rejected'));

        return $this->back();
    }

    public function feature(string $id): Response
    {
        $featured = $this->testimonials->toggleFeatured((int) $id);
        $this->flash('success', __($featured ? 'testimonials.admin.featured_done' : 'testimonials.admin.unfeatured'));

        return $this->back();
    }
}
