<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use App\Core\Http\FileResponse;
use App\Core\Http\Response;
use App\Core\Http\UploadedFile;
use App\Core\Support\FrozenClock;
use App\Services\Payment\PaymentExpiryService;
use App\Services\Storage\StoragePathResolver;
use PDOException;
use Tests\Integration\Auth\AuthTestCase;

final class PaymentFlowTest extends AuthTestCase
{
    private FrozenClock $clock;

    private string $storageRoot;

    private string $fixtures;

    private int $memberId;

    private int $categoryId;

    private int $planId;

    private int $bankId;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = bin2hex(random_bytes(4));
        $this->storageRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-payment-storage-' . $suffix;
        $this->fixtures = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hihu-payment-fixtures-' . $suffix;
        mkdir($this->fixtures, 0777, true);
        $this->container->instance(StoragePathResolver::class, new StoragePathResolver(
            $this->storageRoot . DIRECTORY_SEPARATOR . 'private',
            $this->storageRoot . DIRECTORY_SEPARATOR . 'public',
        ));

        $this->clock = $this->freezeTime('2026-12-07 10:00:00');
        $this->categoryId = $this->factory->category(['name' => 'Yoga', 'slug' => 'yoga-pay']);
        $this->planId = $this->factory->plan($this->categoryId, 3, 945000);
        $this->bankId = $this->db->table('bank_accounts')->insert(['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'PT Hihu Gym']);
        $this->memberId = $this->createMember();
        $this->completeProfile($this->memberId);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->storageRoot);
        $this->removeDirectory($this->fixtures);

        parent::tearDown();
    }

    public function testCheckoutCopiesPlanAndBankSnapshotAndSendsInstructions(): void
    {
        $this->login('member@example.test');

        $this->assertSame(200, $this->get('/member/checkout/' . $this->planId)->status());
        $response = $this->checkout();
        $payment = $this->latestPayment();

        $this->assertMatchesRegularExpression('/^HG-202612-[A-Z0-9]{6}$/', $payment['invoice_number']);
        $this->assertRedirectsTo('/member/payments/' . $payment['invoice_number'], $response);
        $this->assertSame('awaiting_upload', $payment['status']);
        $this->assertSame(945000, (int) $payment['amount']);
        $this->assertSame(3, (int) $payment['duration_months']);
        $this->assertSame('BCA', $payment['bank_name']);
        $this->assertSame('1234567890', $payment['bank_account_number']);
        $this->assertSame('PT Hihu Gym', $payment['bank_account_holder']);
        $this->assertSame('2026-12-08 10:00:00', $payment['upload_deadline_at']);

        $this->db->table('membership_plans')->where('id', '=', $this->planId)->update(['price' => 1200000]);
        $this->db->table('bank_accounts')->where('id', '=', $this->bankId)->update(['account_number' => '9999999999']);

        $content = $this->get('/member/payments/' . $payment['invoice_number'])->content();
        $this->assertStringContainsString(e(format_rupiah(945000)), $content);
        $this->assertStringContainsString('1234567890', $content);

        $mails = $this->mailer()->sentTo('member@example.test');
        $this->assertCount(1, $mails);
        $this->assertStringContainsString($payment['invoice_number'], end($mails)['html']);
        $this->assertSame(1, $this->db->table('notifications')->where('user_id', '=', $this->memberId)->where('type', '=', 'payment_created')->count());
        $this->assertSame(0, $this->db->table('memberships')->where('user_id', '=', $this->memberId)->count());
    }

    public function testCheckoutRequiresVerifiedEmail(): void
    {
        $this->db->table('users')->where('id', '=', $this->memberId)->update(['email_verified_at' => null]);
        $this->login('member@example.test');

        $this->assertSame(302, $this->checkout()->status());
        $this->assertSame(0, $this->paymentCount());
    }

    public function testCheckoutRequiresCompleteProfile(): void
    {
        $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->update(['profile_completed_at' => null]);
        $this->login('member@example.test');

        $this->assertRedirectsTo('/member/profile/complete', $this->get('/member/checkout/' . $this->planId));
        $this->assertRedirectsTo('/member/profile/complete', $this->checkout());
        $this->assertSame(0, $this->paymentCount());
    }

    public function testAdminCannotCheckout(): void
    {
        $this->createAdmin();
        $this->login('admin@example.test');

        $this->assertSame(403, $this->checkout()->status());
        $this->assertSame(0, $this->paymentCount());
    }

