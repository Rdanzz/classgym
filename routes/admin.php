<?php

declare(strict_types=1);

use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\ActivityLogController;
use App\Controllers\Admin\AdminUserController;
use App\Controllers\Admin\BankAccountController;
use App\Controllers\Admin\ClassCategoryController;
use App\Controllers\Admin\ClassRegistrationController;
use App\Controllers\Admin\ClassScheduleController;
use App\Controllers\Admin\ClassSessionController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\GymClassController;
use App\Controllers\Admin\GymSettingController;
use App\Controllers\Admin\InstructorController;
use App\Controllers\Admin\MemberController;
use App\Controllers\Admin\MembershipController;
use App\Controllers\Admin\MembershipPlanController;
use App\Controllers\Admin\PaymentController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\TestimonialController;
use App\Core\Routing\Router;

$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin', 'no-cache']], function (Router $router): void {
    $router->get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    $router->resource('/categories', ClassCategoryController::class, 'admin.categories');
    $router->resource('/instructors', InstructorController::class, 'admin.instructors');
    $router->resource('/classes', GymClassController::class, 'admin.classes');
    $router->resource('/plans', MembershipPlanController::class, 'admin.plans');
    $router->resource('/bank-accounts', BankAccountController::class, 'admin.bank-accounts');
    $router->resource('/schedules', ClassScheduleController::class, 'admin.schedules');

    $router->get('/sessions', [ClassSessionController::class, 'index'])->name('admin.sessions.index');
    $router->get('/sessions/{id:\d+}', [ClassSessionController::class, 'show'])->name('admin.sessions.show');
    $router->post('/sessions/{id:\d+}/instructor', [ClassSessionController::class, 'changeInstructor'])->name('admin.sessions.instructor');
    $router->post('/sessions/{id:\d+}/capacity', [ClassSessionController::class, 'changeCapacity'])->name('admin.sessions.capacity');
    $router->post('/sessions/{id:\d+}/cancel', [ClassSessionController::class, 'cancel'])->name('admin.sessions.cancel');

    $router->get('/payments', [PaymentController::class, 'index'])->name('admin.payments.index');
    $router->get('/payments/{id:\d+}', [PaymentController::class, 'show'])->name('admin.payments.show');
    $router->get('/payments/{id:\d+}/proofs/{attempt:[1-3]}', [PaymentController::class, 'proof'])->name('admin.payments.proofs.show');
    $router->post('/payments/{id:\d+}/approve', [PaymentController::class, 'approve'])->name('admin.payments.approve');
    $router->post('/payments/{id:\d+}/reject', [PaymentController::class, 'reject'])->name('admin.payments.reject');

    $router->get('/registrations', [ClassRegistrationController::class, 'index'])->name('admin.registrations.index');

    $router->get('/memberships', [MembershipController::class, 'index'])->name('admin.memberships.index');
    $router->get('/memberships/{id:\d+}', [MembershipController::class, 'show'])->name('admin.memberships.show');
    $router->post('/memberships/{id:\d+}/suspend', [MembershipController::class, 'suspend'])->name('admin.memberships.suspend');
    $router->post('/memberships/{id:\d+}/reactivate', [MembershipController::class, 'reactivate'])->name('admin.memberships.reactivate');

    $router->get('/members', [MemberController::class, 'index'])->name('admin.members.index');
    $router->get('/members/{id:\d+}', [MemberController::class, 'show'])->name('admin.members.show');
    $router->get('/members/{id:\d+}/photo', [MemberController::class, 'photo'])->name('admin.members.photo');
    $router->post('/members/{id:\d+}/deactivate', [MemberController::class, 'deactivate'])->name('admin.members.deactivate');
    $router->post('/members/{id:\d+}/activate', [MemberController::class, 'activate'])->name('admin.members.activate');
    $router->post('/members/{id:\d+}/gender', [MemberController::class, 'gender'])->name('admin.members.gender');

    $router->get('/testimonials', [TestimonialController::class, 'index'])->name('admin.testimonials.index');
    $router->post('/testimonials/{id:\d+}/approve', [TestimonialController::class, 'approve'])->name('admin.testimonials.approve');
    $router->post('/testimonials/{id:\d+}/reject', [TestimonialController::class, 'reject'])->name('admin.testimonials.reject');
    $router->post('/testimonials/{id:\d+}/feature', [TestimonialController::class, 'feature'])->name('admin.testimonials.feature');

    $router->get('/settings', [GymSettingController::class, 'edit'])->name('admin.settings.edit');
    $router->post('/settings', [GymSettingController::class, 'update'])->middleware('throttle:upload')->name('admin.settings.update');

    $router->get('/admins', [AdminUserController::class, 'index'])->name('admin.admins.index');
    $router->get('/admins/create', [AdminUserController::class, 'create'])->name('admin.admins.create');
    $router->post('/admins', [AdminUserController::class, 'store'])->name('admin.admins.store');
    $router->post('/admins/{id:\d+}/deactivate', [AdminUserController::class, 'deactivate'])->name('admin.admins.deactivate');
    $router->post('/admins/{id:\d+}/activate', [AdminUserController::class, 'activate'])->name('admin.admins.activate');
    $router->post('/admins/{id:\d+}/reset-password', [AdminUserController::class, 'resetPassword'])->name('admin.admins.reset-password');

    $router->get('/reports/revenue', [ReportController::class, 'revenue'])->name('admin.reports.revenue');
    $router->get('/reports/members', [ReportController::class, 'members'])->name('admin.reports.members');
    $router->get('/reports/registrations', [ReportController::class, 'registrations'])->name('admin.reports.registrations');
    $router->get('/reports/{report:revenue|members|registrations}/export', [ReportController::class, 'export'])->name('admin.reports.export');

    $router->get('/activity-logs', [ActivityLogController::class, 'index'])->name('admin.activity-logs.index');

    $router->get('/account', [AccountController::class, 'show'])->name('admin.account');
    $router->post('/account/password', [AccountController::class, 'updatePassword'])->name('admin.account.password');
});
