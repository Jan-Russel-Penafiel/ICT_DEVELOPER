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
        $message = sprintf(
            $isSupervisorRoute ? 'New request routed to you for supervision: %s - %s (%s)' : 'New task assigned: %s - %s (%s)',
            $data['request_no'] ?? 'Unknown',
            $requesterName,
            $data['office'] ?? $data['campus'] ?? 'Office'
        );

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
        ];
        $requestLabel = $requestLabels[$requestType] ?? 'service request';
        $requestNo = $data['request_no'] ?? 'Unknown';
        $requester = $data['requester_name'] ?? $data['student_name'] ?? $data['client_name'] ?? 'Requester';
        $message = sprintf('New %s submitted: %s - %s', $requestLabel, $requestNo, $requester);

        try {
            $recipients = db_connect()->table('users')
                ->select('users.id')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('auth_groups_users.group', 'triads')
                ->where('users.active', 1)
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
                log_message('warning', "Cannot send email notification: User {$userId} not found");
                return;
            }

            $userEmail = $user->getEmail();
            $userName = $user->username ?? 'User';

            if (empty($userEmail)) {
                log_message('warning', "Cannot send email notification: User {$userId} (username: {$userName}) has no email address");
                return;
            }

            // Check if centralized email is configured
            $emailConfig = config('Email');
            $recipientEmail = $userEmail;
            $recipientName = $userName;
            
            // For assignment notifications, always send to the staff member's actual email
            // This ensures staff get notified when Superusers/Chairpersons assign tasks to them
            if ($type === 'assignment' && !empty($userEmail)) {
                $recipientEmail = $userEmail;
                $recipientName = $userName;
                log_message('info', "Sending assignment email notification to staff user {$userId} ({$userName}) at {$userEmail}");
            } elseif (!empty($emailConfig->centralizedNotificationEmail)) {
                // For other notification types, use centralized email if configured
                $recipientEmail = $emailConfig->centralizedNotificationEmail;
                $recipientName = 'ICT System Administrator';
                log_message('info', "Sending {$type} email notification for user {$userId} ({$userName}) to centralized email: {$recipientEmail}");
            } else {
                log_message('info', "Sending {$type} email notification to user {$userId} ({$userName}) at {$userEmail}");
            }

            // Send email using EmailService
            $emailService = new \App\Services\EmailService();
            
            $emailSent = false;
            switch ($type) {
                case 'assignment':
                    $emailSent = $emailService->sendAssignmentNotification($recipientEmail, $recipientName, $data);
                    break;
                
                case 'status_update':
                    $emailSent = $emailService->sendStatusUpdateNotification($recipientEmail, $recipientName, $data);
                    break;
                
                case 'task_routed':
                    $emailSent = $emailService->sendTaskRoutedNotification($recipientEmail, $recipientName, $data);
                    break;
                
                default:
                    log_message('warning', "Unknown notification type: {$type}");
                    return;
            }

            if ($emailSent) {
                log_message('info', "Email notification sent successfully to {$recipientEmail}");
            } else {
                log_message('warning', "Email notification failed to send to {$recipientEmail}");
            }
        } catch (\Exception $e) {
            // Log error but don't break the notification creation
            log_message('error', 'Failed to send email notification: ' . $e->getMessage());
            log_message('error', 'Stack trace: ' . $e->getTraceAsString());
        }
    }
}
