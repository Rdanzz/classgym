<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Services\Member\MemberDashboardService;

final class DashboardController extends Controller
{
    public function __construct(private readonly MemberDashboardService $dashboard)
    {
    }

    public function index(): Response
    {
        return $this->view('member/dashboard', array_merge(['title' => __('ui.nav.dashboard')], $this->dashboard->summary($this->currentUserId())));
    }
}
