<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Services\Report\AdminDashboardService;

final class DashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboard)
    {
    }

    public function index(): Response
    {
        return $this->view('admin/dashboard', array_merge(['title' => __('ui.admin_nav.dashboard')], $this->dashboard->summary()));
    }
}
