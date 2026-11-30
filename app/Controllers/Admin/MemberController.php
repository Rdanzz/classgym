<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\FileResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\Gender;
use App\Models\PaymentModel;
use App\Models\UserModel;
use App\Services\Member\MemberAdminService;
use App\Services\Member\ProfileService;
use App\Services\Membership\MembershipService;
use App\Validators\Admin\GenderValidator;
use App\Validators\Admin\ReasonValidator;

final class MemberController extends Controller
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly MemberAdminService $members,
        private readonly MembershipService $memberships,
        private readonly PaymentModel $payments,
        private readonly UserModel $users,
        private readonly ProfileService $profiles,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? (string) $request->query('status') : null;
        $search = is_string($request->query('q')) ? mb_substr(trim((string) $request->query('q')), 0, 100) : '';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        $query = $this->members->listQuery($search, $status);

        return $this->view('admin/members/index', [
            'title' => __('members.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => ['status' => $status ?? '', 'q' => $search],
            'paginator' => $this->users->paginate($query, $page, self::PER_PAGE),
        ]);
    }

    public function show(string $id): Response
    {
        $member = $this->members->find((int) $id);
        $this->members->recordHealthNotesAccess($member);

        return $this->view('admin/members/show', [
            'title' => $member['name'],
            'breadcrumbs' => $this->breadcrumbs($member['name']),
            'member' => $member,
            'memberships' => $this->memberships->forUser((int) $id),
            'payments' => $this->payments->forUserQuery((int) $id)->limit(10)->get(),
            'genderOptions' => array_combine(Gender::values(), array_map(static fn (Gender $gender): string => $gender->label(), Gender::cases())),
        ]);
    }

    public function photo(string $id): Response
    {
        $this->members->find((int) $id);
        $file = $this->profiles->photoFile((int) $id) ?? throw new NotFoundHttpException();

        return new FileResponse($file['path'], $file['mime'], 'member-photo');
    }

    public function deactivate(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $cancelled = $this->members->deactivate((int) $id, $data['reason']);
        $this->flash('success', __('members.deactivated', ['count' => $cancelled]));

        return $this->redirectToRoute('admin.members.show', ['id' => $id]);
    }

    public function activate(string $id): Response
    {
        $this->members->activate((int) $id);
        $this->flash('success', __('members.activated'));

        return $this->redirectToRoute('admin.members.show', ['id' => $id]);
    }

    public function gender(Request $request, GenderValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->members->changeGender((int) $id, Gender::from($data['gender']));
        $this->flash('success', __('members.gender_changed'));

        return $this->redirectToRoute('admin.members.show', ['id' => $id]);
    }

    private function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __('members.title'), 'href' => $current !== null ? route('admin.members.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
