<?php

declare(strict_types=1);

use App\Controllers\Member\CheckoutController;
use App\Controllers\Member\ClassRegistrationController;
use App\Controllers\Member\DashboardController;
use App\Controllers\Member\EmailChangeController;
use App\Controllers\Member\MemberScheduleController;
use App\Controllers\Member\MembershipController;
use App\Controllers\Member\NotificationController;
use App\Controllers\Member\PasswordController;
use App\Controllers\Member\PaymentController;
use App\Controllers\Member\PaymentProofController;
use App\Controllers\Member\ProfileController;
use App\Controllers\Member\TestimonialController;
use App\Core\Routing\Router;

$router->group(['prefix' => '/member', 'middleware' => ['auth', 'role:member', 'no-cache']], function (Router $router): void {
    $router->get('/dashboard', [DashboardController::class, 'index'])->name('member.dashboard');

    $router->get('/profile', [ProfileController::class, 'show'])->name('member.profile');
    $router->post('/profile', [ProfileController::class, 'update'])->name('member.profile.update');
    $router->get('/profile/complete', [ProfileController::class, 'complete'])->name('member.profile.complete');
    $router->post('/profile/complete', [ProfileController::class, 'storeCompletion'])->name('member.profile.complete.store');
    $router->get('/profile/photo', [ProfileController::class, 'showPhoto'])->name('member.profile.photo.show');
    $router->post('/profile/photo', [ProfileController::class, 'updatePhoto'])->middleware('throttle:upload')->name('member.profile.photo');

    $router->post('/password', [PasswordController::class, 'update'])->name('member.password.update');
    $router->post('/email', [EmailChangeController::class, 'update'])->middleware('throttle:verification')->name('member.email.update');

    $router->get('/memberships', [MembershipController::class, 'index'])->name('member.memberships');
    $router->get('/checkout/{planId:\d+}', [CheckoutController::class, 'show'])->middleware(['verified', 'profile.complete'])->name('member.checkout');
    $router->post('/checkout/{planId:\d+}', [CheckoutController::class, 'store'])->middleware(['verified', 'profile.complete'])->name('member.checkout.store');

    $router->get('/schedule', [MemberScheduleController::class, 'index'])->name('member.schedule');
    $router->post('/sessions/{sessionId:\d+}/register', [ClassRegistrationController::class, 'store'])->middleware('verified')->name('member.sessions.register');
    $router->get('/classes', [ClassRegistrationController::class, 'index'])->name('member.classes');
    $router->post('/registrations/{registrationId:\d+}/cancel', [ClassRegistrationController::class, 'cancel'])->name('member.registrations.cancel');

    $router->get('/testimonial', [TestimonialController::class, 'show'])->name('member.testimonial');
    $router->post('/testimonial', [TestimonialController::class, 'save'])->name('member.testimonial.save');

    $router->get('/notifications', [NotificationController::class, 'index'])->name('member.notifications');
    $router->post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('member.notifications.read-all');
    $router->post('/notifications/{notificationId:\d+}/read', [NotificationController::class, 'read'])->name('member.notifications.read');

    $router->get('/payments', [PaymentController::class, 'index'])->name('member.payments');
    $router->get('/payments/{invoice:[A-Z0-9-]+}', [PaymentController::class, 'show'])->name('member.payments.show');
    $router->post('/payments/{invoice:[A-Z0-9-]+}/proofs', [PaymentProofController::class, 'store'])->middleware(['verified', 'throttle:upload'])->name('member.payments.proofs.store');
    $router->get('/payments/{invoice:[A-Z0-9-]+}/proofs/{attempt:[1-3]}', [PaymentProofController::class, 'show'])->name('member.payments.proofs.show');
    $router->post('/payments/{invoice:[A-Z0-9-]+}/cancel', [PaymentController::class, 'cancel'])->name('member.payments.cancel');
});
