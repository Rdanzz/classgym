<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class MemberProfileModel extends Model
{
    protected string $table = 'member_profiles';

    protected string $primaryKey = 'user_id';

    protected array $fillable = [
        'user_id',
        'phone',
        'gender',
        'birth_date',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'photo_path',
        'health_notes',
        'profile_completed_at',
    ];

    public function findForUser(int $userId): ?array
    {
        return $this->query()->where('user_id', '=', $userId)->first();
    }
}
