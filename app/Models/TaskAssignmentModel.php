<?php

declare(strict_types=1);

namespace App\Models;

/**
 * TaskAssignmentModel
 * Manages task assignments between requests and staff members
 */
final class TaskAssignmentModel extends BaseIctModel
{
    protected $table = 'task_assignments';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'request_id',
        'request_type',
        'assignment_stage',
        'risk_level',
        'assigned_to_user_id',
        'assigned_by_user_id',
        'assignment_notes',
        'assigned_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    /**
     * Get the current active assignment for a request
     */
    public function getCurrentAssignment(
        int $requestId,
        string $requestType = 'repair_request',
        string $assignmentStage = 'staff'
    ): ?array
    {
        return $this->select('task_assignments.*, u.username as assigned_to_username')
            ->join('users u', 'u.id = task_assignments.assigned_to_user_id')
            ->where('task_assignments.request_id', $requestId)
            ->where('task_assignments.request_type', $requestType)
            ->where('task_assignments.assignment_stage', $assignmentStage)
            ->orderBy('task_assignments.assigned_at', 'DESC')
            ->first();
    }

    /**
     * Get all assignments for a staff member
     */
    public function getAssignmentsForStaff(int $userId, ?string $status = null): array
    {
        $builder = $this->select('task_assignments.*, rr.request_no, rr.client_name, rr.contact_number, rr.office, rr.service_description, rr.status, rr.created_at as request_created_at')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id AND task_assignments.request_type = "repair_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.assignment_stage', 'staff');

        if ($status !== null) {
            $builder->where('rr.status', $status);
        }

        return $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();
    }

    /**
     * Get assignments with staff member details for a department
     */
    public function getAssignmentsForDepartment(string $department): array
    {
        return $this->select('task_assignments.*, rr.request_no, rr.client_name, rr.status, u.username as assigned_to_username')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id')
            ->join('users u', 'u.id = task_assignments.assigned_to_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id')
            ->where('sp.department', $department)
            ->where('task_assignments.assignment_stage', 'staff')
            ->orderBy('task_assignments.assigned_at', 'DESC')
            ->findAll();
    }

    /**
     * Create a new assignment within a transaction
     */
    public function assignTask(array $data): int|false
    {
        $this->db->transStart();

        // Insert the assignment
        $assignmentId = $this->insert($data);

        if ($assignmentId === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return false;
        }

        return $assignmentId;
    }

    /**
     * Get status count by status for a staff member
     */
    public function getStatusCounts(int $userId): array
    {
        $results = $this->select('rr.status, COUNT(*) as count')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id AND task_assignments.request_type = "repair_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.assignment_stage', 'staff')
            ->groupBy('rr.status')
            ->findAll();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['status']] = (int) $row['count'];
        }

        return $counts;
    }

    /**
     * Check if a request is assigned
     */
    public function isRequestAssigned(int $requestId, string $requestType = 'repair_request'): bool
    {
        return $this->where('request_id', $requestId)
            ->where('request_type', $requestType)
            ->where('assignment_stage', 'staff')
            ->countAllResults() > 0;
    }

    /**
     * Get assignment history for a request
     */
    public function getAssignmentHistory(int $requestId, string $requestType = 'repair_request'): array
    {
        return $this->select('task_assignments.*, u1.username as assigned_to_username, u2.username as assigned_by_username')
            ->join('users u1', 'u1.id = task_assignments.assigned_to_user_id')
            ->join('users u2', 'u2.id = task_assignments.assigned_by_user_id')
            ->where('task_assignments.request_id', $requestId)
            ->where('task_assignments.request_type', $requestType)
            ->orderBy('task_assignments.assigned_at', 'ASC')
            ->findAll();
    }
}
