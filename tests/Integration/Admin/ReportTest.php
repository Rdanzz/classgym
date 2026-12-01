<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Services\Payment\PaymentVerificationService;
use App\Services\Report\ReportFilter;
use App\Services\Report\RevenueReportService;
use DateTimeImmutable;
use DateTimeZone;

final class ReportTest extends AdminTestCase
{
    private const NOW = '2026-12-15 10:00:00';

    private int $yogaId;

    private int $pilatesId;

    private int $memberId;

    private int $otherMemberId;

    protected function frozenAt(): ?string
    {
        return self::NOW;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->yogaId = $this->factory->category(['name' => 'Yoga Report']);
        $this->pilatesId = $this->factory->category(['name' => 'Pilates Report']);
        $this->memberId = $this->createMember('ayu@example.test', ['name' => 'Ayu Lestari']);
        $this->otherMemberId = $this->createMember('rina@example.test', ['name' => 'Rina Hidayati']);

        $this->approveAt('2026-10-10 09:00:00', $this->memberId, $this->yogaId, 3, 900000);
        $this->approveAt('2026-12-05 09:00:00', $this->otherMemberId, $this->pilatesId, 1, 450000);
        $this->approveAt('2026-12-10 09:00:00', $this->memberId, $this->yogaId, 1, 350000);
        $this->clock->setTo($this->date(self::NOW));
    }

    public function testCashReceivedAlwaysMatchesPerPeriodRevenueForTheWholeRange(): void
    {
        $service = $this->container->make(RevenueReportService::class);
        $totals = $service->allTimeTotals();
        $wide = new ReportFilter($this->date('2026-01-01'), $this->date('2027-12-31'), null);

        $this->assertSame(1700000, $totals['cash_received']);
        $this->assertSame($totals['cash_received'], $totals['per_period']);
        $this->assertSame($service->cashReceived($wide)['total'], $service->perPeriod($wide)['total']);
        $this->assertSame(5, $service->perPeriod($wide)['count']);
    }

    public function testDateAndCategoryFiltersProduceCorrectTotals(): void
    {
        $service = $this->container->make(RevenueReportService::class);
        $december = new ReportFilter($this->date('2026-12-01'), $this->date('2026-12-31'), null);
        $decemberYoga = new ReportFilter($this->date('2026-12-01'), $this->date('2026-12-31'), $this->yogaId);

        $this->assertSame(800000, $service->cashReceived($december)['total']);
        $this->assertSame(350000, $service->cashReceived($decemberYoga)['total']);
        $this->assertSame(1, $service->cashReceived($decemberYoga)['count']);

        $periodDecember = $service->perPeriod($december);
        $this->assertSame(300000 + 450000, $periodDecember['total']);
        $this->assertSame([['month' => '2026-12', 'count' => 2, 'amount' => 750000]], $periodDecember['monthly']);

        $january = $service->perPeriod(new ReportFilter($this->date('2027-01-01'), $this->date('2027-01-31'), $this->yogaId));
        $this->assertSame(350000, $january['total']);

        $byDuration = $service->cashReceived(new ReportFilter($this->date('2026-10-01'), $this->date('2026-12-31'), null))['by_duration'];
        $this->assertSame([1, 3], array_map('intval', array_column($byDuration, 'months')));
    }

    public function testRevenuePageAndFilters(): void
    {
        $content = $this->get('/admin/reports/revenue?from=2026-12-01&to=2026-12-31&category=' . $this->yogaId)->content();

        $this->assertStringContainsString(e(format_rupiah(350000)), $content);
        $this->assertStringContainsString('data-chart=', $content);
        $this->assertStringContainsString('vendor/chartjs/chart.umd.min.js', $content);
    }

    public function testCsvExportFollowsFiltersAndNeutralizesFormulas(): void
    {
        $formulaCategory = $this->factory->category(['name' => '=HYPERLINK("http://evil.example")']);
        $this->approveAt('2026-12-12 09:00:00', $this->otherMemberId, $formulaCategory, 1, 123000);
        $this->clock->setTo($this->date(self::NOW));

        $response = $this->get('/admin/reports/revenue/export?format=csv&from=2026-12-01&to=2026-12-31');
        $csv = $response->content();

        $this->assertSame('text/csv; charset=UTF-8', $response->header('Content-Type'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('laporan-revenue-2026-12-01-2026-12-31.csv', (string) $response->header('Content-Disposition'));
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://evil.example\"\")\"", $csv);
        $this->assertStringContainsString('2026-12,3,923000', $csv);
        $this->assertStringNotContainsString('2026-10,1,900000', $csv);
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'report.exported')->count());
    }

