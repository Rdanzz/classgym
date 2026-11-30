<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Core\Database\Connection;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Enums\PaymentStatus;
use App\Enums\TestimonialStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\TestimonialModel;
use App\Models\UserModel;
use App\Services\Notification\NotificationService;
use App\Services\Storage\StoragePathResolver;
use App\Services\System\ActivityLogger;

final class TestimonialService
{
    public function __construct(
        private readonly TestimonialModel $testimonials,
        private readonly UserModel $users,
        private readonly NotificationService $notifications,
        private readonly StoragePathResolver $paths,
        private readonly UrlGenerator $urls,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function canWrite(int $userId): bool
    {
        return $this->db->scalar('SELECT 1 FROM `payments` WHERE `user_id` = ? AND `status` = ? LIMIT 1', [$userId, PaymentStatus::Approved->value]) !== null;
    }

    public function findForUser(int $userId): ?array
    {
        return $this->testimonials->findForUser($userId);
    }

    public function save(int $userId, int $rating, string $content): void
    {
        if (!$this->canWrite($userId)) {
            throw new BusinessRuleException('BR-TST-01', 'testimonials.not_eligible');
        }

        $this->db->transaction(function () use ($userId, $rating, $content): void {
            $this->users->lockById($userId);
            $existing = $this->testimonials->lockForUser($userId);
            $now = $this->clock->now();

            if ($existing === null) {
                $id = $this->testimonials->insert([
                    'user_id' => $userId,
                    'rating' => $rating,
                    'content' => $content,
                    'status' => TestimonialStatus::Pending->value,
                    'created_at' => $now,
                ]);
                $this->activity->log('testimonial.created', 'Menulis testimoni.', 'testimonial', $id);

                return;
            }

            $this->testimonials->update((int) $existing['id'], [
                'rating' => $rating,
                'content' => $content,
                'status' => TestimonialStatus::Pending->value,
                'is_featured' => 0,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
            $this->activity->log('testimonial.updated', 'Mengubah testimoni.', 'testimonial', (int) $existing['id'], [
                'was_featured' => (int) $existing['is_featured'] === 1,
                'previous_status' => $existing['status'],
            ]);
        });
    }

    public function approve(int $id, int $adminId): void
    {
        $this->db->transaction(function () use ($id, $adminId): void {
            $testimonial = $this->lockPending($id);

            $this->testimonials->update($id, [
                'status' => TestimonialStatus::Approved->value,
                'rejection_reason' => null,
                'reviewed_by' => $adminId,
                'reviewed_at' => $this->clock->now(),
            ]);

            $this->notifyMember($testimonial, 'testimonial_approved', __('testimonials.notifications.approved_title'), __('testimonials.notifications.approved_body'));
            $this->activity->log('testimonial.approved', 'Menyetujui testimoni.', 'testimonial', $id);
        });
    }

    public function reject(int $id, int $adminId, string $reason): void
    {
        $this->db->transaction(function () use ($id, $adminId, $reason): void {
            $testimonial = $this->lockPending($id);

            $this->testimonials->update($id, [
                'status' => TestimonialStatus::Rejected->value,
                'is_featured' => 0,
                'rejection_reason' => $reason,
                'reviewed_by' => $adminId,
                'reviewed_at' => $this->clock->now(),
            ]);

            $this->notifyMember($testimonial, 'testimonial_rejected', __('testimonials.notifications.rejected_title'), __('testimonials.notifications.rejected_body', ['reason' => $reason]));
            $this->activity->log('testimonial.rejected', 'Menolak testimoni.', 'testimonial', $id, ['reason' => $reason]);
        });
    }

    public function toggleFeatured(int $id): bool
    {
        return $this->db->transaction(function () use ($id): bool {
            $testimonial = $this->testimonials->lockById($id) ?? throw new RecordNotFoundException();

            if ($testimonial['status'] !== TestimonialStatus::Approved->value) {
                throw new BusinessRuleException('BR-TST-05', 'testimonials.feature_requires_approval');
            }

            $featured = (int) $testimonial['is_featured'] !== 1;
            $this->testimonials->update($id, ['is_featured' => $featured ? 1 : 0]);
            $this->activity->log($featured ? 'testimonial.featured' : 'testimonial.unfeatured', $featured ? 'Menampilkan testimoni di homepage.' : 'Menghapus testimoni dari homepage.', 'testimonial', $id);

            return $featured;
        });
    }

    public function publicPhoto(int $id): array
    {
        $path = $this->testimonials->publicPhotoPath($id);

        if ($path === null || !$this->paths->exists(StoragePathResolver::VISIBILITY_PRIVATE, $path)) {
            throw new RecordNotFoundException();
        }

        $absolute = $this->paths->absolute(StoragePathResolver::VISIBILITY_PRIVATE, $path);

        return ['path' => $absolute, 'mime' => (string) mime_content_type($absolute)];
    }

    private function lockPending(int $id): array
    {
        $testimonial = $this->testimonials->lockById($id) ?? throw new RecordNotFoundException();

        if ($testimonial['status'] !== TestimonialStatus::Pending->value) {
            throw new BusinessRuleException('BR-TST-04', 'testimonials.not_pending');
        }

        return $testimonial;
    }

    private function notifyMember(array $testimonial, string $type, string $title, string $body): void
    {
        $this->notifications->notify(
            (int) $testimonial['user_id'],
            $type,
            $title,
            $body,
            $this->urls->route('member.testimonial'),
            $type . ':' . $testimonial['id'] . ':' . $this->clock->now()->getTimestamp(),
        );
    }
}
