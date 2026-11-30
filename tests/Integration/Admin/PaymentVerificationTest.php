<?php

declare(strict_types=1);

namespace Tests\Integration\Admin;

use App\Core\Http\FileResponse;
use App\Exceptions\BusinessRuleException;
use App\Services\Payment\PaymentVerificationService;

final class PaymentVerificationTest extends AdminTestCase
{
    private int $memberId;

    private int $categoryId;

    protected function frozenAt(): ?string
    {
        return '2026-12-07 10:00:00';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->memberId = $this->createMember('member@example.test');
        $this->categoryId = $this->factory->category(['name' => 'Yoga']);
    }

    public function testApproveCreatesMembershipPeriodsNotificationAndLog(): void
    {
        $paymentId = $this->pendingPayment(3, 1000000);

        $this->assertRedirectsTo('/admin/payments/' . $paymentId, $this->postWithToken('/admin/payments/' . $paymentId . '/approve'));

        $payment = $this->payment($paymentId);
        $membership = $this->db->table('memberships')->where('user_id', '=', $this->memberId)->first();
        $periods = $this->db->table('membership_periods')->where('payment_id', '=', $paymentId)->orderBy('period_number')->get();

        $this->assertSame('approved', $payment['status']);
        $this->assertSame($this->adminId, (int) $payment['approved_by']);
        $this->assertSame('2026-12-07 10:00:00', $payment['approved_at']);
        $this->assertSame((int) $membership['id'], (int) $payment['membership_id']);
        $this->assertSame('2026-12-07', $membership['starts_on']);
        $this->assertSame('2027-03-06', $membership['ends_on']);
        $this->assertSame([['2026-12-07', '2027-01-06'], ['2027-01-07', '2027-02-06'], ['2027-02-07', '2027-03-06']], array_map(static fn (array $period): array => [$period['starts_on'], $period['ends_on']], $periods));
        $this->assertSame([333333, 333333, 333334], array_map('intval', array_column($periods, 'amount')));
        $this->assertSame('approved', $this->db->table('payment_proofs')->where('payment_id', '=', $paymentId)->value('status'));
        $this->assertSame(1, $this->db->table('notifications')->where('user_id', '=', $this->memberId)->where('type', '=', 'payment_approved')->count());
        $this->assertSame(1, $this->db->table('activity_logs')->where('action', '=', 'payment.approved')->count());
        $this->assertCount(1, $this->mailer()->sentTo('member@example.test'));
    }

    public function testRenewalWhileActiveStartsAfterLastPeriod(): void
    {
        $membershipId = $this->membershipWithPeriod('2026-11-21', '2026-12-20');
        $this->db->table('memberships')->where('id', '=', $membershipId)->update(['reminder_h7_sent_for' => '2026-12-20']);
        $paymentId = $this->pendingPayment(1, 350000);

        $this->postWithToken('/admin/payments/' . $paymentId . '/approve');

        $period = $this->db->table('membership_periods')->where('payment_id', '=', $paymentId)->first();
        $membership = $this->db->table('memberships')->where('id', '=', $membershipId)->first();

        $this->assertSame(['2026-12-21', '2027-01-20'], [$period['starts_on'], $period['ends_on']]);
        $this->assertSame('2026-11-21', $membership['starts_on']);
        $this->assertSame('2027-01-20', $membership['ends_on']);
        $this->assertNull($membership['reminder_h7_sent_for']);
        $this->assertSame(1, $this->db->table('memberships')->where('user_id', '=', $this->memberId)->count());
    }

    public function testRenewalAfterExpiryStartsOnApprovalDate(): void
    {
        $membershipId = $this->membershipWithPeriod('2026-10-01', '2026-10-31');
        $paymentId = $this->pendingPayment(1, 350000);

        $this->postWithToken('/admin/payments/' . $paymentId . '/approve');

        $period = $this->db->table('membership_periods')->where('payment_id', '=', $paymentId)->first();

        $this->assertSame(['2026-12-07', '2027-01-06'], [$period['starts_on'], $period['ends_on']]);
        $this->assertSame('2026-10-01', $this->db->table('memberships')->where('id', '=', $membershipId)->value('starts_on'));
    }

    public function testApprovingTwiceProducesOnlyOneSetOfPeriods(): void
    {
        $paymentId = $this->pendingPayment(3, 900000);

        $this->postWithToken('/admin/payments/' . $paymentId . '/approve');
        $this->postWithToken('/admin/payments/' . $paymentId . '/approve');

        $this->assertSame(3, $this->db->table('membership_periods')->where('payment_id', '=', $paymentId)->count());
        $this->assertSame(__('payments.admin.not_pending'), $this->flashed('error'));

        $this->expectException(BusinessRuleException::class);
        $this->container->make(PaymentVerificationService::class)->approve($paymentId, $this->adminId);
    }

    public function testOnlyPendingPaymentsCanBeReviewed(): void
    {
        $paymentId = $this->factory->payment($this->memberId, $this->categoryId, ['upload_deadline_at' => '2026-12-08 10:00:00']);

        $this->postWithToken('/admin/payments/' . $paymentId . '/approve');
        $this->postWithToken('/admin/payments/' . $paymentId . '/reject', ['reason' => 'Bukti transfer tidak terbaca.']);

        $this->assertSame('awaiting_upload', $this->payment($paymentId)['status']);
        $this->assertSame(0, $this->db->table('memberships')->count());
    }

