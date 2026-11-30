<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Response;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        return $this->view('admin/dashboard', ['title' => __('ui.admin_nav.dashboard')]);
    }
}
