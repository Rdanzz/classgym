<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\AdminUserService;
use App\Validators\Admin\AdminPasswordResetValidator;
use App\Validators\Admin\AdminUserValidator;
use App\Validators\Admin\ReasonValidator;

final class AdminUserController extends Controller
{
    public function __construct(private readonly AdminUserService $admins)
    {
    }

    public function index(): Response
    {
        return $this->view('admin/admins/index', [
            'title' => __('admin.admins.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'admins' => $this->admins->list(),
            'currentAdminId' => $this->currentUserId(),
        ]);
    }

    public function create(): Response
    {
        return $this->view('admin/admins/create', [
            'title' => __('admin.admins.create'),
            'breadcrumbs' => $this->breadcrumbs(__('admin.admins.create')),
        ]);
    }

    public function store(Request $request, AdminUserValidator $validator): Response
    {
        $this->admins->create($this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.admins.index');
    }

    public function deactivate(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);

        $this->admins->deactivate((int) $id, $this->currentUserId(), $data['reason']);
        $this->flash('success', __('admin.common.deactivated'));

        return $this->redirectToRoute('admin.admins.index');
    }

    public function activate(string $id): Response
    {
        $this->admins->activate((int) $id);
        $this->flash('success', __('admin.common.activated'));

        return $this->redirectToRoute('admin.admins.index');
    }

    public function resetPassword(Request $request, AdminPasswordResetValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);

        $this->admins->resetPassword((int) $id, $this->currentUserId(), $data['password']);
        $this->flash('success', __('admin.admins.password_reset'));

        return $this->redirectToRoute('admin.admins.index');
    }

    private function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __('admin.admins.title'), 'href' => $current !== null ? route('admin.admins.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
