<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TaskAssignmentModel;
use App\Models\NotificationModel;
use App\Models\AssignmentHistoryModel;
use App\Models\RepairRequestModel;
use App\Models\StaffProfileModel;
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

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->notificationModel = new NotificationModel();
        $this->historyModel = new AssignmentHistoryModel();
        $this->requestModel = new RepairRequestModel();
        $this->profileModel = new StaffProfileModel();
    }

    /**
     * Assign a task to a staff member
     * Implements atomic transaction with assignment, status update, and history logging
     */
    public function assignTask(
        int $requestId,
        int $assignedToUserId,
        int $assignedByUserId,
        ?string $notes = null,
        string $requestType = 'repair_request'
    ): array {
        $db = \Config\Database::connect();
        
        try {
            $db->transBegin();
            
            // Get request details based on type
            if ($requestType === 'id_request') {
                $idModel = new \App\Models\IdRequestModel();
                $request = $idModel->find($requestId);
            } else {
                $request = $this->requestModel->find($requestId);
            }
            
            if ($request === null) {
                throw new \RuntimeException('Request not found');
            }

            // Create assignment
            $assignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assigned_to_user_id' => $assignedToUserId,
                'assigned_by_user_id' => $assignedByUserId,
                'assignment_notes' => $notes,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];

            $assignmentId = $this->assignmentModel->insert($assignmentData);

            if ($assignmentId === false) {
                throw new \RuntimeException('Failed to create assignment: ' . implode(', ', $this->assignmentModel->errors()));
            }

            // Update request status only for repair requests
            // Set to 'received' so staff can immediately start diagnosis
            if ($requestType === 'repair_request') {
                $updated = $this->requestModel->update($requestId, [
                    'status' => 'received',
                    'received_by_staff_id' => $assignedToUserId,
                    'received_at' => date('Y-m-d H:i:s')
                ]);

                if (! $updated) {
                    throw new \RuntimeException('Failed to update request status: ' . implode(', ', $this->requestModel->errors()));
                }
            }

            // Record in assignment history
            $this->historyModel->recordAssignment($requestId, $assignedByUserId, $assignedToUserId, $notes);

            // Create notification for assigned staff
            if ($requestType === 'id_request') {
                $notificationData = [
                    'request_no' => $request['reference_no'],
                    'student_name' => ($request['first_name'] ?? '') . ' ' . ($request['last_name'] ?? ''),
                    'campus' => $request['campus'] ?? '',
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            } else {
                $notificationData = [
                    'request_no' => $request['request_no'],
                    'client_name' => $request['client_name'],
                    'office' => $request['office'],
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            }

            $this->notificationModel->createAssignmentNotification(
                $assignedToUserId,
                $requestId,
                $notificationData
            );

            $db->transCommit();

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
        ?string $notes = null,
        string $requestType = 'repair_request'
    ): array {
        $db = \Config\Database::connect();
        
        try {
            $db->transBegin();
            
            // Get current assignment
            $currentAssignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType);

            if ($currentAssignment === null) {
                throw new \RuntimeException('No current assignment found');
            }

            $previousStaffId = (int) $currentAssignment['assigned_to_user_id'];

            // Soft delete old assignment
            $this->assignmentModel->delete($currentAssignment['id']);

            // Create new assignment
            $assignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assigned_to_user_id' => $newStaffUserId,
                'assigned_by_user_id' => $reassignedByUserId,
                'assignment_notes' => $notes,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];

            $assignmentId = $this->assignmentModel->insert($assignmentData);

            if ($assignmentId === false) {
                throw new \RuntimeException('Failed to create new assignment: ' . implode(', ', $this->assignmentModel->errors()));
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
                'client_name' => $request['client_name'],
                'office' => $request['office'],
                'assignment_notes' => $notes ?? 'Task reassigned to you',
            ];

            $this->notificationModel->createAssignmentNotification(
                $newStaffUserId,
                $requestId,
                $notificationData
            );

            $db->transCommit();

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
        
        try {
            $db->transBegin();
            
            // Update request status
            $updated = $this->requestModel->update($requestId, ['status' => $newStatus]);

            if (! $updated) {
                throw new \RuntimeException('Failed to update request status: ' . implode(', ', $this->requestModel->errors()));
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

            $db->transCommit();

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
     * Get staff members for department
     */
    public function getStaffForDepartment(string $department): array
    {
        return $this->profileModel->getStaffByDepartment($department);
    }
}
