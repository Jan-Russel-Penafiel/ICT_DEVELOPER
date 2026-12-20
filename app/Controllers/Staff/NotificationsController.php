<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\NotificationModel;

/**
 * NotificationsController
 * Handles notification retrieval and management for staff and supervisors
 */
final class NotificationsController extends BaseController
{
    private NotificationModel $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Get unread notifications count (AJAX)
     */
    public function getUnreadCount(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $count = $this->notificationModel->getUnreadCount((int) $user->id);

        return $this->response->setJSON([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Get recent notifications (AJAX)
     */
    public function getRecent(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $limit = max(1, min(50, (int) ($this->request->getGet('limit') ?? 10)));
        
        $notifications = $this->notificationModel->getUnreadForUser((int) $user->id, $limit);

        return $this->response->setJSON([
            'success' => true,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Get all notifications with pagination
     */
    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $user = auth()->user();
        if ($user->inGroup('ict_director')) {
            return redirect()->to(site_url('staff/tasks-monitoring'));
        }

        $page = (int) ($this->request->getGet('page') ?? 1);
        $perPage = 25;

        $notifications = $this->notificationModel->getNotificationsForUser(
            (int) $user->id,
            $page,
            $perPage
        );

        $pager = $this->notificationModel->pager;

        return view('staff/notifications', [
            'title' => 'Notifications',
            'notifications' => $notifications,
            'pager' => $pager,
        ]);
    }

    /**
     * Mark notification as read (AJAX)
     */
    public function markAsRead(int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $success = $this->notificationModel->markAsRead($id, (int) $user->id);

        return $this->response->setJSON([
            'success' => $success,
            'message' => $success ? 'Notification marked as read' : 'Notification not found or access denied',
        ])->setStatusCode($success ? 200 : 404);
    }

    /**
     * Mark all notifications as read (AJAX)
     */
    public function markAllAsRead(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $success = $this->notificationModel->markAllAsRead((int) $user->id);

        return $this->response->setJSON([
            'success' => $success,
            'message' => $success ? 'All notifications marked as read' : 'Failed to mark notifications',
        ]);
    }

    /**
     * Delete old read notifications (cleanup task)
     */
    public function cleanup(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        
        // Only the ICT Director can run cleanup.
        if (! $user->inGroup('ict_director')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unauthorized',
            ])->setStatusCode(403);
        }

        $days = $this->submittedData()['days'] ?? 90;
        if (! $this->validateData(['days' => $days], ['days' => 'is_natural|greater_than_equal_to[30]|less_than_equal_to[3650]'])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Enter 30 to 3650 days.']);
        }
        $days = (int) $days;
        $deletedCount = $this->notificationModel->softDeleteOldNotifications($days);

        return $this->response->setJSON([
            'success' => true,
            'message' => "Cleaned up {$deletedCount} old notifications",
            'deleted_count' => $deletedCount,
        ]);
    }
}
