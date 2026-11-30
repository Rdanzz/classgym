<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Enums\ActorRole;
use App\Enums\UserRole;
use App\Models\MemberProfileModel;
use App\Models\UserModel;
use App\Services\System\ActivityLogger;
use PDOException;

final class RegistrationService
{
    private const DUPLICATE_ENTRY_STATE = '23000';

    public function __construct(
        private readonly UserModel $users,
        private readonly MemberProfileModel $profiles,
        private readonly EmailVerificationService $verification,
        private readonly Connection $db,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function register(array $data): array
    {
        try {
            $userId = $this->db->transaction(function () use ($data): int {
                $userId = $this->users->insert([
                    'role' => UserRole::Member->value,
                    'name' => $data['name'],
                    'email' => mb_strtolower($data['email']),
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                ]);

                $this->profiles->insert([
                    'user_id' => $userId,
                    'phone' => $data['phone'],
                    'gender' => $data['gender'],
                ]);

                $this->verification->issue($userId, $data['email'], $data['name']);
                $this->activity->log('auth.registered', 'Registrasi akun member.', 'user', $userId, [], $userId, ActorRole::Member);

                return $userId;
            });
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::DUPLICATE_ENTRY_STATE) {
                throw ValidationException::withMessages(['email' => __('validation.unique', ['attribute' => __('validation.attributes.email')])]);
            }

            throw $exception;
        }

        return (array) $this->users->find($userId);
    }
}
