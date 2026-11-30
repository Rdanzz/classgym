<?php

declare(strict_types=1);

namespace Tests\Integration\Member;

use Tests\Integration\Auth\AuthTestCase;

final class ProfileTest extends AuthTestCase
{
    private const COMPLETE_FIELDS = [
        'birth_date' => '1995-06-15',
        'address' => 'Jl. Melati No. 10, Jakarta Selatan',
        'emergency_contact_name' => 'Budi Santoso',
        'emergency_contact_phone' => '0813 1111 2222',
    ];

    private int $memberId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime('2026-11-28 10:00:00');
        $this->memberId = $this->createMember();
        $this->login('member@example.test');
    }

    public function testProfilePageShowsMemberData(): void
    {
        $response = $this->get('/member/profile');

        $this->assertSame(200, $response->status());
        $this->assertStringContainsString('member@example.test', $response->content());
        $this->assertStringContainsString(e(__('profile.status.incomplete')), $response->content());
    }

    public function testGuestCannotOpenProfile(): void
    {
        $this->postWithToken('/logout');

        $this->assertRedirectsTo('/login', $this->get('/member/profile'));
    }

    public function testUpdatingProfileNormalizesDataAndIgnoresGender(): void
    {
        $this->postWithToken('/member/profile', [
            'name' => 'Rina Kartika',
            'phone' => '0812 9999 8888',
            'gender' => 'male',
        ]);

        $user = $this->db->table('users')->where('id', '=', $this->memberId)->first();
        $profile = $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->first();

        $this->assertSame('Rina Kartika', $user['name']);
        $this->assertSame('+6281299998888', $profile['phone']);
        $this->assertSame('female', $profile['gender']);
        $this->assertNull($profile['profile_completed_at']);
    }

    public function testMarkupInTextFieldsIsRejected(): void
    {
        $this->postWithToken('/member/profile', [
            'name' => 'Rina',
            'phone' => '081299998888',
            'address' => '<script>alert(1)</script> Jakarta',
            'health_notes' => 'Cedera &lt;b&gt;lutut',
        ]);

        $errors = $this->flashErrors();

        $this->assertArrayHasKey('address', $errors);
        $this->assertArrayHasKey('health_notes', $errors);
        $this->assertNull($this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('address'));
    }

    public function testCompletingProfileSetsCompletionTimestamp(): void
    {
        $response = $this->postWithToken('/member/profile/complete', self::COMPLETE_FIELDS);

        $this->assertRedirectsTo('/member/profile', $response);
        $profile = $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->first();

        $this->assertSame('2026-11-28 10:00:00', $profile['profile_completed_at']);
        $this->assertSame('+6281311112222', $profile['emergency_contact_phone']);
    }

    public function testMembersYoungerThanFifteenAreRejected(): void
    {
        $this->postWithToken('/member/profile/complete', array_merge(self::COMPLETE_FIELDS, ['birth_date' => '2012-01-01']));

        $this->assertArrayHasKey('birth_date', $this->flashErrors());
        $this->assertNull($this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('profile_completed_at'));
    }

    public function testFutureBirthDateIsRejected(): void
    {
        $this->postWithToken('/member/profile/complete', array_merge(self::COMPLETE_FIELDS, ['birth_date' => '2027-01-01']));

        $this->assertArrayHasKey('birth_date', $this->flashErrors());
    }

    public function testProfileCompleteMiddlewareRedirectsAndReturnsToIntendedPage(): void
    {
        $this->router()->get('/member/checkout-probe', static fn (): string => 'checkout')->middleware(['auth', 'profile.complete']);

        $this->assertRedirectsTo('/member/profile/complete', $this->get('/member/checkout-probe'));

        $response = $this->postWithToken('/member/profile/complete', self::COMPLETE_FIELDS);

        $this->assertRedirectsTo('/member/checkout-probe', $response);
        $this->assertSame('checkout', $this->get('/member/checkout-probe')->content());
    }

    public function testCompletedProfileCannotDropRequiredFields(): void
    {
        $this->postWithToken('/member/profile/complete', self::COMPLETE_FIELDS);

        $this->postWithToken('/member/profile', ['name' => 'Rina', 'phone' => '081299998888', 'address' => '']);

        $this->assertArrayHasKey('address', $this->flashErrors());
        $this->assertNotNull($this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('profile_completed_at'));
    }

    public function testHealthNotesAreNotWrittenToActivityLog(): void
    {
        $this->postWithToken('/member/profile', ['name' => 'Rina', 'phone' => '081299998888', 'health_notes' => 'Asma ringan']);

        $metadata = (string) $this->db->table('activity_logs')->where('action', '=', 'profile.updated')->value('metadata');

        $this->assertSame('Asma ringan', $this->db->table('member_profiles')->where('user_id', '=', $this->memberId)->value('health_notes'));
        $this->assertStringNotContainsString('Asma', $metadata);
        $this->assertStringNotContainsString('health_notes', $metadata);
    }

    private function flashErrors(): array
    {
        $session = $this->session();
        $session->start();
        $errors = (array) $session->getFlash('_errors', []);
        $session->save();

        return $errors;
    }
}
