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
        $repairQuery = $this->select('task_assignments.*, rr.request_no, rr.client_name, rr.contact_number, rr.office, rr.service_description, rr.status, rr.created_at as request_created_at')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id AND task_assignments.request_type = "repair_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.request_type', 'repair_request')
            ->where('task_assignments.assignment_stage', 'staff');

        if ($status !== null) {
            $repairQuery->where('rr.status', $status);
        }

        $repairAssignments = $repairQuery->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        $emailQuery = $this->select('task_assignments.*, ier.request_no, ier.client_name, ier.contact_number, ier.office, ier.institutional_email, ier.service_description, ier.status, ier.created_at as request_created_at')
            ->join('institutional_email_requests ier', 'ier.id = task_assignments.request_id AND task_assignments.request_type = "institutional_email_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.request_type', 'institutional_email_request')
            ->where('task_assignments.assignment_stage', 'staff');
        if ($status !== null) {
            $emailQuery->where('ier.status', $status);
        }

        $emailAssignments = $emailQuery->orderBy('task_assignments.assigned_at', 'DESC')->findAll();
        $assignments = array_merge($repairAssignments, $emailAssignments);
        usort($assignments, static fn (array $a, array $b): int => strcmp((string) $b['assigned_at'], (string) $a['assigned_at']));

        return $assignments;
    }

    /**
     * Get assignments with staff member details for a department
     */
    public function getAssignmentsForDepartment(string $department): array
    {
        $repairAssignments = $this->select('task_assignments.*, rr.request_no, rr.client_name, rr.status, u.username as assigned_to_username')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id AND task_assignments.request_type = "repair_request"')
            ->join('users u', 'u.id = task_assignments.assigned_to_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id')
            ->where('task_assignments.request_type', 'repair_request')
            ->where('sp.department', $department)
            ->where('task_assignments.assignment_stage', 'staff')
            ->orderBy('task_assignments.assigned_at', 'DESC')
            ->findAll();
        $emailAssignments = $this->select('task_assignments.*, ier.request_no, ier.client_name, ier.status, u.username as assigned_to_username')
            ->join('institutional_email_requests ier', 'ier.id = task_assignments.request_id AND task_assignments.request_type = "institutional_email_request"')
            ->join('users u', 'u.id = task_assignments.assigned_to_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id')
            ->where('task_assignments.request_type', 'institutional_email_request')
            ->where('sp.department', $department)
            ->where('task_assignments.assignment_stage', 'staff')
            ->orderBy('task_assignments.assigned_at', 'DESC')
            ->findAll();

        $assignments = array_merge($repairAssignments, $emailAssignments);
        usort($assignments, static fn (array $a, array $b): int => strcmp((string) $b['assigned_at'], (string) $a['assigned_at']));

        return $assignments;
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
        $repairResults = $this->select('rr.status, COUNT(*) as count')
            ->join('repair_requests rr', 'rr.id = task_assignments.request_id AND task_assignments.request_type = "repair_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.request_type', 'repair_request')
            ->where('task_assignments.assignment_stage', 'staff')
            ->groupBy('rr.status')
            ->findAll();

        $emailResults = $this->select('ier.status, COUNT(*) as count')
            ->join('institutional_email_requests ier', 'ier.id = task_assignments.request_id AND task_assignments.request_type = "institutional_email_request"')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.request_type', 'institutional_email_request')
            ->where('task_assignments.assignment_stage', 'staff')
            ->groupBy('ier.status')
            ->findAll();

        $counts = [];
        foreach (array_merge($repairResults, $emailResults) as $row) {
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + (int) $row['count'];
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
