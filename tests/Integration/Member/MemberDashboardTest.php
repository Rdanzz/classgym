<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use Tests\Integration\Auth\AuthTestCase;

final class MemberDashboardTest extends AuthTestCase
{
    private int $memberId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime('2026-12-07 08:00:00');
        $this->db->execute("INSERT INTO gym_settings (setting_key, setting_value) VALUES ('system.sessions_generated_at', '2026-12-07 07:59:00') ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $this->memberId = $this->createMember('member@example.test', ['name' => 'Ayu Lestari']);
        $this->categoryId = $this->factory->category(['name' => 'Yoga']);
    }

    public function testDashboardShowsMembershipActionPaymentsSessionsAndActivity(): void
    {
        $membershipId = $this->db->table('memberships')->insert(['user_id' => $this->memberId, 'category_id' => $this->categoryId, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
        $paymentId = $this->factory->payment($this->memberId, $this->categoryId, ['status' => 'approved', 'membership_id' => $membershipId]);
        $this->db->table('membership_periods')->insert(['membership_id' => $membershipId, 'payment_id' => $paymentId, 'period_number' => 1, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31', 'amount' => 300000]);
        $this->factory->payment($this->memberId, $this->factory->category(['name' => 'Pilates']), ['invoice_number' => 'HG-202612-WAITUP', 'upload_deadline_at' => '2026-12-08 07:00:00']);
        $sessionId = $this->factory->session(['class_id' => $this->factory->gymClass($this->categoryId, ['name' => 'Sunrise Flow']), 'session_date' => '2026-12-09', 'starts_at' => '2026-12-09 07:00:00', 'ends_at' => '2026-12-09 08:00:00']);
        $this->db->table('class_registrations')->insert(['session_id' => $sessionId, 'user_id' => $this->memberId, 'membership_id' => $membershipId]);
        $this->db->table('activity_logs')->insert(['actor_id' => $this->memberId, 'actor_role' => 'member', 'action' => 'class_registration.created', 'description' => 'Mendaftar sesi Sunrise Flow.']);
        $this->db->table('activity_logs')->insert(['actor_id' => $this->memberId, 'actor_role' => 'member', 'action' => 'auth.login', 'description' => 'Login berhasil.']);
        $this->login('member@example.test');

        $content = $this->get('/member/dashboard')->content();

        $this->assertStringContainsString(e(__('member.dashboard.days_left', ['count' => 24])), $content);
        $this->assertStringContainsString('HG-202612-WAITUP', $content);
        $this->assertStringContainsString('Sunrise Flow', $content);
        $this->assertStringContainsString('Mendaftar sesi Sunrise Flow.', $content);
        $this->assertStringNotContainsString('Login berhasil.', $content);
        $this->assertStringContainsString(e(__('member.dashboard.complete_profile')), $content);
    }

    public function testDashboardForNewMemberShowsChoosePlan(): void
    {
        $this->login('member@example.test');

        $content = $this->get('/member/dashboard')->content();

        $this->assertStringContainsString(e(__('member.dashboard.no_membership_title')), $content);
        $this->assertStringContainsString(e(__('member.dashboard.no_upcoming')), $content);
    }

    public function testDashboardNeverShowsAnotherMembersData(): void
    {
        $other = $this->createMember('other@example.test');
        $this->factory->payment($other, $this->categoryId, ['invoice_number' => 'HG-202612-OTHERS', 'upload_deadline_at' => '2026-12-08 07:00:00']);
        $this->db->table('activity_logs')->insert(['actor_id' => $other, 'actor_role' => 'member', 'action' => 'payment.created', 'description' => 'Checkout milik member lain.']);
        $this->login('member@example.test');

        $content = $this->get('/member/dashboard')->content();

        $this->assertStringNotContainsString('HG-202612-OTHERS', $content);
        $this->assertStringNotContainsString('Checkout milik member lain.', $content);
    }
}
