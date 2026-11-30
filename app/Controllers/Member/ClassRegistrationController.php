<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Models\ClassRegistrationModel;
use App\Services\Classes\ClassRegistrationService;

final class ClassRegistrationController extends Controller
{
    private const HISTORY_PER_PAGE = 10;

    public function __construct(
        private readonly ClassRegistrationService $registrations,
        private readonly ClassRegistrationModel $model,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->currentUserId();
        $now = $this->clock->now();
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        $upcoming = array_map(fn (array $registration): array => $registration + ['can_cancel' => $this->registrations->canCancel($registration)], $this->model->upcomingForUser($userId, $now));

        return $this->view('member/classes', [
            'title' => __('registrations.my_classes.title'),
            'upcoming' => $upcoming,
            'history' => $this->model->paginate($this->model->historyForUserQuery($userId, $now), $page, self::HISTORY_PER_PAGE),
            'now' => $now->format('Y-m-d H:i:s'),
        ]);
    }

    public function store(string $sessionId): Response
    {
        $this->registrations->register($this->currentUserId(), (int) $sessionId);
        $this->flash('success', __('registrations.registered'));

        return $this->redirectToRoute('member.classes');
    }

    public function cancel(string $registrationId): Response
    {
        $this->registrations->cancel($this->currentUserId(), (int) $registrationId);
        $this->flash('success', __('registrations.cancelled'));

        return $this->redirectToRoute('member.classes');
    }
}
