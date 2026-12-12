<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TaskAssignmentModel;
use App\Models\NotificationModel;
use App\Models\AssignmentHistoryModel;
use App\Models\InstitutionalEmailRequestModel;
use App\Models\RepairRequestModel;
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
    private InstitutionalEmailRequestModel $institutionalEmailRequestModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->notificationModel = new NotificationModel();
        $this->historyModel = new AssignmentHistoryModel();
        $this->requestModel = new RepairRequestModel();
        $this->institutionalEmailRequestModel = new InstitutionalEmailRequestModel();
    }

    /**
     * Check whether a request/task status has already been changed.
     */
    public function hasStatusChanged(int $requestId, string $requestType = 'repair_request'): bool
    {
        $assignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType);
        if ($assignment === null) {
            return false;
        }

        $assignedAt = $assignment['assigned_at'];
        $historyChanged = $this->historyModel
            ->where('request_id', $requestId)
            ->where('request_type', $requestType)
            ->whereIn('event_type', ['status_changed', 'status_updated'])
            ->where('created_at >=', $assignedAt)
            ->first();

        if ($historyChanged !== null) {
            return true;
        }

        $entityType = match ($requestType) {
            'id_request', 'replacement' => 'id_request',
            'reset' => 'reset_request',
            'institutional_email_request' => 'institutional_email_request',
            default => 'repair_request',
        };

        $statusLog = (new \App\Models\StatusLogModel())
            ->where('entity_type', $entityType)
            ->where('entity_id', $requestId)
            ->where('from_status IS NOT NULL')
            ->where('created_at >=', $assignedAt)
            ->first();

        return $statusLog !== null;
    }

    /**
     * Assign a request to a supervisor or staff member
     * Implements atomic transaction with assignment, status update, and history logging
     */
    public function assignTask(
        int $requestId,
        int $assignedToUserId,
        int $assignedByUserId,
        ?string $notes = null,
        string $requestType = 'repair_request',
        string $assignmentStage = 'staff',
        ?string $riskLevel = null
    ): array {
        $db = \Config\Database::connect();
        $transactionStarted = false;
        
        try {
            if (! $db->transBegin()) {
                throw new \RuntimeException('Could not start the assignment transaction.');
            }
            $transactionStarted = true;

            $lockTables = [
                'id_request'                  => 'id_requests',
                'replacement'                 => 'id_requests',
                'reset'                       => 'reset_requests',
                'institutional_email_request' => 'institutional_email_requests',
                'repair_request'              => 'repair_requests',
            ];
            $lockTable = $lockTables[$requestType] ?? null;
            if (
                $requestId < 1
                || $assignedToUserId < 1
                || $assignedByUserId < 1
                || $lockTable === null
                || ! in_array($assignmentStage, ['staff', 'supervisor'], true)
                || ($riskLevel !== null && ! in_array($riskLevel, ['high', 'low'], true))
            ) {
                throw new \RuntimeException('Invalid request or assignment details.');
            }
            if (strtolower($db->DBDriver) === 'mysqli') {
                $db->query("SELECT id FROM `{$lockTable}` WHERE id = ? FOR UPDATE", [$requestId]);
            }

            // Prevent duplicate active assignments under concurrent requests
            $existingActive = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, $assignmentStage);
            if ($existingActive !== null) {
                throw new \RuntimeException('This request already has an active assignment for this stage.');
            }
            
            // Get request details based on type
            $request = null;
            if ($requestType === 'id_request') {
                $idModel = new \App\Models\IdRequestModel();
                $request = $idModel->find($requestId);
                
                if ($request === null) {
                    throw new \RuntimeException("ID request #{$requestId} not found");
                }
            } elseif ($requestType === 'replacement') {
                $idModel = new \App\Models\IdRequestModel();
                $request = $idModel->find($requestId);
                
                if ($request === null) {
                    throw new \RuntimeException("Replacement request #{$requestId} not found");
                }
                if (($request['type'] ?? null) !== 'replacement') {
                    throw new \RuntimeException("Request #{$requestId} is not a replacement request.");
                }
            } elseif ($requestType === 'reset') {
                $resetModel = new \App\Models\ResetRequestModel();
                $request = $resetModel->find($requestId);
                
                if ($request === null) {
                    throw new \RuntimeException("Reset request #{$requestId} not found");
                }
            } elseif ($requestType === 'institutional_email_request') {
                $request = $this->institutionalEmailRequestModel->find($requestId);

                if ($request === null) {
                    throw new \RuntimeException("Institutional email request #{$requestId} not found");
                }
            } else {
                $request = $this->requestModel->find($requestId);
                
                if ($request === null) {
                    throw new \RuntimeException("Repair request #{$requestId} not found");
                }
            }
            if ($requestType === 'id_request' && ($request['type'] ?? null) === 'replacement') {
                throw new \RuntimeException("Request #{$requestId} is not an ID registration request.");
            }
            $this->persistRiskLevel($db, $lockTable, $requestType, $requestId, $riskLevel);
            $previousStatus = (string) ($request['status'] ?? '');
            $requestStatusChangedTo = null;

            // Create assignment
            $assignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assignment_stage' => $assignmentStage,
                'risk_level' => $riskLevel,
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
            if ($requestType === 'repair_request' && $assignmentStage === 'staff') {
                $updated = $this->requestModel->update($requestId, [
                    'status' => 'received',
                    'received_by_staff_id' => $assignedToUserId,
                    'received_at' => date('Y-m-d H:i:s')
                ]);

                if (! $updated) {
                    throw new \RuntimeException('Failed to update request status: ' . implode(', ', $this->requestModel->errors()));
                }
                if ($previousStatus !== 'received') {
                    $requestStatusChangedTo = 'received';
                }
            }
            if ($requestType === 'institutional_email_request' && $assignmentStage === 'staff') {
                if (! $this->institutionalEmailRequestModel->update($requestId, ['status' => 'assigned'])) {
                    throw new \RuntimeException(
                        'Failed to update institutional email request status: '
                        . implode(', ', $this->institutionalEmailRequestModel->errors())
                    );
                }
                if ($previousStatus !== 'assigned') {
                    $requestStatusChangedTo = 'assigned';
                }
            }

            // Record in assignment history
            if (! $this->historyModel->recordAssignment($requestId, $assignedByUserId, $assignedToUserId, $notes, $requestType)) {
                throw new \RuntimeException('Failed to record assignment history.');
            }

            // Notify the assigned supervisor or staff member.
            $notificationData = [];
            if ($requestType === 'id_request' || $requestType === 'replacement') {
                $notificationData = [
                    'request_no' => $request['reference_no'] ?? '#' . $requestId,
                    'student_name' => trim(($request['first_name'] ?? '') . ' ' . ($request['last_name'] ?? '')),
                    'campus' => $request['campus'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            } elseif ($requestType === 'reset') {
                $notificationData = [
                    'request_no' => $request['ref_no'] ?? '#' . $requestId,
                    'student_no' => $request['student_no'] ?? 'N/A',
                    'requester_name' => $request['requester_name'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            } elseif ($requestType === 'institutional_email_request') {
                $notificationData = [
                    'request_no' => $request['request_no'] ?? '#' . $requestId,
                    'client_name' => $request['client_name'] ?? 'N/A',
                    'office' => $request['office'] ?? 'N/A',
                    'request_label' => 'Institutional email repair',
                    'institutional_email' => $request['institutional_email'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            } else {
                $notificationData = [
                    'request_no' => $request['request_no'] ?? '#' . $requestId,
                    'client_name' => $request['client_name'] ?? 'N/A',
                    'office' => $request['office'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'No notes provided',
                ];
            }

            if (! $this->notificationModel->createAssignmentNotification(
                $assignedToUserId,
                $requestId,
                $notificationData,
                $requestType,
                $assignmentStage
            )) {
                throw new \RuntimeException('Failed to create the assignment notification.');
            }

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('The assignment transaction failed to commit.');
            }
            $transactionStarted = false;

            if ($requestStatusChangedTo !== null) {
                (new RequestStatusEmailNotifier())->notify(
                    $requestType,
                    $request,
                    $previousStatus,
                    $requestStatusChangedTo
                );
            }

            return [
                'success' => true,
                'assignment_id' => $assignmentId,
                'message' => $assignmentStage === 'supervisor'
                    ? 'Request routed to supervisor successfully.'
                    : 'Task assigned successfully.',
            ];
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                $db->transRollback();
            }

            return [
                'success' => false,
                'message' => 'Assignment failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Reassign a supervisor route or staff assignment
     */
    public function reassignTask(
        int $requestId,
        int $newStaffUserId,
        int $reassignedByUserId,
        ?string $notes = null,
        string $requestType = 'repair_request',
        string $assignmentStage = 'staff',
        ?string $riskLevel = null
    ): array {
        $db = \Config\Database::connect();
        $transactionStarted = false;
        
        try {
            if (! $db->transBegin()) {
                throw new \RuntimeException('Could not start the reassignment transaction.');
            }
            $transactionStarted = true;

            $lockTables = [
                'id_request'                  => 'id_requests',
                'replacement'                 => 'id_requests',
                'reset'                       => 'reset_requests',
                'institutional_email_request' => 'institutional_email_requests',
                'repair_request'              => 'repair_requests',
            ];
            $lockTable = $lockTables[$requestType] ?? null;
            if (
                $requestId < 1
                || $newStaffUserId < 1
                || $reassignedByUserId < 1
                || $lockTable === null
                || ! in_array($assignmentStage, ['staff', 'supervisor'], true)
                || ($riskLevel !== null && ! in_array($riskLevel, ['high', 'low'], true))
            ) {
                throw new \RuntimeException('Invalid request or reassignment details.');
            }
            if (strtolower($db->DBDriver) === 'mysqli') {
                $db->query("SELECT id FROM `{$lockTable}` WHERE id = ? FOR UPDATE", [$requestId]);
            }
            
            // Get current assignment
            $currentAssignment = $this->assignmentModel->getCurrentAssignment(
                $requestId,
                $requestType,
                $assignmentStage
            );

            if ($currentAssignment === null) {
                // No current assignment found - fall back to new assignment
                log_message('info', "No existing assignment found for request #{$requestId} type {$requestType}, creating new assignment instead");
                $db->transRollback();
                $transactionStarted = false;
                return $this->assignTask(
                    $requestId,
                    $newStaffUserId,
                    $reassignedByUserId,
                    $notes,
                    $requestType,
                    $assignmentStage,
                    $riskLevel
                );
            }

            $previousStaffId = (int) $currentAssignment['assigned_to_user_id'];
            
            // Check if assigning to the same person
            if ($previousStaffId === $newStaffUserId) {
                $this->persistRiskLevel($db, $lockTable, $requestType, $requestId, $riskLevel);
                if (! $db->transStatus() || ! $db->transCommit()) {
                    throw new \RuntimeException('The reassignment transaction failed to commit.');
                }
                $transactionStarted = false;

                return [
                    'success' => true,
                    'unchanged' => true,
                    'assignment_id' => (int) $currentAssignment['id'],
                    'message' => $assignmentStage === 'supervisor'
                        ? 'This request is already routed to this supervisor.'
                        : 'Task is already assigned to this staff member.',
                ];
            }

            // Soft delete old assignment
            $deleted = $this->assignmentModel->delete($currentAssignment['id']);
            
            if (!$deleted) {
                throw new \RuntimeException('Failed to remove previous assignment');
            }

            // Create new assignment
            $assignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assignment_stage' => $assignmentStage,
                'risk_level' => $riskLevel,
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

            if (! $this->historyModel->recordReassignment(
                $requestId,
                $reassignedByUserId,
                $previousStaffId,
                $newStaffUserId,
                $notes,
                $metadata,
                $requestType
            )) {
                throw new \RuntimeException('Failed to record reassignment history.');
            }

            // Get request details for notification
            if ($requestType === 'id_request' || $requestType === 'replacement') {
                $idModel = new \App\Models\IdRequestModel();
                $request = $idModel->find($requestId);
            } elseif ($requestType === 'reset') {
                $request = (new \App\Models\ResetRequestModel())->find($requestId);
            } elseif ($requestType === 'institutional_email_request') {
                $request = $this->institutionalEmailRequestModel->find($requestId);
            } else {
                $request = $this->requestModel->find($requestId);
            }
            if ($request === null) {
                throw new \RuntimeException("Request #{$requestId} was not found during reassignment.");
            }
            if (
                ($requestType === 'id_request' && ($request['type'] ?? null) === 'replacement')
                || ($requestType === 'replacement' && ($request['type'] ?? null) !== 'replacement')
            ) {
                throw new \RuntimeException("Request #{$requestId} does not match the selected request type.");
            }
            $this->persistRiskLevel($db, $lockTable, $requestType, $requestId, $riskLevel);

            // Create notification for new staff (with fallback values if request not found)
            $notificationData = [];
            if ($requestType === 'id_request' || $requestType === 'replacement') {
                $notificationData = [
                    'request_no' => $request['reference_no'] ?? '#' . $requestId,
                    'student_name' => $request ? trim(($request['first_name'] ?? '') . ' ' . ($request['last_name'] ?? '')) : 'Student',
                    'campus' => $request['campus'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'Task reassigned to you',
                ];
            } elseif ($requestType === 'reset') {
                $notificationData = [
                    'request_no' => $request['ref_no'] ?? '#' . $requestId,
                    'student_no' => $request['student_no'] ?? 'N/A',
                    'requester_name' => $request['requester_name'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'Task reassigned to you',
                ];
            } elseif ($requestType === 'institutional_email_request') {
                $notificationData = [
                    'request_no' => $request['request_no'] ?? '#' . $requestId,
                    'client_name' => $request['client_name'] ?? 'N/A',
                    'office' => $request['office'] ?? 'N/A',
                    'request_label' => 'Institutional email repair',
                    'institutional_email' => $request['institutional_email'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'Task reassigned to you',
                ];
            } else {
                $notificationData = [
                    'request_no' => $request['request_no'] ?? '#' . $requestId,
                    'client_name' => $request['client_name'] ?? 'N/A',
                    'office' => $request['office'] ?? 'N/A',
                    'assignment_notes' => $notes ?? 'Task reassigned to you',
                ];
            }

            if (! $this->notificationModel->createAssignmentNotification(
                $newStaffUserId,
                $requestId,
                $notificationData,
                $requestType,
                $assignmentStage
            )) {
                throw new \RuntimeException('Failed to create the reassignment notification.');
            }

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('The reassignment transaction failed to commit.');
            }
            $transactionStarted = false;

            return [
                'success' => true,
                'assignment_id' => $assignmentId,
                'message' => $assignmentStage === 'supervisor'
                    ? 'Supervisor route updated successfully.'
                    : 'Task reassigned successfully.',
            ];
        } catch (\Throwable $e) {
            if ($transactionStarted) {
                $db->transRollback();
            }
            log_message('error', 'Reassignment failed: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());

            return [
                'success' => false,
                'message' => 'Reassignment failed: ' . $e->getMessage(),
            ];
        }
    }

    private function persistRiskLevel(
        \CodeIgniter\Database\BaseConnection $db,
        string $table,
        string $requestType,
        int $requestId,
        ?string $riskLevel
    ): void {
        if ($riskLevel === null) {
            return;
        }

        $query = $db->table($table)
            ->where('id', $requestId)
            ->where('deleted_at', null);
        if ($requestType === 'id_request') {
            $query->where('type !=', 'replacement');
        } elseif ($requestType === 'replacement') {
            $query->where('type', 'replacement');
        }

        if (! $query->update(['risk_level' => $riskLevel])) {
            throw new \RuntimeException('Failed to update the request risk level.');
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

        // Verify caller is the assigned staff member or the ICT Director.
        $currentAssignment = $this->assignmentModel->getCurrentAssignment($requestId, 'repair_request', 'staff')
            ?? $this->assignmentModel->getCurrentAssignment($requestId);
        $actor = auth()->getProvider()->findById($userId);
        $isAdminActor = $actor !== null && $actor->inGroup('ict_director');
        if (! $isAdminActor && ($currentAssignment === null || (int) ($currentAssignment['assigned_to_user_id'] ?? 0) !== $userId)) {
            return [
                'success' => false,
                'message' => 'Only the assigned staff member can update this task status.',
            ];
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

            if (strtolower($db->DBDriver) === 'mysqli') {
                $db->query('SELECT id FROM `repair_requests` WHERE id = ? FOR UPDATE', [$requestId]);
            }
            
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

            $requesterUserId = (int) ($request['requester_user_id'] ?? 0);
            if ($requesterUserId > 0) {
                $this->notificationModel->createRequesterStatusNotification(
                    $requesterUserId,
                    $requestId,
                    [
                        'request_no' => $request['request_no'] ?? '#' . $requestId,
                        'request_label' => 'ICT service request',
                        'request_type' => 'repair_request',
                        'from_status' => $currentStatus,
                        'to_status' => $newStatus,
                        'status_notes' => $notes,
                    ],
                    'repair_request'
                );
            }

            (new RequestStatusEmailNotifier())->notify(
                'repair_request',
                $request,
                (string) $currentStatus,
                $newStatus
            );

            return [
                'success' => true,
                'message' => 'Task status updated successfully',
            ];
        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'TaskManagerService::updateTaskStatus failed: {message}', ['message' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Status update failed. Please try again.',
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

}
