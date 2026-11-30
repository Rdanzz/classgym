<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\AuthService;
use App\Services\Auth\PasswordService;
use App\Validators\Member\PasswordUpdateValidator;

final class AccountController extends Controller
{
    public function __construct(
        private readonly PasswordService $passwords,
        private readonly AuthService $auth,
    ) {
    }

    public function show(): Response
    {
        return $this->view('admin/account/show', [
            'title' => __('admin.account.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('admin.account.title')],
            ],
            'admin' => $this->auth->user(),
        ]);
    }

    public function updatePassword(Request $request, PasswordUpdateValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $user = $this->passwords->change($this->currentUserId(), $data['current_password'], $data['password']);

        $this->auth->login($user);
        $this->flash('success', __('profile.password.updated'));

        return $this->redirectToRoute('admin.account');
    }
}
