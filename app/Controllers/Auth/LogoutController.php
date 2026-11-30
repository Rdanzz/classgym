<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Services\Auth\AuthService;

final class LogoutController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function destroy(): Response
    {
        $this->auth->logout();
        $this->flash('success', __('auth.logged_out'));

        return $this->redirectToRoute('home');
    }
}
