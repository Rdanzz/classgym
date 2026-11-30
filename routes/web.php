<?php

declare(strict_types=1);

use App\Controllers\Auth\EmailVerificationController;
use App\Controllers\Auth\ForgotPasswordController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\LogoutController;
use App\Controllers\Auth\RegisterController;
use App\Controllers\Auth\ResetPasswordController;
use App\Controllers\Public\ClassCatalogController;
use App\Controllers\Public\HomeController;
use App\Controllers\Public\MediaController;
use App\Controllers\Public\PageController;
use App\Controllers\Public\ScheduleController;
use App\Core\Routing\Router;
use App\Services\Auth\TokenGenerator;

$router->get('/', [HomeController::class, 'index'])->name('home');
$router->get('/about', [PageController::class, 'about'])->name('about');
$router->get('/classes', [ClassCatalogController::class, 'index'])->name('classes.index');
$router->get('/classes/{slug:[a-z0-9-]+}', [ClassCatalogController::class, 'show'])->name('classes.show');
$router->get('/classes/{slug:[a-z0-9-]+}/join', [ClassCatalogController::class, 'join'])
    ->middleware(['auth', 'role:member', 'verified', 'profile.complete'])
    ->name('classes.join');
$router->get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
$router->get('/instructors', [PageController::class, 'instructors'])->name('instructors');
$router->get('/pricing', [PageController::class, 'pricing'])->name('pricing');
$router->get('/contact', [PageController::class, 'contact'])->name('contact');
$router->get('/media/testimonials/{testimonialId:\d+}', [MediaController::class, 'testimonialPhoto'])->name('media.testimonial');
$router->get('/media/{path:' . MediaController::PATH_PATTERN . '}', [MediaController::class, 'show'])->name('media.public');

$router->group(['middleware' => ['guest', 'no-cache']], function (Router $router): void {
    $router->get('/login', [LoginController::class, 'show'])->name('login');
    $router->post('/login', [LoginController::class, 'attempt'])->name('login.attempt');
    $router->get('/register', [RegisterController::class, 'show'])->name('register');
    $router->post('/register', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');
    $router->get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    $router->post('/forgot-password', [ForgotPasswordController::class, 'send'])->middleware('throttle:password-reset')->name('password.email');
    $router->get('/reset-password/{token:' . TokenGenerator::TOKEN_PATTERN . '}', [ResetPasswordController::class, 'show'])->name('password.reset');
    $router->post('/reset-password', [ResetPasswordController::class, 'update'])->name('password.update');
});

$router->get('/email/verify/{token:' . TokenGenerator::TOKEN_PATTERN . '}', [EmailVerificationController::class, 'verify'])
    ->middleware('no-cache')
    ->name('verification.verify');

$router->group(['middleware' => ['auth']], function (Router $router): void {
    $router->post('/logout', [LogoutController::class, 'destroy'])->name('logout');
    $router->post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:verification')
        ->name('verification.send');
});
