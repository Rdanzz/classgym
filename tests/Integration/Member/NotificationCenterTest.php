<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use Tests\Integration\Auth\AuthTestCase;

final class NotificationCenterTest extends AuthTestCase
{
    private int $memberId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->memberId = $this->createMember('member@example.test');
        $this->login('member@example.test');
    }

    public function testListShowsNotificationsAndUnreadBadge(): void
    {
        $this->notification($this->memberId, 'Pembayaran disetujui');
        $this->notification($this->memberId, 'Sesi dibatalkan', '2026-12-01 10:00:00');
        $this->notification($this->createMember('other@example.test'), 'Milik member lain');

        $content = $this->get('/member/notifications')->content();

        $this->assertStringContainsString('Pembayaran disetujui', $content);
        $this->assertStringContainsString('Sesi dibatalkan', $content);
        $this->assertStringNotContainsString('Milik member lain', $content);
        $this->assertStringContainsString(e(__('notifications.center.unread_count', ['count' => 1])), $content);

        $unread = $this->get('/member/notifications?filter=unread')->content();
        $this->assertStringNotContainsString('Sesi dibatalkan', $unread);
    }

    public function testMarkingReadRedirectsToInternalLinkOnly(): void
    {
        $internal = $this->notification($this->memberId, 'Lihat transaksi', null, '/member/payments');
        $external = $this->notification($this->memberId, 'Tautan aneh', null, 'https://evil.example/phish');

        $this->assertRedirectsTo('/member/payments', $this->postWithToken('/member/notifications/' . $internal . '/read'));
        $this->assertNotNull($this->db->table('notifications')->where('id', '=', $internal)->value('read_at'));

        $this->assertRedirectsTo('/member/notifications', $this->postWithToken('/member/notifications/' . $external . '/read'));
    }

    public function testMemberCannotMarkAnotherMembersNotification(): void
    {
        $other = $this->notification($this->createMember('other@example.test'), 'Milik member lain');

        $this->assertSame(404, $this->postWithToken('/member/notifications/' . $other . '/read')->status());
        $this->assertNull($this->db->table('notifications')->where('id', '=', $other)->value('read_at'));
    }

    public function testMarkAllReadOnlyAffectsOwnNotifications(): void
    {
        $this->notification($this->memberId, 'Satu');
        $this->notification($this->memberId, 'Dua');
        $other = $this->notification($this->createMember('other@example.test'), 'Milik member lain');

        $this->postWithToken('/member/notifications/read-all');

        $this->assertSame(0, $this->db->table('notifications')->where('user_id', '=', $this->memberId)->whereNull('read_at')->count());
        $this->assertNull($this->db->table('notifications')->where('id', '=', $other)->value('read_at'));
    }

    public function testBellShowsUnreadCountOnMemberPages(): void
    {
        $this->notification($this->memberId, 'Satu');
        $this->notification($this->memberId, 'Dua');

        $content = $this->get('/member/dashboard')->content();

        $this->assertMatchesRegularExpression('#<span class="[^"]*bg-coral-600[^"]*">2</span>#', $content);
    }

    private function notification(int $userId, string $title, ?string $readAt = null, ?string $link = null): int
    {
        return $this->db->table('notifications')->insert([
            'user_id' => $userId,
            'type' => 'test',
            'title' => $title,
            'body' => 'Isi notifikasi ' . $title,
            'link_path' => $link,
            'read_at' => $readAt,
        ]);
    }
}
