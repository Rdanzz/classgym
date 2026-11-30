<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\ActorRole;
use App\Models\ActivityLogModel;
use DateTimeImmutable;

final class ActivityLogController extends Controller
{
    private const PER_PAGE = 30;

    public function __construct(private readonly ActivityLogModel $logs)
    {
    }

    public function index(Request $request): Response
    {
        $role = in_array($request->query('role'), ActorRole::values(), true) ? (string) $request->query('role') : null;
        $actions = $this->logs->distinctActions();
        $action = in_array($request->query('action'), $actions, true) ? (string) $request->query('action') : null;
        $actor = is_string($request->query('actor')) ? mb_substr(trim((string) $request->query('actor')), 0, 100) : '';
        $from = $this->validDate($request->query('from'));
        $to = $this->validDate($request->query('to'));
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('admin/activity-logs/index', [
            'title' => __('activity.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('activity.title')],
            ],
            'filters' => ['role' => $role ?? '', 'action' => $action ?? '', 'actor' => $actor, 'from' => $from ?? '', 'to' => $to ?? ''],
            'actions' => $actions,
            'paginator' => $this->logs->paginate($this->logs->adminListQuery($role, $action, $actor, $from, $to), $page, self::PER_PAGE),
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
