<?php

declare(strict_types=1);

namespace App\Models;

/**
 * NotificationModel
 * Manages in-app notifications for task assignments and status updates
 */
final class NotificationModel extends BaseIctModel
{
    protected $table = 'notifications';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'user_id',
        'type',
        'request_id',
        'request_type',
        'message',
        'data',
        'is_read',
        'read_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    /**
     * Get unread notifications for a user
     */
    public function getUnreadForUser(int $userId, int $limit = 50): array
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Get unread notification count for a user
     */
    public function getUnreadCount(int $userId): int
    {
        $count = $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();

        return min($count, 99); // Cap at 99 for badge display
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $notificationId): bool
    {
        return $this->update($notificationId, [
            'is_read' => 1,
            'read_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): bool
    {
        return $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->set([
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ])
            ->update();
    }

    /**
     * Create an assignment notification
     */
    public function createAssignmentNotification(int $userId, int $requestId, array $data, string $requestType = 'repair_request'): int|false
    {
        $message = sprintf(
            'New task assigned: %s - %s (%s)',
            $data['request_no'] ?? 'Unknown',
            $data['client_name'] ?? $data['student_name'] ?? 'Client',
            $data['office'] ?? $data['campus'] ?? 'Office'
        );

        $notificationId = $this->insert([
            'user_id' => $userId,
            'type' => 'assignment',
            'request_id' => $requestId,
            'request_type' => $requestType,
            'message' => $message,
            'data' => json_encode($data),
            'is_read' => 0,
        ]);

        // Send email notification
        if ($notificationId) {
            $this->sendEmailNotification($userId, 'assignment', array_merge($data, ['request_type' => $requestType]));
        }

        return $notificationId;
    }

    /**
     * Create a status update notification
     */
    public function createStatusUpdateNotification(int $userId, int $requestId, array $data, string $requestType = 'repair_request'): int|false
    {
        $message = sprintf(
            'Task status updated: %s changed from %s to %s by %s',
            $data['request_no'] ?? 'Unknown',
            $data['from_status'] ?? 'unknown',
            $data['to_status'] ?? 'unknown',
            $data['staff_name'] ?? 'staff'
        );

        $notificationId = $this->insert([
            'user_id' => $userId,
            'type' => 'status_update',
            'request_id' => $requestId,
            'request_type' => $requestType,
            'message' => $message,
            'data' => json_encode($data),
            'is_read' => 0,
        ]);

        // Send email notification
        if ($notificationId) {
            $this->sendEmailNotification($userId, 'status_update', array_merge($data, ['request_type' => $requestType]));
        }

        return $notificationId;
    }

    /**
     * Get all notifications for a user with pagination
     */
    public function getNotificationsForUser(int $userId, int $page = 1, int $perPage = 50): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->paginate($perPage, 'default', $page);
    }

    /**
     * Delete notifications older than specified days
     */
    public function deleteOldNotifications(int $days = 90): int
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        return $this->where('created_at <', $cutoffDate)->delete();
    }

    /**
     * Soft delete notifications older than specified days
     */
    public function softDeleteOldNotifications(int $days = 90): int
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $builder = $this->builder();
        $builder->where('created_at <', $cutoffDate)
            ->where('deleted_at IS NULL')
            ->set(['deleted_at' => date('Y-m-d H:i:s')])
            ->update();

        return $this->db->affectedRows();
    }

    /**
     * Send email notification to user
     */
    private function sendEmailNotification(int $userId, string $type, array $data): void
    {
        try {
            // Get user's email
            $userModel = auth()->getProvider();
            $user = $userModel->findById($userId);
            
            if ($user === null) {
                log_message('warning', "Cannot send email: User {$userId} not found");
                return;
            }

            $userEmail = $user->getEmail();
            $userName = $user->username ?? 'User';

            if (empty($userEmail)) {
                log_message('warning', "Cannot send email: User {$userId} has no email address");
                return;
            }

            // Send email using EmailService
            $emailService = new \App\Services\EmailService();
            
            switch ($type) {
                case 'assignment':
                    $emailService->sendAssignmentNotification($userEmail, $userName, $data);
                    break;
                
                case 'status_update':
                    $emailService->sendStatusUpdateNotification($userEmail, $userName, $data);
                    break;
                
                case 'task_routed':
                    $emailService->sendTaskRoutedNotification($userEmail, $userName, $data);
                    break;
                
                default:
                    log_message('warning', "Unknown notification type: {$type}");
            }
        } catch (\Exception $e) {
            // Log error but don't break the notification creation
            log_message('error', 'Failed to send email notification: ' . $e->getMessage());
        }
    }
}
