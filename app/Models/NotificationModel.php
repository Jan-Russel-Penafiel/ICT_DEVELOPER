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
    public function createAssignmentNotification(int $userId, int $requestId, array $data): int|false
    {
        $message = sprintf(
            'New task assigned: %s - %s (%s)',
            $data['request_no'] ?? 'Unknown',
            $data['client_name'] ?? 'Client',
            $data['office'] ?? 'Office'
        );

        return $this->insert([
            'user_id' => $userId,
            'type' => 'assignment',
            'request_id' => $requestId,
            'message' => $message,
            'data' => json_encode($data),
            'is_read' => 0,
        ]);
    }

    /**
     * Create a status update notification
     */
    public function createStatusUpdateNotification(int $userId, int $requestId, array $data): int|false
    {
        $message = sprintf(
            'Task status updated: %s changed from %s to %s by %s',
            $data['request_no'] ?? 'Unknown',
            $data['from_status'] ?? 'unknown',
            $data['to_status'] ?? 'unknown',
            $data['staff_name'] ?? 'staff'
        );

        return $this->insert([
            'user_id' => $userId,
            'type' => 'status_update',
            'request_id' => $requestId,
            'message' => $message,
            'data' => json_encode($data),
            'is_read' => 0,
        ]);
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
}
