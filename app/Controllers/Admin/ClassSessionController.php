<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Models\ClassRegistrationModel;
use App\Models\ClassSessionModel;
use App\Models\GymClassModel;
use App\Models\InstructorModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Classes\ClassSessionService;
use App\Validators\Admin\ReasonValidator;
use App\Validators\Admin\SessionCapacityValidator;
use App\Validators\Admin\SessionInstructorValidator;
use DateTimeImmutable;

final class ClassSessionController extends Controller
{
    private const STATES = [ClassSessionModel::FILTER_UPCOMING, ClassSessionModel::FILTER_COMPLETED, ClassSessionModel::FILTER_CANCELLED];

    public function __construct(
        private readonly ClassSessionService $sessions,
        private readonly ClassSessionModel $model,
        private readonly ClassRegistrationModel $registrations,
        private readonly GymClassModel $classes,
        private readonly InstructorModel $instructors,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->generator->ensureFresh();

        $date = $this->validDate($request->query('date')) ?? $this->clock->today()->format('Y-m-d');
        $state = in_array($request->query('state'), self::STATES, true) ? (string) $request->query('state') : '';
        $classId = filter_var($request->query('class'), FILTER_VALIDATE_INT) ?: null;
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        $selectedDate = new DateTimeImmutable($date, $this->clock->now()->getTimezone());

        return $this->view('admin/sessions/index', [
            'title' => __('sessions.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => ['date' => $date, 'state' => $state, 'class' => $classId, 'page' => $page],
            'previousDate' => $selectedDate->modify('-1 day')->format('Y-m-d'),
            'nextDate' => $selectedDate->modify('+1 day')->format('Y-m-d'),
            'classOptions' => array_column($this->classes->query()->select('id', 'name')->orderBy('name')->get(), 'name', 'id'),
            'paginator' => $this->model->paginate($this->model->listQuery($date, $classId, $state !== '' ? $state : null, $this->clock->now()), $page, 50),
            'now' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
    }

    public function show(string $id): Response
    {
        $session = $this->sessions->find((int) $id);

        return $this->view('admin/sessions/show', [
            'title' => $session['class_name'],
            'breadcrumbs' => $this->breadcrumbs($session['class_name']),
            'session' => $session,
            'isCompleted' => $this->sessions->isCompleted($session),
            'participants' => $this->registrations->participantsOf((int) $id),
            'instructorOptions' => $this->instructors->options((int) $session['instructor_id']),
        ]);
    }

    public function changeInstructor(Request $request, SessionInstructorValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->sessions->changeInstructor((int) $id, (int) $data['instructor_id']);
        $this->flash('success', __('sessions.instructor_changed'));

        return $this->redirectToRoute('admin.sessions.show', ['id' => $id]);
    }

    public function changeCapacity(Request $request, SessionCapacityValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $this->sessions->changeCapacity((int) $id, (int) $data['capacity']);
        $this->flash('success', __('sessions.capacity_changed'));

        return $this->redirectToRoute('admin.sessions.show', ['id' => $id]);
    }

    public function cancel(Request $request, ReasonValidator $validator, string $id): Response
    {
        $data = $this->validateWith($request, $validator);
        $affected = $this->sessions->cancel((int) $id, $data['reason'], $this->currentUserId());
        $this->flash('success', __('sessions.cancelled', ['count' => $affected]));

        return $this->redirectToRoute('admin.sessions.show', ['id' => $id]);
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function breadcrumbs(?string $current = null): array
    {
        $items = [
            ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
            ['label' => __('sessions.title'), 'href' => $current !== null ? route('admin.sessions.index') : null],
        ];

        if ($current !== null) {
            $items[] = ['label' => $current];
        }

        return $items;
    }
}
