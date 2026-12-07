<?php

declare(strict_types=1);

namespace App\Models;

/**
 * AssignmentHistoryModel
 * Tracks the history of task assignments and routing
 */
final class AssignmentHistoryModel extends BaseIctModel
{
    protected $table = 'assignment_history';
    protected $allowedFields = [
        'request_id',
        'request_type',
        'event_type',
        'from_user_id',
        'to_user_id',
        'from_status',
        'to_status',
        'notes',
        'metadata',
        'created_at',
    ];

    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';

    /**
     * Get complete history for a request
     */
    public function getRequestHistory(int $requestId, string $requestType = 'repair_request'): array
    {
        return $this->select('assignment_history.*, 
                              from_user.username as from_username, 
                              to_user.username as to_username')
            ->join('users from_user', 'from_user.id = assignment_history.from_user_id', 'left')
            ->join('users to_user', 'to_user.id = assignment_history.to_user_id', 'left')
            ->where('assignment_history.request_id', $requestId)
            ->where('assignment_history.request_type', $requestType)
            ->orderBy('assignment_history.created_at', 'ASC')
            ->findAll();
    }

    /**
     * Log a task routing event
     */
    public function logTaskRouting(
        int $requestId,
        string $requestType,
        int $fromUserId,
        int $toUserId,
        string $notes,
        ?array $metadata = null
    ): int|false {
        $data = [
            'request_id' => $requestId,
            'request_type' => $requestType,
            'event_type' => 'task_routed',
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'notes' => $notes,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }

    /**
     * Log a status change event
     */
    public function logStatusChange(
        int $requestId,
        string $requestType,
        string $fromStatus,
        string $toStatus,
        ?int $userId = null,
        ?string $notes = null
    ): int|false {
        $data = [
            'request_id' => $requestId,
            'request_type' => $requestType,
            'event_type' => 'status_changed',
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'to_user_id' => $userId,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }

    /**
     * Get routing history for a staff member
     */
    public function getStaffRoutingHistory(int $userId, int $limit = 20): array
    {
        return $this->select('assignment_history.*, 
                              from_user.username as from_username, 
                              to_user.username as to_username,
                              COALESCE(rr.request_no, ier.request_no) as request_no,
                              COALESCE(rr.client_name, ier.client_name) as client_name')
            ->join('users from_user', 'from_user.id = assignment_history.from_user_id', 'left')
            ->join('users to_user', 'to_user.id = assignment_history.to_user_id', 'left')
            ->join('repair_requests rr', 'rr.id = assignment_history.request_id AND assignment_history.request_type = "repair_request"', 'left')
            ->join('institutional_email_requests ier', 'ier.id = assignment_history.request_id AND assignment_history.request_type = "institutional_email_request"', 'left')
            ->groupStart()
                ->where('assignment_history.from_user_id', $userId)
                ->orWhere('assignment_history.to_user_id', $userId)
            ->groupEnd()
            ->where('assignment_history.event_type', 'task_routed')
            ->orderBy('assignment_history.created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Record a task assignment event
     */
    public function recordAssignment(
        int $requestId,
        int $assignedByUserId,
        int $assignedToUserId,
        ?string $notes = null,
        string $requestType = 'repair_request'
    ): int|false {
        $data = [
            'request_id' => $requestId,
            'request_type' => $requestType,
            'event_type' => 'task_assigned',
            'from_user_id' => $assignedByUserId,
            'to_user_id' => $assignedToUserId,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }

    /**
     * Record a task reassignment event
     */
    public function recordReassignment(
        int $requestId,
        int $reassignedByUserId,
        int $previousStaffId,
        int $newStaffId,
        ?string $notes = null,
        ?array $metadata = null,
        string $requestType = 'repair_request'
    ): int|false {
        $data = [
            'request_id' => $requestId,
            'request_type' => $requestType,
            'event_type' => 'task_reassigned',
            'from_user_id' => $previousStaffId,
            'to_user_id' => $newStaffId,
            'notes' => $notes,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }

    /**
     * Record a status update event
     */
    public function recordStatusUpdate(
        int $requestId,
        int $userId,
        string $fromStatus,
        string $toStatus,
        ?string $notes = null,
        string $requestType = 'repair_request'
    ): int|false {
        $data = [
            'request_id' => $requestId,
            'request_type' => $requestType,
            'event_type' => 'status_updated',
            'to_user_id' => $userId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }
}