    public function testRejectRequiresReason(): void
    {
        $paymentId = $this->pendingPayment(1, 350000);

        $this->postWithToken('/admin/payments/' . $paymentId . '/reject', ['reason' => '']);

        $this->assertArrayHasKey('reason', (array) $this->flashed('_errors'));
        $this->assertSame('pending', $this->payment($paymentId)['status']);
    }

    public function testRejectAllowsReuploadWithinTwentyFourHours(): void
    {
        $paymentId = $this->pendingPayment(1, 350000);

        $this->postWithToken('/admin/payments/' . $paymentId . '/reject', ['reason' => 'Nominal transfer tidak sesuai.']);

        $payment = $this->payment($paymentId);
        $proof = $this->db->table('payment_proofs')->where('payment_id', '=', $paymentId)->first();

        $this->assertSame('rejected', $payment['status']);
        $this->assertSame('2026-12-08 10:00:00', $payment['upload_deadline_at']);
        $this->assertNull($payment['finalized_at']);
        $this->assertSame('rejected', $proof['status']);
        $this->assertSame('Nominal transfer tidak sesuai.', $proof['rejection_reason']);
        $this->assertSame($this->adminId, (int) $proof['reviewed_by']);
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'payment_rejected')->count());
        $this->assertSame(0, $this->db->table('memberships')->count());
    }

    public function testThirdRejectionBecomesRejectedFinal(): void
    {
        $paymentId = $this->pendingPayment(1, 350000, 3);

        $this->postWithToken('/admin/payments/' . $paymentId . '/reject', ['reason' => 'Bukti transfer tidak valid.']);

        $payment = $this->payment($paymentId);

        $this->assertSame('rejected_final', $payment['status']);
        $this->assertNull($payment['upload_deadline_at']);
        $this->assertSame('2026-12-07 10:00:00', $payment['finalized_at']);
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'payment_rejected_final')->count());
    }

    public function testAdminPagesShowAmountMismatchAndServeProof(): void
    {
        $paymentId = $this->pendingPayment(1, 350000, 1, 300000);
        $path = 'payment-proofs/2026/12/' . str_repeat('a', 32) . '.png';
        mkdir($this->storageRoot . '/private/payment-proofs/2026/12', 0777, true);
        $image = imagecreatetruecolor(20, 20);
        imagepng($image, $this->storageRoot . '/private/' . $path);
        imagedestroy($image);
        $this->db->table('payment_proofs')->where('payment_id', '=', $paymentId)->update(['file_path' => $path]);

        $this->assertStringContainsString(e(__('payments.admin.amount_mismatch')), $this->get('/admin/payments')->content());
        $this->assertStringContainsString(e(format_rupiah(300000)), $this->get('/admin/payments/' . $paymentId)->content());

        $file = $this->get('/admin/payments/' . $paymentId . '/proofs/1');
        $this->assertInstanceOf(FileResponse::class, $file);
        $this->assertSame(404, $this->get('/admin/payments/' . $paymentId . '/proofs/2')->status());
    }

    public function testMemberCannotOpenAdminPaymentPages(): void
    {
        $paymentId = $this->pendingPayment(1, 350000);
        $this->postWithToken('/logout');
        $this->login('member@example.test');

        $this->assertSame(403, $this->get('/admin/payments/' . $paymentId)->status());
        $this->assertSame(403, $this->postWithToken('/admin/payments/' . $paymentId . '/approve')->status());
        $this->assertSame('pending', $this->payment($paymentId)['status']);
    }

    private function pendingPayment(int $months, int $amount, int $uploadCount = 1, ?int $transferAmount = null): int
    {
        $paymentId = $this->factory->payment($this->memberId, $this->categoryId, [
            'status' => 'pending',
            'duration_months' => $months,
            'amount' => $amount,
            'upload_count' => $uploadCount,
            'created_at' => '2026-12-06 09:00:00',
        ]);

        for ($attempt = 1; $attempt <= $uploadCount; $attempt++) {
            $isLatest = $attempt === $uploadCount;
            $this->db->table('payment_proofs')->insert([
                'payment_id' => $paymentId,
                'attempt_number' => $attempt,
                'file_path' => 'payment-proofs/2026/12/missing-' . $attempt . '.png',
                'file_mime' => 'image/png',
                'file_size' => 100,
                'sender_name' => 'Ayu Lestari',
                'sender_bank' => 'BCA',
                'transfer_date' => '2026-12-06',
                'transfer_amount' => $transferAmount ?? $amount,
                'status' => $isLatest ? 'pending' : 'rejected',
                'rejection_reason' => $isLatest ? null : 'Bukti sebelumnya buram.',
            ]);
        }

        return $paymentId;
    }

    private function membershipWithPeriod(string $startsOn, string $endsOn): int
    {
        $membershipId = $this->db->table('memberships')->insert(['user_id' => $this->memberId, 'category_id' => $this->categoryId, 'starts_on' => $startsOn, 'ends_on' => $endsOn]);
        $previousPayment = $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'approved', 'membership_id' => $membershipId]);
        $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $previousPayment, 'period_number' => 1, 'starts_on' => $startsOn, 'ends_on' => $endsOn, 'amount' => 300000]);

        return $membershipId;
    }

    private function payment(int $id): array
    {
        return (array) $this->db->table('payments')->where('id', '=', $id)->first();
    }

    private function flashed(string $key): mixed
    {
        $session = $this->session();
        $session->start();

        return $session->getFlash($key);
    }
}
