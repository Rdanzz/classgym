<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Response;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        return $this->view('member/dashboard', ['title' => __('ui.nav.dashboard')]);
    }
}
