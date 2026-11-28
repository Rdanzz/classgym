<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Http\Response;

final class HomeController extends Controller
{
    public function index(): Response
    {
        return $this->view('public/home');
    }
}
