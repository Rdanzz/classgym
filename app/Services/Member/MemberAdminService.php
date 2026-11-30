<?php

declare(strict_types=1);

namespace App\Services\Member;

use App\Core\Database\Connection;
use App\Core\Database\QueryBuilder;
use App\Core\Support\Clock;
use App\Enums\Gender;
use App\Enums\UserRole;
use App\Exceptions\RecordNotFoundException;
use App\Models\MemberProfileModel;
use App\Models\UserModel;
use App\Services\Classes\RegistrationCancellationService;
use App\Services\System\ActivityLogger;

final class MemberAdminService
{
    public function __construct(
        private readonly UserModel $users,
        private readonly MemberProfileModel $profiles,
        private readonly RegistrationCancellationService $cancellations,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function listQuery(?string $search, ?string $status): QueryBuilder
    {
        $query = $this->db->table('users')
            ->select('users.id', 'users.name', 'users.email', 'users.is_active', 'users.email_verified_at', 'users.created_at', 'users.last_login_at')
            ->selectRaw('`member_profiles`.`phone`, `member_profiles`.`gender`, `member_profiles`.`profile_completed_at`')
            ->leftJoin('member_profiles', 'member_profiles.user_id', 'users.id')
            ->where('users.role', '=', UserRole::Member->value)
            ->orderBy('users.created_at', 'desc')
            ->orderBy('users.id', 'desc');

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->whereRaw('(`users`.`name` LIKE ? OR `users`.`email` LIKE ? OR `member_profiles`.`phone` LIKE ?)', [$like, $like, $like]);
        }

        if ($status === 'active' || $status === 'inactive') {
            $query->where('users.is_active', '=', $status === 'active' ? 1 : 0);
        }

        return $query;
    }

    public function find(int $id): array
    {
        $member = $this->db->selectOne(
            'SELECT `u`.`id`, `u`.`name`, `u`.`email`, `u`.`is_active`, `u`.`email_verified_at`, `u`.`last_login_at`, `u`.`deactivated_at`, `u`.`deactivation_reason`, `u`.`created_at`, '
            . '`p`.`phone`, `p`.`gender`, `p`.`birth_date`, `p`.`address`, `p`.`emergency_contact_name`, `p`.`emergency_contact_phone`, `p`.`health_notes`, `p`.`photo_path`, `p`.`profile_completed_at` '
            . 'FROM `users` `u` LEFT JOIN `member_profiles` `p` ON `p`.`user_id` = `u`.`id` WHERE `u`.`id` = ? AND `u`.`role` = ?',
            [$id, UserRole::Member->value],
        );

        return $member ?? throw new RecordNotFoundException();
    }

    public function recordHealthNotesAccess(array $member): void
    {
        if (($member['health_notes'] ?? null) === null || $member['health_notes'] === '') {
            return;
        }

        $this->activity->log('member.health_notes_viewed', 'Melihat catatan kesehatan ' . $member['name'] . '.', 'user', (int) $member['id']);
    }

    public function deactivate(int $id, string $reason): int
    {
        return $this->db->transaction(function () use ($id, $reason): int {
            $member = $this->lockMember($id);

            if ((int) $member['is_active'] !== 1) {
                return 0;
            }

            $this->db->execute(
                'UPDATE `users` SET `is_active` = 0, `deactivated_at` = ?, `deactivation_reason` = ?, `auth_version` = `auth_version` + 1 WHERE `id` = ?',
                [$this->clock->now(), $reason, $id],
            );

            $cancelled = $this->cancellations->cancelFutureByGym($id, null, __('members.cancellation_reason'));

            $this->activity->log('member.deactivated', 'Menonaktifkan akun member ' . $member['name'] . '.', 'user', $id, [
                'reason' => $reason,
                'cancelled_registrations' => count($cancelled),
            ]);

            return count($cancelled);
        });
    }

    public function activate(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $member = $this->lockMember($id);

            $this->users->update($id, ['is_active' => 1, 'deactivated_at' => null, 'deactivation_reason' => null]);
            $this->activity->log('member.activated', 'Mengaktifkan akun member ' . $member['name'] . '.', 'user', $id);
        });
    }

    public function changeGender(int $id, Gender $gender): void
    {
        $this->db->transaction(function () use ($id, $gender): void {
            $member = $this->lockMember($id);
            $previous = $this->profiles->findForUser($id)['gender'] ?? null;

            if ($previous === $gender->value) {
                return;
            }

            $this->db->execute('UPDATE `member_profiles` SET `gender` = ? WHERE `user_id` = ?', [$gender->value, $id]);
            $this->activity->log('member.gender_changed', 'Mengubah jenis kelamin ' . $member['name'] . '.', 'user', $id, [
                'from' => $previous,
                'to' => $gender->value,
            ]);
        });
    }

    private function lockMember(int $id): array
    {
        $user = $this->users->lockById($id);

        if ($user === null || $user['role'] !== UserRole::Member->value) {
            throw new RecordNotFoundException();
        }

        return $user;
    }
}
