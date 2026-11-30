<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Enums\RegistrationStatus;
use App\Models\ClassRegistrationModel;
use App\Models\GymClassModel;
use DateTimeImmutable;

final class ClassRegistrationController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(
        private readonly ClassRegistrationModel $registrations,
        private readonly GymClassModel $classes,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $statuses = array_merge(RegistrationStatus::values(), [ClassRegistrationModel::STATUS_COMPLETED]);
        $status = in_array($request->query('status'), $statuses, true) ? (string) $request->query('status') : null;
        $date = $this->validDate($request->query('date'));
        $classId = filter_var($request->query('class'), FILTER_VALIDATE_INT) ?: null;
        $search = is_string($request->query('q')) ? mb_substr(trim((string) $request->query('q')), 0, 100) : '';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));
        $now = $this->clock->now();

        return $this->view('admin/registrations/index', [
            'title' => __('registrations.admin.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('registrations.admin.title')],
            ],
            'filters' => ['status' => $status ?? '', 'date' => $date ?? '', 'class' => $classId, 'q' => $search],
            'statuses' => $statuses,
            'classOptions' => array_column($this->classes->query()->select('id', 'name')->orderBy('name')->get(), 'name', 'id'),
            'paginator' => $this->registrations->paginate($this->registrations->adminListQuery($now, $date, $classId, $status, $search), $page, self::PER_PAGE),
            'now' => $now->format('Y-m-d H:i:s'),
        ]);
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
