<?php

declare(strict_types=1);

use App\Controllers\Dev\FoundationCheckController;
use App\Controllers\Public\HomeController;
use App\Core\Routing\Router;

$router->get('/', [HomeController::class, 'index'])->name('home');

if (config('app.env') === 'local') {
    $router->group(['prefix' => '/_dev'], function (Router $router): void {
        $router->get('/foundation', [FoundationCheckController::class, 'show'])->name('dev.foundation');
        $router->post('/foundation', [FoundationCheckController::class, 'submit'])->name('dev.foundation.submit');
        $router->get('/error/{status:401|403|404|419|422|429|500}', [FoundationCheckController::class, 'error'])->name('dev.error');
    });
}
