<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class ActivityLogModel extends Model
{
    protected string $table = 'activity_logs';

    protected array $fillable = [
        'actor_id',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
        'created_at',
    ];
}
