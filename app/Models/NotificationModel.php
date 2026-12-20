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
        $notifications = $this->where('user_id', $userId)
            ->where('is_read', 0)
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->findAll();

        return $this->addActorDisplayLabels($notifications);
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
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $notification = $this->where('id', $notificationId)
            ->where('user_id', $userId)
            ->first();

        if ($notification === null) {
            return false;
        }
        if ((int) $notification['is_read'] === 1) {
            return true;
        }

        $updated = $this->where('id', $notificationId)
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->set([
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ])
            ->update();

        if (! $updated) {
            return false;
        }

        return $this->db->affectedRows() > 0
            || $this->where('id', $notificationId)
                ->where('user_id', $userId)
                ->countAllResults() > 0;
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
    public function createAssignmentNotification(
        int $userId,
        int $requestId,
        array $data,
        string $requestType = 'repair_request',
        string $assignmentStage = 'staff'
    ): int|false
    {
        $isSupervisorRoute = $assignmentStage === 'supervisor';
        $requesterName = $data['client_name'] ?? $data['student_name'] ?? $data['requester_name'] ?? 'Client';
        if ($isSupervisorRoute) {
            $message = sprintf(
                'New request routed to you for supervision: %s - %s (%s)',
                $data['request_no'] ?? 'Unknown',
                $requesterName,
                $data['office'] ?? $data['campus'] ?? 'Office'
            );
        } elseif ($requestType === 'institutional_email_request') {
            $message = sprintf(
                'New %s assigned: %s - %s',
                $data['request_label'] ?? 'institutional email repair',
                $data['request_no'] ?? 'Unknown',
                $requesterName
            );
        } else {
            $message = sprintf(
                'New task assigned: %s - %s (%s)',
                $data['request_no'] ?? 'Unknown',
                $requesterName,
                $data['office'] ?? $data['campus'] ?? 'Office'
            );
        }

        $data['assignment_stage'] = $assignmentStage;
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
     * Create an in-app status notification for the client who owns a request.
     */
    public function createRequesterStatusNotification(
        int $userId,
        int $requestId,
        array $data,
        string $requestType
    ): int|false {
        $requestNo = $data['request_no'] ?? 'Unknown';
        $fromStatus = $data['from_status'] ?? 'unknown';
        $toStatus = $data['to_status'] ?? 'unknown';
        $requestLabel = $data['request_label'] ?? 'request';
        $notificationId = $this->insert([
            'user_id' => $userId,
            'type' => 'status_update',
            'request_id' => $requestId,
            'request_type' => $requestType,
            'message' => sprintf('%s %s status changed from %s to %s.', $requestLabel, $requestNo, $fromStatus, $toStatus),
            'data' => json_encode($data),
            'is_read' => 0,
        ]);

        if ($notificationId === false) {
            log_message('error', "Failed to create requester notification for {$requestType} request {$requestId}");
        }

        return $notificationId;
    }

    /**
     * Create a task routed notification
     */
    public function createTaskRoutedNotification(int $userId, int $requestId, array $data, string $requestType = 'repair_request'): int|false
    {
        $message = sprintf(
            'Task %s has been routed to you by %s',
            $data['request_no'] ?? 'Unknown',
            $data['from_user'] ?? 'a colleague'
        );

        $notificationId = $this->insert([
            'user_id' => $userId,
            'type' => 'task_routed',
            'request_id' => $requestId,
            'request_type' => $requestType,
            'message' => $message,
            'data' => json_encode($data),
            'is_read' => 0,
        ]);

        // Send email notification
        if ($notificationId) {
            $this->sendEmailNotification($userId, 'task_routed', array_merge($data, ['request_type' => $requestType]));
        }

        return $notificationId;
    }

    /**
     * Notify active Triads users when a request is submitted.
     */
    public function notifyTriadsOfNewRequest(int $requestId, string $requestType, array $data): void
    {
        $requestLabels = [
            'id_request' => 'ID request',
            'replacement' => 'Lost-ID replacement request',
            'reset' => 'password reset request',
            'repair_request' => 'ICT service request',
            'institutional_email_request' => 'institutional email repair request',
        ];
        $requestLabel = $data['request_label'] ?? $requestLabels[$requestType] ?? 'service request';
        $requestNo = $data['request_no'] ?? 'Unknown';
        $requester = $data['requester_name'] ?? $data['student_name'] ?? $data['client_name'] ?? 'Requester';
        $message = sprintf('New %s submitted: %s - %s', $requestLabel, $requestNo, $requester);

        try {
            $recipients = db_connect()->table('users')
                ->select('users.id')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('auth_groups_users.group', 'triads')
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($recipients as $recipient) {
                $notificationId = $this->insert([
                    'user_id' => (int) $recipient['id'],
                    'type' => 'new_request',
                    'request_id' => $requestId,
                    'request_type' => $requestType,
                    'message' => $message,
                    'data' => json_encode($data),
                    'is_read' => 0,
                ]);

                if ($notificationId === false) {
                    log_message('error', "Failed to create Triads notification for {$requestType} request {$requestId}");
                }
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Failed to notify Triads about a new request: ' . $exception->getMessage());
        }
    }

    /**
     * Get all notifications for a user with pagination
     */
    public function getNotificationsForUser(int $userId, int $page = 1, int $perPage = 50): array
    {
        $notifications = $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->paginate($perPage, 'default', $page);

        return $this->addActorDisplayLabels($notifications);
    }

    /**
     * Replace stored actor usernames with their current full name and role for display.
     */
    private function addActorDisplayLabels(array $notifications): array
    {
        $actorNames = [];
        foreach ($notifications as $notification) {
            $data = json_decode($notification['data'] ?? '{}', true);
            if (! is_array($data)) {
                continue;
            }

            foreach (['staff_name', 'from_user'] as $field) {
                if (! empty($data[$field])) {
                    $actorNames[] = (string) $data[$field];
                }
            }
        }

        $actorNames = array_values(array_unique($actorNames));
        if ($actorNames === []) {
            return $notifications;
        }

        $users = db_connect()->table('users')
            ->select('users.username, users.full_name, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->whereIn('users.username', $actorNames)
            ->groupBy('users.id')
            ->get()
            ->getResultArray();

        $labels = [];
        foreach ($users as $user) {
            $labels[$user['username']] = staff_account_label($user);
        }

        foreach ($notifications as &$notification) {
            $data = json_decode($notification['data'] ?? '{}', true);
            if (! is_array($data)) {
                continue;
            }

            $message = $notification['message'] ?? '';
            foreach (['staff_name', 'from_user'] as $field) {
                $actorName = (string) ($data[$field] ?? '');
                if ($actorName === '' || ! isset($labels[$actorName])) {
                    continue;
                }

                $suffix = ' by ' . $actorName;
                if (substr($message, -strlen($suffix)) === $suffix) {
                    $message = substr($message, 0, -strlen($suffix)) . ' by ' . $labels[$actorName];
                }
            }

            $notification['display_message'] = $message;
        }
        unset($notification);

        return $notifications;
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
        $days = max(30, min(3650, $days));
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $builder = $this->builder();
        $builder->where('created_at <', $cutoffDate)
            ->where('is_read', 1)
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
            $queueId = (new EmailNotificationQueueModel())->enqueue(
                $userId,
                $type,
                array_merge($data, ['request_type' => $data['request_type'] ?? 'repair_request'])
            );

            if ($queueId === false) {
                log_message('error', "Failed to queue {$type} email notification for user {$userId}");
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Failed to queue email notification: ' . $exception->getMessage());
        }
    }
}
