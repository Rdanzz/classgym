<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Models\ClassScheduleModel;
use App\Models\GymClassModel;
use App\Models\InstructorModel;
use App\Services\Classes\ClassSessionGenerator;
use App\Services\Classes\ScheduleService;
use App\Services\MasterData\MasterDataService;
use App\Validators\Admin\ScheduleValidator;

final class ClassScheduleController extends MasterDataController
{
    public function __construct(
        private readonly ScheduleService $schedules,
        private readonly ClassScheduleModel $model,
        private readonly GymClassModel $classes,
        private readonly InstructorModel $instructors,
        private readonly ClassSessionGenerator $generator,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->generator->ensureFresh();
        $filters = $this->filters($request);
        $filters['class'] = filter_var($request->query('class'), FILTER_VALIDATE_INT) ?: null;

        return $this->view('admin/schedules/index', [
            'title' => __('schedules.title'),
            'breadcrumbs' => $this->breadcrumbs(),
            'filters' => $filters,
            'classOptions' => $this->classOptions(null),
            'paginator' => $this->model->paginate($this->model->listQuery($filters['class'], $this->activeFilter($filters)), $filters['page'], 30),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function store(Request $request, ScheduleValidator $validator): Response
    {
        $this->schedules->create($this->validateWith($request, $validator));
        $this->flash('success', __('admin.common.created'));

        return $this->redirectToRoute('admin.schedules.index');
    }

    public function edit(string $id): Response
    {
        return $this->form($this->schedules->find((int) $id));
    }

    public function update(Request $request, ScheduleValidator $validator, string $id): Response
    {
        $this->schedules->update((int) $id, $this->validateWith($request, $validator));
        $this->flash('success', __('schedules.updated'));

        return $this->redirectToRoute('admin.schedules.index');
    }

    protected function service(): MasterDataService
    {
        return $this->schedules;
    }

    protected function routePrefix(): string
    {
        return 'admin.schedules';
    }

    protected function langPrefix(): string
    {
        return 'schedules';
    }

    private function form(?array $schedule): Response
    {
        $heading = __($schedule === null ? 'schedules.create' : 'schedules.edit');
        $days = [];

        foreach (ScheduleService::DAYS_OF_WEEK as $day) {
            $days[$day] = __('schedules.days.' . $day);
        }

        return $this->view('admin/schedules/form', [
            'title' => $heading,
            'heading' => $heading,
            'breadcrumbs' => $this->breadcrumbs($heading),
            'schedule' => $schedule,
            'classOptions' => $this->classOptions($schedule !== null ? (int) $schedule['class_id'] : null),
            'instructorOptions' => $this->instructors->options($schedule !== null ? (int) $schedule['instructor_id'] : null),
            'days' => $days,
            'today' => $this->clock->today()->format('Y-m-d'),
        ]);
    }

    private function classOptions(?int $includeId): array
    {
        $query = $this->classes->query()->select('id', 'name')->orderBy('name');

        if ($includeId !== null) {
            $query->whereRaw('`is_active` = 1 OR `id` = ?', [$includeId]);
        } else {
            $query->where('is_active', '=', 1);
        }

        return array_column($query->get(), 'name', 'id');
    }
}
