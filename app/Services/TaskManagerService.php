<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TaskAssignmentModel;
use App\Models\NotificationModel;
use App\Models\AssignmentHistoryModel;
use App\Models\RepairRequestModel;
use App\Models\StaffProfileModel;
use App\Models\TaskNoteModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

/**
 * TaskManagerService
 * Business logic for task assignment and management
 */
final class TaskManagerService
{
    private TaskAssignmentModel $assignmentModel;
    private NotificationModel $notificationModel;
    private AssignmentHistoryModel $historyModel;
    private RepairRequestModel $requestModel;
    private StaffProfileModel $profileModel;
    private TaskNoteModel $noteModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->notificationModel = new NotificationModel();
        $this->historyModel = new AssignmentHistoryModel();
        $this->requestModel = new RepairRequestModel();
        $this->profileModel = new StaffProfileModel();
        $this->noteModel = new TaskNoteModel();
    }

    /**
     * Assign a task to a staff member
     * Implements atomic transaction with assignment, status update, and history logging
     */
    public function assignTask(
        int $requestId,
        int $assignedToUserId,
        int $assignedByUserId,
        ?string $notes = null
    ): array {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Get request details
            $request = $this->requestModel->find($requestId);
            if ($request === null) {
                throw new \RuntimeException('Request not found');
            }

            // Create assignment
            $assignmentData = [
                'request_id' => $requestId,
                'assigned_to_user_id' => $assignedToUserId,
                'assigned_by_user_id' => $assignedByUserId,
                'assignment_notes' => $notes,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];

            $assignmentId = $this->assignmentModel->insert($assignmentData);

            if ($assignmentId === false) {
                throw new \RuntimeException('Failed to create assignment');
            }

            // Update request status
            $updated = $this->requestModel->update($requestId, ['status' => 'assigned']);

            if (! $updated) {
                throw new \RuntimeException('Failed to update request status');
            }

            // Record in assignment history
            $this->historyModel->recordAssignment($requestId, $assignedByUserId, $assignedToUserId, $notes);

            // Create notification for assigned staff
            $notificationData = [
                'request_no' => $request['request_no'],
                'requester' => $request['requester'],
                'equipment' => $request['equipment'],
                'assignment_notes' => $notes ?? 'No notes provided',
            ];

            $this->notificationModel->createAssignmentNotification(
                $assignedToUserId,
                $requestId,
                $notificationData
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed');
            }

            return [
                'success' => true,
                'assignment_id' => $assignmentId,
                'message' => 'Task assigned successfully',
            ];
        } catch (\Exception $e) {
            $db->transRollback();

            return [
                'success' => false,
                'message' => 'Assignment failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Reassign a task to a different staff member
     */
    public function reassignTask(
        int $requestId,
        int $newStaffUserId,
        int $reassignedByUserId,
        ?string $notes = null
    ): array {
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Get current assignment
            $currentAssignment = $this->assignmentModel->getCurrentAssignment($requestId);

            if ($currentAssignment === null) {
                throw new \RuntimeException('No current assignment found');
            }

            $previousStaffId = (int) $currentAssignment['assigned_to_user_id'];

            // Soft delete old assignment
            $this->assignmentModel->delete($currentAssignment['id']);

            // Create new assignment
            $assignmentData = [
                'request_id' => $requestId,
                'assigned_to_user_id' => $newStaffUserId,
                'assigned_by_user_id' => $reassignedByUserId,
                'assignment_notes' => $notes,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];

            $assignmentId = $this->assignmentModel->insert($assignmentData);

            if ($assignmentId === false) {
                throw new \RuntimeException('Failed to create new assignment');
            }

            // Record reassignment in history
            $metadata = [
                'previous_staff_id' => $previousStaffId,
                'new_staff_id' => $newStaffUserId,
            ];

            $this->historyModel->recordReassignment(
                $requestId,
                $reassignedByUserId,
                $previousStaffId,
                $newStaffUserId,
                $notes,
                $metadata
            );

            // Get request details for notification
            $request = $this->requestModel->find($requestId);

            // Create notification for new staff
            $notificationData = [
                'request_no' => $request['request_no'],
                'requester' => $request['requester'],
                'equipment' => $request['equipment'],
                'assignment_notes' => $notes ?? 'Task reassigned to you',
            ];

            $this->notificationModel->createAssignmentNotification(
                $newStaffUserId,
                $requestId,
                $notificationData
            );

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed');
            }

            return [
                'success' => true,
                'assignment_id' => $assignmentId,
                'message' => 'Task reassigned successfully',
            ];
        } catch (\Exception $e) {
            $db->transRollback();

            return [
                'success' => false,
                'message' => 'Reassignment failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Update task status by staff member
     */
    public function updateTaskStatus(
        int $requestId,
        int $userId,
        string $newStatus,
        ?string $notes = null
    ): array {
        // Validate status transition
        $request = $this->requestModel->find($requestId);

        if ($request === null) {
            return ['success' => false, 'message' => 'Request not found'];
        }

        $currentStatus = $request['status'];

        if (! $this->isValidStatusTransition($currentStatus, $newStatus)) {
            return [
                'success' => false,
                'message' => "Invalid status transition from {$currentStatus} to {$newStatus}",
            ];
        }

        // Validate notes (minimum 10 characters required)
        if ($notes === null || strlen(trim($notes)) < 10) {
            return [
                'success' => false,
                'message' => 'Status update notes are required (minimum 10 characters)',
            ];
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Update request status
            $updated = $this->requestModel->update($requestId, ['status' => $newStatus]);

            if (! $updated) {
                throw new \RuntimeException('Failed to update request status');
            }

            // Record in history
            $this->historyModel->recordStatusUpdate($requestId, $userId, $currentStatus, $newStatus, $notes);

            // Get assignment details to notify supervisor
            $assignment = $this->assignmentModel->getCurrentAssignment($requestId);

            if ($assignment !== null) {
                $supervisorId = (int) $assignment['assigned_by_user_id'];

                // Get user details for notification
                $userModel = auth()->getProvider();
                $user = $userModel->findById($userId);

                // Create notification for supervisor
                $notificationData = [
                    'request_no' => $request['request_no'],
                    'staff_name' => $user->username ?? 'Staff',
                    'from_status' => $currentStatus,
                    'to_status' => $newStatus,
                    'status_notes' => $notes,
                ];

                $this->notificationModel->createStatusUpdateNotification(
                    $supervisorId,
                    $requestId,
                    $notificationData
                );
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed');
            }

            return [
                'success' => true,
                'message' => 'Task status updated successfully',
            ];
        } catch (\Exception $e) {
            $db->transRollback();

            return [
                'success' => false,
                'message' => 'Status update failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Validate status transitions
     */
    private function isValidStatusTransition(string $fromStatus, string $toStatus): bool
    {
        $validTransitions = [
            'pending' => ['in_progress', 'cancelled'],
            'assigned' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed', 'cancelled'],
        ];

        return isset($validTransitions[$fromStatus]) && in_array($toStatus, $validTransitions[$fromStatus], true);
    }

    /**
     * Get requests for a department (for chairpersons)
     */
    public function getRequestsForDepartment(string $department, ?string $status = null): array
    {
        $builder = $this->requestModel->builder();

        $builder->select('repair_requests.*, ta.assigned_to_user_id, u.username as assigned_to_username, ta.assigned_at')
            ->join('task_assignments ta', 'ta.request_id = repair_requests.id', 'left')
            ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
            ->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where('sp.department', $department);

        if ($status !== null) {
            $builder->where('repair_requests.status', $status);
        }

        $builder->orderBy('repair_requests.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get all requests (for ICT Director)
     */
    public function getAllRequests(?string $status = null): array
    {
        $builder = $this->requestModel->builder();

        $builder->select('repair_requests.*, ta.assigned_to_user_id, u.username as assigned_to_username, ta.assigned_at, sp.department')
            ->join('task_assignments ta', 'ta.request_id = repair_requests.id', 'left')
            ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
            ->join('staff_profiles sp', 'sp.user_id = u.id', 'left');

        if ($status !== null) {
            $builder->where('repair_requests.status', $status);
        }

        $builder->orderBy('repair_requests.created_at', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Get staff members for department
     */
    public function getStaffForDepartment(string $department): array
    {
        return $this->profileModel->getStaffByDepartment($department);
    }

    /**
     * Get dashboard metrics for department
     */
    public function getDepartmentMetrics(string $department, ?string $startDate = null, ?string $endDate = null): array
    {
        $startDate = $startDate ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $endDate ?? date('Y-m-d');

        // Get request counts by status
        $statusCounts = $this->getRequestCountsByStatus($department, $startDate, $endDate);

        // Get staff workload
        $staffWorkload = $this->getStaffWorkload($department);

        // Get unassigned count
        $unassignedCount = $this->getUnassignedRequestCount($department);

        // Get overdue count (assigned more than 7 days ago, not completed)
        $overdueCount = $this->getOverdueTaskCount($department);

        return [
            'status_counts' => $statusCounts,
            'staff_workload' => $staffWorkload,
            'unassigned_count' => $unassignedCount,
            'overdue_count' => $overdueCount,
        ];
    }

    private function getRequestCountsByStatus(string $department, string $startDate, string $endDate): array
    {
        $builder = $this->requestModel->builder();

        $results = $builder->select('repair_requests.status, COUNT(*) as count')
            ->join('task_assignments ta', 'ta.request_id = repair_requests.id', 'left')
            ->join('staff_profiles sp', 'sp.user_id = ta.assigned_to_user_id', 'left')
            ->where('sp.department', $department)
            ->where('repair_requests.created_at >=', $startDate)
            ->where('repair_requests.created_at <=', $endDate)
            ->groupBy('repair_requests.status')
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['status']] = (int) $row['count'];
        }

        return $counts;
    }

    private function getStaffWorkload(string $department): array
    {
        $builder = $this->assignmentModel->builder();

        return $builder->select('u.username, sp.user_id, repair_requests.status, COUNT(*) as count')
            ->join('users u', 'u.id = task_assignments.assigned_to_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id')
            ->join('repair_requests', 'repair_requests.id = task_assignments.request_id')
            ->where('sp.department', $department)
            ->groupBy('u.id, repair_requests.status')
            ->get()
            ->getResultArray();
    }

    private function getUnassignedRequestCount(string $department): int
    {
        // Count requests that don't have assignments yet
        $builder = $this->requestModel->builder();

        return $builder->where('status', 'pending')
            ->countAllResults();
    }

    private function getOverdueTaskCount(string $department): int
    {
        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $builder = $this->assignmentModel->builder();

        return $builder->join('repair_requests rr', 'rr.id = task_assignments.request_id')
            ->join('staff_profiles sp', 'sp.user_id = task_assignments.assigned_to_user_id')
            ->where('sp.department', $department)
            ->where('task_assignments.assigned_at <', $sevenDaysAgo)
            ->where('rr.status !=', 'completed')
            ->countAllResults();
    }
}
