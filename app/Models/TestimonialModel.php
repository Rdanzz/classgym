<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\Model;
use App\Core\Database\QueryBuilder;

final class TestimonialModel extends Model
{
    protected string $table = 'testimonials';

    protected array $fillable = ['user_id', 'rating', 'content', 'status', 'rejection_reason', 'is_featured', 'reviewed_by', 'reviewed_at', 'created_at'];

    public function findForUser(int $userId): ?array
    {
        return $this->query()->where('user_id', '=', $userId)->first();
    }

    public function lockForUser(int $userId): ?array
    {
        return $this->query()->where('user_id', '=', $userId)->lockForUpdate()->first();
    }

    public function lockById(int $id): ?array
    {
        return $this->query()->where('id', '=', $id)->lockForUpdate()->first();
    }

    public function adminListQuery(?string $status, bool $featuredOnly, ?string $search): QueryBuilder
    {
        $query = $this->db->table('testimonials')
            ->select('testimonials.id', 'testimonials.user_id', 'testimonials.rating', 'testimonials.content', 'testimonials.status', 'testimonials.rejection_reason', 'testimonials.is_featured', 'testimonials.reviewed_at', 'testimonials.created_at', 'testimonials.updated_at')
            ->selectRaw('`users`.`name` AS `member_name`, `users`.`email` AS `member_email`')
            ->join('users', 'users.id', 'testimonials.user_id')
            ->orderBy('testimonials.updated_at', 'desc')
            ->orderBy('testimonials.id', 'desc');

        if ($status !== null) {
            $query->where('testimonials.status', '=', $status);
        }

        if ($featuredOnly) {
            $query->where('testimonials.is_featured', '=', 1);
        }

        if ($search !== null && $search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->whereRaw('(`users`.`name` LIKE ? OR `testimonials`.`content` LIKE ?)', [$like, $like]);
        }

        return $query;
    }

    public function publicPhotoPath(int $id): ?string
    {
        $path = $this->db->scalar(
            "SELECT `p`.`photo_path` FROM `testimonials` `t` INNER JOIN `member_profiles` `p` ON `p`.`user_id` = `t`.`user_id` "
            . "INNER JOIN `users` `u` ON `u`.`id` = `t`.`user_id` WHERE `t`.`id` = ? AND `t`.`status` = 'approved' AND `u`.`is_active` = 1",
            [$id],
        );

        return $path === null ? null : (string) $path;
    }
}
