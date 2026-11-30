<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\NotFoundHttpException;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Support\Clock;
use App\Models\ClassCategoryModel;
use App\Services\Report\CsvExporter;
use App\Services\Report\MemberReportService;
use App\Services\Report\PdfExporter;
use App\Services\Report\RegistrationReportService;
use App\Services\Report\ReportFilter;
use App\Services\Report\RevenueReportService;
use App\Services\System\ActivityLogger;

final class ReportController extends Controller
{
    private const FORMATS = ['csv', 'pdf'];

    public function __construct(
        private readonly RevenueReportService $revenue,
        private readonly MemberReportService $members,
        private readonly RegistrationReportService $registrations,
        private readonly CsvExporter $csv,
        private readonly PdfExporter $pdf,
        private readonly ClassCategoryModel $categories,
        private readonly ActivityLogger $activity,
        private readonly Clock $clock,
    ) {
    }

    public function revenue(Request $request): Response
    {
        return $this->page('revenue', $this->filter($request));
    }

    public function members(Request $request): Response
    {
        return $this->page('members', $this->filter($request));
    }

    public function registrations(Request $request): Response
    {
        return $this->page('registrations', $this->filter($request));
    }

    public function export(Request $request, string $report): Response
    {
        $format = $request->query('format');

        if (!in_array($format, self::FORMATS, true) || !in_array($report, ['revenue', 'members', 'registrations'], true)) {
            throw new NotFoundHttpException();
        }

        $filter = $this->filter($request);
        $data = $this->data($report, $filter);
        $filename = 'laporan-' . $report . '-' . $filter->fromDate() . '-' . $filter->toDate();

        $this->activity->log('report.exported', 'Export laporan ' . $report . ' (' . strtoupper((string) $format) . ').', null, null, [
            'from' => $filter->fromDate(),
            'to' => $filter->toDate(),
            'category_id' => $filter->categoryId,
        ]);

        return $format === 'csv'
            ? $this->csv->export($filename, $this->csvSections($report, $data))
            : $this->pdf->export($filename, 'pdf/report-' . $report, $data);
    }

    private function page(string $report, ReportFilter $filter): Response
    {
        return $this->view('admin/reports/' . $report, array_merge($this->data($report, $filter), [
            'title' => __('reports.' . $report . '.title'),
            'breadcrumbs' => [
                ['label' => __('ui.admin_nav.admin_panel'), 'href' => route('admin.dashboard')],
                ['label' => __('reports.' . $report . '.title')],
            ],
            'report' => $report,
            'categoryOptions' => array_column($this->categories->query()->select('id', 'name')->orderBy('sort_order')->orderBy('name')->get(), 'name', 'id'),
        ]));
    }

    private function data(string $report, ReportFilter $filter): array
    {
        $base = [
            'filter' => $filter,
            'categoryName' => $filter->categoryId !== null ? $this->categories->find($filter->categoryId)['name'] ?? null : null,
        ];

        return match ($report) {
            'revenue' => $base + [
                'cash' => $this->revenue->cashReceived($filter),
                'periods' => $this->revenue->perPeriod($filter),
            ],
            'members' => $base + [
                'activeByCategory' => $this->members->activeByCategory($this->clock->today(), $filter->categoryId),
                'activeTotal' => $this->members->activeMemberCount($this->clock->today(), $filter->categoryId),
                'monthly' => $this->members->monthly($filter, $this->clock->today()),
            ],
            'registrations' => $base + $this->registrationData($filter),
        };
    }

    private function registrationData(ReportFilter $filter): array
    {
        $perClass = $this->registrations->perClass($filter);

        return [
            'perClass' => $perClass,
            'perSession' => $this->registrations->perSession($filter),
            'totals' => $this->registrations->totals($perClass),
        ];
    }

    private function csvSections(string $report, array $data): array
    {
        return match ($report) {
            'revenue' => [
                [
                    'title' => __('reports.revenue.cash_title'),
                    'headers' => [__('reports.columns.month'), __('reports.columns.transactions'), __('reports.columns.amount')],
                    'rows' => array_map(static fn (array $row): array => [$row['month'], $row['count'], $row['amount']], $data['cash']['monthly']),
                ],
                [
                    'title' => __('reports.revenue.by_category'),
                    'headers' => [__('reports.columns.category'), __('reports.columns.transactions'), __('reports.columns.amount')],
                    'rows' => array_map(static fn (array $row): array => [$row['label'], $row['count'], $row['amount']], $data['cash']['by_category']),
                ],
                [
                    'title' => __('reports.revenue.by_duration'),
                    'headers' => [__('reports.columns.duration'), __('reports.columns.transactions'), __('reports.columns.amount')],
                    'rows' => array_map(static fn (array $row): array => [__('ui.pricing.months', ['count' => (int) $row['months']]), $row['count'], $row['amount']], $data['cash']['by_duration']),
                ],
                [
                    'title' => __('reports.revenue.period_title'),
                    'headers' => [__('reports.columns.month'), __('reports.columns.periods'), __('reports.columns.amount')],
                    'rows' => array_map(static fn (array $row): array => [$row['month'], $row['count'], $row['amount']], $data['periods']['monthly']),
                ],
            ],
            'members' => [
                [
                    'title' => __('reports.members.active_title'),
                    'headers' => [__('reports.columns.category'), __('reports.columns.active_members')],
                    'rows' => array_map(static fn (array $row): array => [$row['label'], $row['count']], $data['activeByCategory']),
                ],
                [
                    'title' => __('reports.members.monthly_title'),
                    'headers' => [__('reports.columns.month'), __('reports.columns.new_members'), __('reports.columns.expired')],
                    'rows' => array_map(static fn (array $row): array => [$row['month'], $row['new'], $row['expired']], $data['monthly']),
                ],
            ],
            'registrations' => [
                [
                    'title' => __('reports.registrations.per_class_title'),
                    'headers' => [__('reports.columns.class'), __('reports.columns.category'), __('reports.columns.sessions'), __('reports.columns.capacity'), __('reports.columns.registered'), __('reports.columns.fill_rate'), __('reports.columns.cancelled_by_member'), __('reports.columns.cancelled_by_gym')],
                    'rows' => array_map(static fn (array $row): array => [$row['class_name'], $row['category_name'], $row['sessions'], $row['capacity'], $row['registered'], $row['fill_rate'], $row['cancelled_by_member'], $row['cancelled_by_gym']], $data['perClass']),
                ],
                [
                    'title' => __('reports.registrations.per_session_title'),
                    'headers' => [__('reports.columns.session'), __('reports.columns.class'), __('reports.columns.capacity'), __('reports.columns.registered'), __('reports.columns.fill_rate'), __('reports.columns.cancelled')],
                    'rows' => array_map(static fn (array $row): array => [$row['starts_at'], $row['class_name'], $row['capacity'], $row['registered'], $row['fill_rate'], $row['cancelled']], $data['perSession']),
                ],
            ],
        };
    }

    private function filter(Request $request): ReportFilter
    {
        return ReportFilter::fromInput($request->query('from'), $request->query('to'), $request->query('category'), $this->clock->today());
    }
}
