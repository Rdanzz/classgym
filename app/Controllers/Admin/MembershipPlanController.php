<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\ClassCategoryModel;
use App\Models\MembershipPlanModel;
use App\Services\MasterData\MasterDataService;
use App\Services\MasterData\MembershipPlanService;
use App\Validators\Admin\MembershipPlanValidator;

final class MembershipPlanController extends MasterDataController
{
    public function __construct(
        private readonly MembershipPlanService $plans,
        private readonly MembershipPlanModel $model,
        private readonly ClassCategoryModel $categories,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $categoryId = filter_var($request->query('category'), FILTER_VALIDATE_INT) ?: null;
        $filters['category'] = $categoryId;

        return $this->view('admin/plans/index', [
            'title' => __('admin.plans.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'categoryOptions' => $this->categories->options(),
            'paginator' => $this->model->paginate($this->model->listQuery($categoryId, $this->activeFilter($filters)), $filters['page'], 30),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request, MembershipPlanValidator $validator): Response
    {
        $this->plans->create($this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.plans.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->plans->find((int) $id));
    }

    public function update(Request $request, MembershipPlanValidator $validator, string $id): Response
    {
        $this->plans->update((int) $id, $this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.updated'));

        return $this->redirectToRoute('admin.plans.index');
    }

    protected function service(): MasterDataService
    {
        return $this->plans;
    }

    protected function routePrefix(): string
    {
        return 'admin.plans';
    }

    protected function langPrefix(): string
    {
        return 'admin.plans';
    }

    private function form(?array $plan): Response
    {
        $heading = __($plan === null ? 'admin.plans.create' : 'admin.plans.edit');
        $durations = [];

        foreach (MembershipPlanService::DURATIONS as $months) {
            $durations[$months] = __('ui.pricing.months', ['count' => $months]);
        }

        return $this->view('admin/plans/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'plan' => $plan,
            'categoryOptions' => $this->categories->options($plan !== null ? (int) $plan['category_id'] : null),
            'durations' => $durations,
        ]);
    }
}
