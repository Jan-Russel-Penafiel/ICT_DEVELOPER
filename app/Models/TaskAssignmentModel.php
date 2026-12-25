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

    /** Half-open boundaries keep the assignee/stage/date index usable. */
    public static function assignmentPeriod(int $year, int $month = 0): array
    {
        if ($year < 1000 || $year > 9999 || $month < 0 || $month > 12) {
            throw new \InvalidArgumentException('Invalid assignment period.');
        }
        $start = new \DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, max(1, $month)));
        $end = $start->modify($month === 0 ? '+1 year' : '+1 month');

        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    }

    public function withoutImportedReleases(): self
    {
        $imports = $this->db->table('id_requests')->select('id')
            ->where('type', 'new')->where('status', 'released')
            ->whereIn('id', IdRequestModel::importRequestIds($this->db));

        return $this->groupStart()->where('task_assignments.request_type !=', 'id_request')
            ->orWhereNotIn('task_assignments.request_id', $imports)->groupEnd();
    }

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
            ->where('rr.deleted_at', null)
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.request_type', 'repair_request')
            ->where('task_assignments.assignment_stage', 'staff');

        if ($status !== null) {
            $repairQuery->where('rr.status', $status);
        }

        $repairAssignments = $repairQuery->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        $emailQuery = $this->select('task_assignments.*, ier.request_no, ier.client_name, ier.contact_number, ier.office, ier.institutional_email, ier.service_description, ier.status, ier.created_at as request_created_at')
            ->join('institutional_email_requests ier', 'ier.id = task_assignments.request_id AND task_assignments.request_type = "institutional_email_request"')
            ->where('ier.deleted_at', null)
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
     * Get current active, in-progress, completed, and total task counts for staff.
     */
    public function getStatusCounts(int $userId): array
    {
        $requestTables = [
            'repair_request' => ['table' => 'repair_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
            'institutional_email_request' => ['table' => 'institutional_email_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
            'id_request' => ['table' => 'id_requests', 'terminal' => ['released', 'rejected', 'cancelled']],
            'replacement' => ['table' => 'id_requests', 'terminal' => ['released', 'rejected', 'cancelled']],
            'reset' => ['table' => 'reset_requests', 'terminal' => ['closed', 'rejected']],
        ];
        $assignments = [];

        foreach ($requestTables as $requestType => $details) {
            $query = $this->db->table('task_assignments ta')
                ->select('ta.request_type, ta.request_id, request.status, ta.assigned_at')
                ->join($details['table'] . ' request', 'request.id = ta.request_id')
                ->where('ta.assigned_to_user_id', $userId)
                ->where('ta.request_type', $requestType)
                ->where('ta.assignment_stage', 'staff')
                ->where('ta.deleted_at', null)
                ->where('request.deleted_at', null)
                ->orderBy('ta.assigned_at', 'DESC');

            if ($requestType === 'id_request') {
                $query->where('request.type !=', 'replacement')
                    ->groupStart()->where('request.status !=', 'released')
                    ->orWhereNotIn('request.id', IdRequestModel::importRequestIds($this->db))->groupEnd();
            } elseif ($requestType === 'replacement') {
                $query->where('request.type', 'replacement');
            }

            foreach ($query->get()->getResultArray() as $assignment) {
                $key = $assignment['request_type'] . ':' . $assignment['request_id'];
                if (! isset($assignments[$key])) {
                    $assignments[$key] = [
                        'request_type' => $requestType,
                        'status' => strtolower((string) $assignment['status']),
                    ];
                }
            }
        }

        $counts = [
            'active' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'total' => \count($assignments),
        ];
        foreach ($assignments as $assignment) {
            $status = $assignment['status'];
            if (\in_array($status, $requestTables[$assignment['request_type']]['terminal'], true)) {
                $counts['completed']++;
            } else {
                $counts['active']++;
            }
            if ($status === 'in_progress') {
                $counts['in_progress']++;
            }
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
