<?php

declare(strict_types=1);

namespace App\Models;

/**
 * AssignmentHistoryModel
 * Manages audit trail for all task assignment events
 */
final class AssignmentHistoryModel extends BaseIctModel
{
    protected $table = 'assignment_history';
    protected $useSoftDeletes = false; // No soft deletes for audit trail
    protected $allowedFields = [
        'request_id',
        'event_type',
        'from_user_id',
        'to_user_id',
        'from_status',
        'to_status',
        'notes',
        'metadata',
    ];

    protected $useTimestamps = false; // Manual timestamp handling
    protected $dateFormat = 'datetime';

    /**
     * Record an assignment event
     */
    public function recordAssignment(int $requestId, int $assignedBy, int $assignedTo, ?string $notes = null): int|false
    {
        return $this->insert([
            'request_id' => $requestId,
            'event_type' => 'assigned',
            'from_user_id' => $assignedBy,
            'to_user_id' => $assignedTo,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Record a reassignment event
     */
    public function recordReassignment(
        int $requestId,
        int $assignedBy,
        int $previousStaff,
        int $newStaff,
        ?string $notes = null,
        ?array $metadata = null
    ): int|false {
        return $this->insert([
            'request_id' => $requestId,
            'event_type' => 'reassigned',
            'from_user_id' => $previousStaff,
            'to_user_id' => $newStaff,
            'notes' => $notes,
            'metadata' => $metadata ? json_encode($metadata) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Record a status update event
     */
    public function recordStatusUpdate(
        int $requestId,
        int $userId,
        string $fromStatus,
        string $toStatus,
        ?string $notes = null
    ): int|false {
        return $this->insert([
            'request_id' => $requestId,
            'event_type' => 'status_updated',
            'from_user_id' => $userId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Record a note added event
     */
    public function recordNoteAdded(int $requestId, int $userId, ?string $notes = null): int|false
    {
        return $this->insert([
            'request_id' => $requestId,
            'event_type' => 'note_added',
            'from_user_id' => $userId,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Record staff reassignment event
     */
    public function recordStaffReassignment(
        int $userId,
        ?string $fromDepartment,
        ?string $toDepartment,
        ?int $fromSupervisor,
        ?int $toSupervisor,
        int $reassignedBy
    ): int|false {
        return $this->insert([
            'request_id' => 0, // Staff reassignment not tied to a specific request
            'event_type' => 'staff_reassigned',
            'from_user_id' => $userId,
            'to_user_id' => $userId,
            'metadata' => json_encode([
                'from_department' => $fromDepartment,
                'to_department' => $toDepartment,
                'from_supervisor' => $fromSupervisor,
                'to_supervisor' => $toSupervisor,
                'reassigned_by' => $reassignedBy,
            ]),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get history for a request with user details
     */
    public function getHistoryForRequest(int $requestId): array
    {
        return $this->select('assignment_history.*, u1.username as from_username, u2.username as to_username')
            ->join('users u1', 'u1.id = assignment_history.from_user_id', 'left')
            ->join('users u2', 'u2.id = assignment_history.to_user_id', 'left')
            ->where('assignment_history.request_id', $requestId)
            ->orderBy('assignment_history.created_at', 'ASC')
            ->findAll();
    }

    /**
     * Get history for a staff member
     */
    public function getHistoryForStaff(int $userId, ?int $limit = null): array
    {
        $builder = $this->select('assignment_history.*, rr.request_no')
            ->join('repair_requests rr', 'rr.id = assignment_history.request_id', 'left')
            ->groupStart()
            ->where('assignment_history.from_user_id', $userId)
            ->orWhere('assignment_history.to_user_id', $userId)
            ->groupEnd()
            ->orderBy('assignment_history.created_at', 'DESC');

        if ($limit !== null) {
            $builder->limit($limit);
        }

        return $builder->findAll();
    }

    /**
     * Get filtered audit log
     */
    public function getAuditLog(
        ?int $requestId = null,
        ?int $staffId = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $page = 1,
        int $perPage = 50
    ): array {
        $builder = $this->select('assignment_history.*, u1.username as from_username, u2.username as to_username, rr.request_no')
            ->join('users u1', 'u1.id = assignment_history.from_user_id', 'left')
            ->join('users u2', 'u2.id = assignment_history.to_user_id', 'left')
            ->join('repair_requests rr', 'rr.id = assignment_history.request_id', 'left');

        if ($requestId !== null) {
            $builder->where('assignment_history.request_id', $requestId);
        }

        if ($staffId !== null) {
            $builder->groupStart()
                ->where('assignment_history.from_user_id', $staffId)
                ->orWhere('assignment_history.to_user_id', $staffId)
                ->groupEnd();
        }

        if ($startDate !== null) {
            $builder->where('assignment_history.created_at >=', $startDate);
        }

        if ($endDate !== null) {
            $builder->where('assignment_history.created_at <=', $endDate);
        }

        return $builder->orderBy('assignment_history.created_at', 'DESC')
            ->paginate($perPage, 'default', $page);
    }

    /**
     * Get event count by type
     */
    public function getEventTypeCounts(?string $startDate = null, ?string $endDate = null): array
    {
        $builder = $this->select('event_type, COUNT(*) as count')
            ->groupBy('event_type');

        if ($startDate !== null) {
            $builder->where('created_at >=', $startDate);
        }

        if ($endDate !== null) {
            $builder->where('created_at <=', $endDate);
        }

        $results = $builder->findAll();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['event_type']] = (int) $row['count'];
        }

        return $counts;
    }
}