    public function testPdfExportsAreSelfContained(): void
    {
        foreach (['revenue', 'members', 'registrations'] as $report) {
            $response = $this->get('/admin/reports/' . $report . '/export?format=pdf');
            $pdf = $response->content();

            $this->assertSame('application/pdf', $response->header('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringNotContainsString('/JavaScript', $pdf);
            $this->assertStringNotContainsString('http://', $pdf);
            $this->assertStringNotContainsString('https://', $pdf);
        }

        $this->assertSame(404, $this->get('/admin/reports/revenue/export?format=xlsx')->status());
    }

    public function testMemberReportCountsActiveNewAndExpired(): void
    {
        $expiredMember = $this->createMember('lama@example.test', ['name' => 'Member Lama']);
        $this->approveAt('2026-09-01 09:00:00', $expiredMember, $this->pilatesId, 1, 400000);
        $this->clock->setTo($this->date(self::NOW));

        $content = $this->get('/admin/reports/members?from=2026-09-01&to=2026-12-31')->content();
        $csv = $this->get('/admin/reports/members/export?format=csv&from=2026-09-01&to=2026-12-31')->content();

        $this->assertStringContainsString('"Yoga Report",1', $csv);
        $this->assertStringContainsString('"Pilates Report",1', $csv);
        $this->assertStringContainsString('2026-09,1,0', $csv);
        $this->assertStringContainsString('2026-10,1,1', $csv);
        $this->assertStringContainsString('2026-12,1,0', $csv);
        $this->assertStringContainsString(e(__('reports.members.active_total')), $content);
    }

    public function testRegistrationReportCountsFillRateAndCancellations(): void
    {
        $classId = $this->factory->gymClass($this->yogaId, ['name' => 'Flow Report']);
        $sessionId = $this->factory->session(['class_id' => $classId, 'session_date' => '2026-12-14', 'starts_at' => '2026-12-14 07:00:00', 'ends_at' => '2026-12-14 08:00:00', 'capacity' => 4, 'registered_count' => 2]);
        $membershipId = (int) $this->db->table('memberships')->where('user_id', '=', $this->memberId)->value('id');
        $otherMembership = (int) $this->db->table('memberships')->where('user_id', '=', $this->otherMemberId)->value('id');
        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $this->memberId, 'membership_id' => $membershipId]);
        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $this->otherMemberId, 'membership_id' => $otherMembership]);
        $third = $this->createMember('ketiga@example.test');
        $thirdMembership = $this->db->table('memberships')->insert(['user_id' => $third, 'category_id' => $this->yogaId, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $third, 'membership_id' => $thirdMembership, 'status' => 'cancelled_by_member']);

        $csv = $this->get('/admin/reports/registrations/export?format=csv&from=2026-12-01&to=2026-12-31')->content();

        $this->assertStringContainsString('"Flow Report","Yoga Report",1,4,2,50,1,0', $csv);
        $this->assertStringContainsString(e('Flow Report'), $this->get('/admin/reports/registrations?from=2026-12-01&to=2026-12-31')->content());
    }

    public function testReportsAreAdminOnly(): void
    {
        $this->postWithToken('/logout');
        $this->login('ayu@example.test');

        $this->assertSame(403, $this->get('/admin/reports/revenue')->status());
        $this->assertSame(403, $this->get('/admin/reports/revenue/export?format=csv')->status());
        $this->assertSame(403, $this->get('/admin/activity-logs')->status());
        $this->assertSame(403, $this->get('/admin/dashboard')->status());
    }

    public function testAdminDashboardShowsOperationalSummary(): void
    {
        $paymentId = $this->factory->payment($this->otherMemberId, $this->yogaId, ['status' => 'pending', 'upload_count' => 1]);
        $this->assertGreaterThan(0, $paymentId);

        $content = $this->get('/admin/dashboard')->content();

        $this->assertMatchesRegularExpression('#' . preg_quote(e(__('admin.dashboard.pending_payments')), '#') . '.*?>1</p>#s', $content);
        $this->assertStringContainsString(e(format_rupiah(800000)), $content);
        $this->assertStringContainsString(e(__('admin.dashboard.cash_chart')), $content);
    }

    public function testActivityLogFiltersAndIsReadOnly(): void
    {
        $all = $this->get('/admin/activity-logs')->content();
        $approved = $this->get('/admin/activity-logs?action=payment.approved')->content();
        $nobody = $this->get('/admin/activity-logs?actor=tidak-ada-orang')->content();

        $this->assertStringContainsString('payment.approved', $all);
        $this->assertStringContainsString('payment.approved', $approved);
        $this->assertStringNotContainsString('report.exported', $approved);
        $this->assertStringContainsString(e(__('activity.empty_title')), $nobody);
        $this->assertSame(405, $this->postWithToken('/admin/activity-logs')->status());
    }

    private function approveAt(string $moment, int $userId, int $categoryId, int $months, int $amount): void
    {
        $this->clock->setTo($this->date($moment));
        $paymentId = $this->factory->payment($userId, $categoryId, ['status' => 'pending', 'upload_count' => 1, 'duration_months' => $months, 'amount' => $amount]);
        $this->db->table('payment_proofs')->insert(['payment_id' => $paymentId, 'attempt_number' => 1, 'file_path' => 'payment-proofs/x.png', 'file_mime' => 'image/png', 'file_size' => 10, 'sender_name' => 'Pengirim', 'sender_bank' => 'BCA', 'transfer_date' => substr($moment, 0, 10), 'transfer_amount' => $amount]);
        $this->container->make(PaymentVerificationService::class)->approve($paymentId, $this->adminId);
    }

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value, new DateTimeZone('Asia/Jakarta'));
    }
}
