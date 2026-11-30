<?php

declare(strict_types=1);

namespace App\Controllers\Member;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Core\Support\Clock;
use App\Exceptions\RecordNotFoundException;
use App\Models\NotificationModel;

final class NotificationController extends Controller
{
    private const PER_PAGE = 15;

    public function __construct(
        private readonly NotificationModel $notifications,
        private readonly UrlGenerator $urls,
        private readonly Clock $clock,
    ) {
    }

    public function index(Request $request): Response
    {
        $userId = $this->currentUserId();
        $unreadOnly = $request->query('filter') === 'unread';
        $page = max(1, (int) filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['default' => 1]]));

        return $this->view('member/notifications', [
            'title' => __('notifications.center.title'),
            'unreadOnly' => $unreadOnly,
            'unreadTotal' => $this->notifications->unreadCount($userId),
            'paginator' => $this->notifications->paginate($this->notifications->forUserQuery($userId, $unreadOnly), $page, self::PER_PAGE),
        ]);
    }

    public function read(string $notificationId): Response
    {
        $userId = $this->currentUserId();
        $notification = $this->notifications->findForUser((int) $notificationId, $userId) ?? throw new RecordNotFoundException();

        $this->notifications->markRead((int) $notification['id'], $userId, $this->clock->now());

        $link = $notification['link_path'];

        if (is_string($link) && $this->isInternalPath($link)) {
            return $this->redirect($link);
        }

        return $this->redirectToRoute('member.notifications');
    }

    public function readAll(): Response
    {
        $this->notifications->markAllRead($this->currentUserId(), $this->clock->now());
        $this->flash('success', __('notifications.center.all_read'));

        return $this->redirectToRoute('member.notifications');
    }

    private function isInternalPath(string $link): bool
    {
        $base = $this->urls->basePath();

        return str_starts_with($link, $base . '/') && !str_starts_with($link, '//') && !str_contains($link, '\\') && !str_contains($link, '://');
    }
}
