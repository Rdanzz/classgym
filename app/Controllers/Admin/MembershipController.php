<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Enums\MembershipStatus;
use App\Models\ClassCategoryModel;
use App\Models\MembershipModel;
use App\Models\PaymentModel;
use App\Services\Membership\MembershipService;
use App\Validators\Admin\ReasonValidator;

final class MembershipController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly MembershipService $memberships,
        private readonly MembershipModel $model,
        private readonly PaymentModel $payments,
        private readonly ClassCategoryModel $categories,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), MembershipStatus::values(), true) ? (string) $request->query('status') : null;
        $categoryId = filter_var($request->query('category'), FILTER_VALIDATE_INT) ?: null;
        $search = is_string($request->query('q')) ? mb_substr(trim((string) $request->query('q')), 0, 100) : '';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('admin/memberships/index', [
            'title' => __('memberships.admin.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => ['status' => $status ?? '', 'category' => $categoryId, 'q' => $search],
            'categoryOptions' => array_column($this->categories->query()->select('id', 'name')->orderBy('sort_order')->orderBy('name')->get(), 'name', 'id'),
            'paginator' => $this->model->paginate($this->model->adminListQuery($this->clock->today(), $status, $categoryId, $search), $page, self::PER_PAGE),
        ]);
    }

    public function show(string $id): Response
    {
        $membership = $this->memberships->find((int) $id);

        return $this->view('admin/memberships/show', [
            'title' => $membership['category_name'] . ' - ' . $membership['member_name'],
            'breadcrumbs' => $this->breadcrumbs($membership['member_name']),
            'membership' => $membership,
            'status' => MembershipService::statusOf($membership),
            'periods' => $this->memberships->periodsOf((int) $id),
            'payments' => $this->payments->forMembership((int) $membership['user_id'], (int) $membership['category_id']),
            'today' => $this->clock->today()->format('Y-m-d'),
        ]);
    }

    public function suspend(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $cancelled = $this->memberships->suspend((int) $id, $this->currentUserId(), $data['reason']);
        $this->flash('success', __('memberships.admin.suspended', ['count' => $cancelled]));

        return $this->redirectToRoute('admin.memberships.show', ['id' => $id]);
    }

    public function reactivate(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->memberships->reactivate((int) $id, $data['reason']);
        $this->flash('success', __('memberships.admin.reactivated'));

        return $this->redirectToRoute('admin.memberships.show', ['id' => $id]);
    }

    private function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __('memberships.admin.title'), 'href' => $current !== null ? route('admin.memberships.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
