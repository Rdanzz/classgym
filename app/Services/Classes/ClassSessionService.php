<?php

declare(strict_types=1);

namespace App\Services\Classes;

use App\Core\Database\Connection;
use App\Core\Exceptions\ValidationException;
use App\Core\Support\Clock;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\RecordNotFoundException;
use App\Models\ClassRegistrationModel;
use App\Models\ClassSessionModel;
use App\Models\InstructorModel;
use App\Services\Notification\MailMessage;
use App\Services\Notification\NotificationService;
use App\Services\System\ActivityLogger;
use DateTimeImmutable;

final class ClassSessionService
{
    private const MAX_CAPACITY = 500;

    public function __construct(
        private readonly ClassSessionModel $sessions,
        private readonly ClassRegistrationModel $registrations,
        private readonly InstructorModel $instructors,
        private readonly NotificationService $notifications,
        private readonly Connection $db,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function find(int $id): array
    {
        return $this->sessions->findDetailed($id) ?? throw new RecordNotFoundException();
    }

    public function isCompleted(array $session): bool
    {
        return $session['status'] === SessionStatus::Scheduled->value
            && new DateTimeImmutable((string) $session['ends_at'], $this->clock->now()->getTimezone()) <= $this->clock->now();
    }

    public function changeInstructor(int $sessionId, int $instructorId): void
    {
        $this->db->transaction(function () use ($sessionId, $instructorId): void {
            $session = $this->lockEditable($sessionId);
            $instructor = $this->instructors->find($instructorId);

            if ($instructor === null || (int) $instructor['is_active'] !== 1) {
                throw ValidationException::withMessages(['instructor_id' => __('validation.exists', ['attribute' => __('sessions.fields.instructor')])]);
            }

            if ((int) $session['instructor_id'] === $instructorId) {
                return;
            }

            $this->sessions->update($sessionId, ['instructor_id' => $instructorId]);
            $detailed = $this->find($sessionId);

            foreach ($this->registrations->activeForSession($sessionId) as $participant) {
                $this->notifications->notify(
                    (int) $participant['user_id'],
                    'instructor_changed',
                    __('notifications.instructor_changed.title', ['class' => $detailed['class_name']]),
                    __('notifications.instructor_changed.body', [
                        'class' => $detailed['class_name'],
                        'schedule' => format_datetime($detailed['starts_at']),
                        'instructor' => $instructor['name'],
                    ]),
                );
            }

            $this->activity->log('class_session.instructor_changed', 'Mengganti instruktur sesi ' . $detailed['class_name'] . '.', 'class_session', $sessionId, [
                'from' => (int) $session['instructor_id'],
                'to' => $instructorId,
            ]);
        });
    }

    public function changeCapacity(int $sessionId, int $capacity): void
    {
        $this->db->transaction(function () use ($sessionId, $capacity): void {
            $session = $this->lockEditable($sessionId);

            if ($capacity < max(1, (int) $session['registered_count']) || $capacity > self::MAX_CAPACITY) {
                throw ValidationException::withMessages(['capacity' => __('sessions.capacity_below_registered', ['count' => (int) $session['registered_count']])]);
            }

            $this->sessions->update($sessionId, ['capacity' => $capacity]);
            $this->activity->log('class_session.capacity_changed', 'Mengubah kapasitas sesi.', 'class_session', $sessionId, [
                'from' => (int) $session['capacity'],
                'to' => $capacity,
            ]);
        });
    }

    public function cancel(int $sessionId, string $reason, int $adminId): int
    {
        return $this->db->transaction(function () use ($sessionId, $reason, $adminId): int {
            $this->lockEditable($sessionId);
            $now = $this->clock->now();
            $detailed = $this->find($sessionId);
            $participants = $this->registrations->activeForSession($sessionId);

            $this->sessions->update($sessionId, [
                'status' => SessionStatus::Cancelled->value,
                'cancellation_reason' => $reason,
                'cancelled_at' => $now,
                'cancelled_by' => $adminId,
                'registered_count' => 0,
            ]);
            $this->registrations->cancelActiveForSessionByGym($sessionId, $reason, $now);

            $schedule = format_datetime($detailed['starts_at']);

            foreach ($participants as $participant) {
                $this->notifications->notify(
                    (int) $participant['user_id'],
                    'session_cancelled',
                    __('notifications.session_cancelled.title', ['class' => $detailed['class_name']]),
                    __('notifications.session_cancelled.body', ['class' => $detailed['class_name'], 'schedule' => $schedule, 'reason' => $reason]),
                    null,
                    'session-cancelled:' . $sessionId . ':' . $participant['user_id'],
                    new MailMessage(
                        (string) $participant['member_email'],
                        (string) $participant['member_name'],
                        __('mail.session_cancelled.subject', ['class' => $detailed['class_name']]),
                        'emails/session-cancelled',
                        ['className' => $detailed['class_name'], 'schedule' => $schedule, 'reason' => $reason],
                    ),
                );
            }

            $this->activity->log('class_session.cancelled', 'Membatalkan sesi ' . $detailed['class_name'] . '.', 'class_session', $sessionId, [
                'reason' => $reason,
                'affected_members' => count($participants),
            ]);

            return count($participants);
        });
    }

    private function lockEditable(int $sessionId): array
    {
        $session = $this->sessions->lockById($sessionId) ?? throw new RecordNotFoundException();

        if ($session['status'] === SessionStatus::Cancelled->value) {
            throw new BusinessRuleException('BR-CLS-09', 'sessions.already_cancelled');
        }

        if ($this->isCompleted($session)) {
            throw new BusinessRuleException('BR-CLS-11', 'sessions.already_completed');
        }

        return $session;
    }
}
