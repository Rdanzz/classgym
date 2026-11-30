<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;

final class GymSettingModel extends Model
{
    protected string $table = 'gym_settings';

    protected string $primaryKey = 'setting_key';

    protected array $fillable = ['setting_key', 'setting_value', 'updated_by'];

    public function allValues(): array
    {
        return array_column($this->query()->get(), 'setting_value', 'setting_key');
    }

    public function upsert(string $key, ?string $value, ?int $updatedBy): void
    {
        $this->db->execute(
            'INSERT INTO `gym_settings` (`setting_key`, `setting_value`, `updated_by`) VALUES (?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `updated_by` = VALUES(`updated_by`)',
            [$key, $value, $updatedBy],
        );
    }
}