    public function testInactivePlanOrBankIsRejected(): void
    {
        $this->login('member@example.test');
        $inactiveBank = $this->db->table('bank_accounts')->insert(['bank_name' => 'Old', 'account_number' => '111', 'account_holder' => 'X', 'is_active' => 0]);

        $this->checkout($inactiveBank);
        $this->assertSame(0, $this->paymentCount());

        $this->db->table('membership_plans')->where('id', '=', $this->planId)->update(['is_active' => 0]);
        $this->assertSame(404, $this->get('/member/checkout/' . $this->planId)->status());
        $this->assertSame(404, $this->checkout()->status());
        $this->assertSame(0, $this->paymentCount());
    }

    public function testSecondRunningPaymentInSameCategoryIsRejected(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];

        $this->checkout();
        $this->assertSame(1, $this->paymentCount());
        $this->assertRedirectsTo('/member/payments/' . $invoice, $this->get('/member/checkout/' . $this->planId));

        $otherCategory = $this->factory->category(['name' => 'Pilates']);
        $otherPlan = $this->factory->plan($otherCategory, 1, 400000);
        $this->postWithToken('/member/checkout/' . $otherPlan, ['bank_account_id' => $this->bankId]);
        $this->assertSame(2, $this->paymentCount());
    }

    public function testDatabaseRejectsConcurrentRunningPayments(): void
    {
        $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'pending']);

        $this->expectException(PDOException::class);
        $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'awaiting_upload']);
    }

    public function testAwaitingUploadExpiresAfterTwentyFourHours(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $paymentId = (int) $this->latestPayment()['id'];

        $this->clock->advance('+23 hours 59 minutes');
        $this->assertSame(0, $this->expiry()->expireAll());

        $this->clock->advance('+1 minute');
        $this->assertSame(1, $this->expiry()->expireAll());

        $payment = $this->db->table('payments')->where('id', '=', $paymentId)->first();
        $this->assertSame('expired', $payment['status']);
        $this->assertNull($payment['upload_deadline_at']);
        $this->assertSame(1, $this->db->table('notifications')->where('type', '=', 'payment_expired')->count());
    }

    public function testRejectedPaymentExpiresTwentyFourHoursAfterRejection(): void
    {
        $paymentId = $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'rejected', 'upload_count' => 1, 'upload_deadline_at' => '2026-12-08 09:00:00']);

        $this->clock->advance('+22 hours');
        $this->assertSame(0, $this->expiry()->expireAll());

        $this->clock->advance('+1 hour');
        $this->expiry()->expireAll();

        $this->assertSame('expired', $this->db->table('payments')->where('id', '=', $paymentId)->value('status'));
    }

    public function testOverduePaymentIsExpiredWhenMemberOpensIt(): void
    {
        $invoice = 'HG-202612-OVRDUE';
        $this->factory->payment($this->memberId, $this->categoryId, ['invoice_number' => $invoice, 'upload_deadline_at' => '2026-12-07 09:00:00']);
        $this->login('member@example.test');

        $this->get('/member/payments/' . $invoice);

        $this->assertSame('expired', $this->db->table('payments')->where('invoice_number', '=', $invoice)->value('status'));
        $this->uploadProof($invoice);
        $this->assertSame(0, $this->db->table('payment_proofs')->count());
    }

    public function testUploadingProofMovesPaymentToPendingWithoutActivatingMembership(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];

        $this->assertRedirectsTo('/member/payments/' . $invoice, $this->uploadProof($invoice));

        $payment = $this->latestPayment();
        $proof = $this->db->table('payment_proofs')->where('payment_id', '=', (int) $payment['id'])->first();

        $this->assertSame('pending', $payment['status']);
        $this->assertSame(1, (int) $payment['upload_count']);
        $this->assertNull($payment['upload_deadline_at']);
        $this->assertSame(1, (int) $proof['attempt_number']);
        $this->assertSame('Ayu Lestari', $proof['sender_name']);
        $this->assertMatchesRegularExpression('#^payment-proofs/\d{4}/\d{2}/[0-9a-f]{32}\.png$#', $proof['file_path']);
        $this->assertFileExists($this->storageRoot . '/private/' . $proof['file_path']);
        $this->assertSame(0, $this->db->table('memberships')->where('user_id', '=', $this->memberId)->count());

        $file = $this->get('/member/payments/' . $invoice . '/proofs/1');
        $this->assertInstanceOf(FileResponse::class, $file);
        $this->assertSame('image/png', $file->header('Content-Type'));

        $this->uploadProof($invoice);
        $this->assertSame(1, $this->db->table('payment_proofs')->count());
    }

    public function testRejectedPaymentAcceptsReuploadUntilThreeAttempts(): void
    {
        $invoice = 'HG-202612-REJECT';
        $paymentId = $this->factory->payment($this->memberId, $this->categoryId, ['invoice_number' => $invoice, 'status' => 'rejected', 'upload_count' => 2, 'upload_deadline_at' => '2026-12-08 09:00:00', 'created_at' => '2026-12-06 10:00:00']);
        $this->login('member@example.test');

        $this->uploadProof($invoice);
        $this->assertSame(3, (int) $this->db->table('payment_proofs')->where('payment_id', '=', $paymentId)->value('attempt_number'));
        $this->assertSame('pending', $this->db->table('payments')->where('id', '=', $paymentId)->value('status'));

        $this->db->table('payments')->where('id', '=', $paymentId)->update(['status' => 'rejected', 'upload_deadline_at' => '2026-12-08 09:00:00']);
        $this->uploadProof($invoice);

        $this->assertSame(1, $this->db->table('payment_proofs')->where('payment_id', '=', $paymentId)->count());
        $this->assertSame(__('payments.upload_limit'), $this->flashed('error'));
    }

    public function testTransferDateCannotBeInFutureOrBeforeCheckout(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];

        $this->uploadProof($invoice, ['transfer_date' => '2026-12-08']);
        $this->assertArrayHasKey('transfer_date', (array) $this->flashed('_errors'));

        $this->uploadProof($invoice, ['transfer_date' => '2026-12-06']);
        $this->assertArrayHasKey('transfer_date', (array) $this->flashed('_errors'));

        $this->assertSame(0, $this->db->table('payment_proofs')->count());
        $this->assertSame([], glob($this->storageRoot . '/private/payment-proofs/*/*/*') ?: []);
    }

    public function testProofFieldsAreValidated(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];

        $this->uploadProof($invoice, ['sender_name' => '<b>Ayu</b>', 'sender_bank' => 'B', 'transfer_amount' => '0']);

        $errors = (array) $this->flashed('_errors');
        $this->assertArrayHasKey('sender_name', $errors);
        $this->assertArrayHasKey('sender_bank', $errors);
        $this->assertArrayHasKey('transfer_amount', $errors);
        $this->assertSame(0, $this->db->table('payment_proofs')->count());
    }

    public function testMemberCanOnlyCancelAwaitingUploadOrRejectedPayments(): void
    {
        $awaiting = 'HG-202612-AWAITS';
        $pending = 'HG-202612-PENDIN';
        $this->factory->payment($this->memberId, $this->categoryId, ['invoice_number' => $awaiting, 'upload_deadline_at' => '2026-12-08 10:00:00']);
        $this->factory->payment($this->memberId, $this->factory->category(), ['invoice_number' => $pending, 'status' => 'pending', 'upload_count' => 1]);
        $this->login('member@example.test');

        $this->postWithToken('/member/payments/' . $awaiting . '/cancel');
        $this->postWithToken('/member/payments/' . $pending . '/cancel');

        $this->assertSame('cancelled', $this->db->table('payments')->where('invoice_number', '=', $awaiting)->value('status'));
        $this->assertSame('pending', $this->db->table('payments')->where('invoice_number', '=', $pending)->value('status'));
        $this->assertSame(__('payments.cannot_cancel'), $this->flashed('error'));
    }

    public function testMemberCannotAccessAnotherMembersPayment(): void
    {
        $otherId = $this->createMember('other@example.test');
        $invoice = 'HG-202612-OTHERS';
        $paymentId = $this->factory->payment($otherId, $this->categoryId, ['invoice_number' => $invoice, 'upload_deadline_at' => '2026-12-08 10:00:00']);
        $this->db->table('payment_proofs')->insert(['payment_id' => $paymentId, 'attempt_number' => 1, 'file_path' => 'payment-proofs/2026/12/x.png', 'file_mime' => 'image/png', 'file_size' => 10, 'sender_name' => 'Other', 'sender_bank' => 'BCA', 'transfer_date' => '2026-12-07', 'transfer_amount' => 300000]);
        $this->login('member@example.test');

        $this->assertSame(404, $this->get('/member/payments/' . $invoice)->status());
        $this->assertSame(404, $this->get('/member/payments/' . $invoice . '/proofs/1')->status());
        $this->assertSame(404, $this->postWithToken('/member/payments/' . $invoice . '/cancel')->status());
        $this->assertSame(404, $this->uploadProof($invoice)->status());
        $this->assertStringNotContainsString($invoice, $this->get('/member/payments')->content());
        $this->assertSame('awaiting_upload', $this->db->table('payments')->where('id', '=', $paymentId)->value('status'));
    }

    public function testMembershipPageShowsPlansAndRunningPayment(): void
    {
        $this->login('member@example.test');

        $content = $this->get('/member/memberships')->content();
        $this->assertStringContainsString('/member/checkout/' . $this->planId, $content);

        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];
        $content = $this->get('/member/memberships')->content();

        $this->assertStringContainsString($invoice, $content);
        $this->assertStringNotContainsString('/member/checkout/' . $this->planId, $content);
    }

    private function checkout(?int $bankId = null): Response
    {
        return $this->postWithToken('/member/checkout/' . $this->planId, ['bank_account_id' => $bankId ?? $this->bankId]);
    }

    public function testPdfProofIsAcceptedButActivePdfAndDisguisedScriptsAreRejected(): void
    {
        $this->login('member@example.test');
        $this->checkout();
        $invoice = $this->latestPayment()['invoice_number'];

        $this->uploadProof($invoice, [], $this->fileFixture('aktif.pdf', $this->pdfContent('/OpenAction << /S /JavaScript >>')));
        $this->assertArrayHasKey('proof', (array) $this->flashed('_errors'));

        $this->uploadProof($invoice, [], $this->fileFixture('skrip.pdf', "<?php echo 'x';"));
        $this->assertArrayHasKey('proof', (array) $this->flashed('_errors'));
        $this->assertSame(0, $this->db->table('payment_proofs')->count());

        $this->uploadProof($invoice, [], $this->fileFixture('bukti.pdf', $this->pdfContent('')));

        $proof = $this->db->table('payment_proofs')->first();
        $this->assertSame('application/pdf', $proof['file_mime']);
        $this->assertMatchesRegularExpression('#^payment-proofs/\d{4}/\d{2}/[0-9a-f]{32}\.pdf$#', $proof['file_path']);
    }

    private function uploadProof(string $invoice, array $overrides = [], ?UploadedFile $file = null): Response
    {
        return $this->postWithToken('/member/payments/' . $invoice . '/proofs', array_merge([
            'sender_name' => 'Ayu Lestari',
            'sender_bank' => 'BCA',
            'transfer_date' => '2026-12-07',
            'transfer_amount' => '945000',
        ], $overrides), [], ['proof' => $file ?? $this->pngFixture()]);
    }

    private function fileFixture(string $name, string $contents): UploadedFile
    {
        $path = $this->fixtures . DIRECTORY_SEPARATOR . bin2hex(random_bytes(4)) . '-' . $name;
        file_put_contents($path, $contents);

        return UploadedFile::fromLocalFile($path, $name);
    }

    private function pdfContent(string $catalogExtra): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R {$catalogExtra} >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >> endobj\n"
            . "trailer << /Root 1 0 R >>\n%%EOF\n";
    }

    private function pngFixture(): UploadedFile
    {
        $path = $this->fixtures . DIRECTORY_SEPARATOR . bin2hex(random_bytes(4)) . '.png';
        $image = imagecreatetruecolor(300, 200);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 120, 200));
        imagepng($image, $path);
        imagedestroy($image);

        return UploadedFile::fromLocalFile($path, 'bukti.png');
    }

    private function completeProfile(int $userId): void
    {
        $this->db->table('member_profiles')->where('user_id', '=', $userId)->update([
            'birth_date' => '1995-01-01',
            'address' => 'Jl. Contoh No. 1, Jakarta',
            'emergency_contact_name' => 'Ibu Member',
            'emergency_contact_phone' => '+6281200000009',
            'profile_completed_at' => '2026-12-01 10:00:00',
        ]);
    }

    private function latestPayment(): array
    {
        return (array) $this->db->table('payments')->where('user_id', '=', $this->memberId)->orderBy('id', 'desc')->first();
    }

    private function paymentCount(): int
    {
        return $this->db->table('payments')->count();
    }

    private function expiry(): PaymentExpiryService
    {
        return $this->container->make(PaymentExpiryService::class);
    }

    private function flashed(string $key): mixed
    {
        $session = $this->session();
        $session->start();

        return $session->getFlash($key);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
