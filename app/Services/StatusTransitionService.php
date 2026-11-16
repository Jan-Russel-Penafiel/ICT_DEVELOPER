<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\StatusLogModel;
use App\Models\NotificationModel;
use App\Models\TaskAssignmentModel;
use App\Models\RepairRequestModel;
use CodeIgniter\Database\BaseConnection;
use DomainException;

final class StatusTransitionService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    /** @param list<string> $allowed */
    public function transition(string $table, int $id, string $to, array $allowed, string $entityType, array $extra = []): void
    {
        if (! in_array($to, $allowed, true)) throw new DomainException('Unsupported status transition.');
        $this->db->transStart();
        $row = $this->db->table($table)->where('id', $id)->get()->getRowArray();
        if ($row === null) throw new DomainException('Ticket not found.');
        $from = (string) $row['status'];
        if ($from === $to) { $this->db->transComplete(); return; }
        $this->db->table($table)->where('id', $id)->update(array_merge($extra, ['status' => $to, 'updated_at' => date('Y-m-d H:i:s')]));
        
        // Log status change
        (new StatusLogModel())->insert([
            'entity_type' => $entityType, 'entity_id' => $id, 'from_status' => $from, 'to_status' => $to,
            'user_id' => auth()->id(), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        
        // Create notification for supervisor/chairperson when staff updates status
        $this->notifySupervisorOnStatusUpdate($id, $entityType, $from, $to, $row);
        
        $this->db->transComplete();
        if (! $this->db->transStatus()) throw new DomainException('Could not record status change.');
    }
    
    /**
     * Notify supervisor when staff updates task status
     */
    private function notifySupervisorOnStatusUpdate(int $requestId, string $requestType, string $fromStatus, string $toStatus, array $request): void
    {
        try {
            $assignmentModel = new TaskAssignmentModel();
            $notificationModel = new NotificationModel();
            
            // Get current assignment to find who assigned the task (supervisor)
            $assignment = $assignmentModel->getCurrentAssignment($requestId, $requestType);
            
            if ($assignment === null) {
                // No assignment found, no notification needed
                return;
            }
            
            $supervisorId = (int) $assignment['assigned_by_user_id'];
            $staffId = (int) $assignment['assigned_to_user_id'];
            
            // Don't notify if it's the same person (self-update)
            if ($supervisorId === $staffId) {
                return;
            }
            
            // Get staff info
            $userModel = auth()->getProvider();
            $staff = $userModel->findById($staffId);
            $staffName = $staff->username ?? 'Staff member';
            
            // Get request details based on type
            $requestNo = '#' . $requestId;
            $clientName = 'N/A';
            $office = 'N/A';
            
            if ($requestType === 'repair_request') {
                $requestNo = $request['request_no'] ?? $requestNo;
                $clientName = $request['client_name'] ?? $clientName;
                $office = $request['office'] ?? $office;
            } elseif ($requestType === 'id_request' || $requestType === 'replacement') {
                $idModel = new \App\Models\IdRequestModel();
                $idRequest = $idModel->find($requestId);
                if ($idRequest) {
                    $requestNo = $idRequest['reference_no'] ?? $requestNo;
                    $clientName = trim(($idRequest['first_name'] ?? '') . ' ' . ($idRequest['last_name'] ?? ''));
                    
                    // Get campus name
                    $campusModel = new \App\Models\CampusModel();
                    $campus = $campusModel->find($idRequest['campus_id'] ?? 0);
                    $office = $campus['name'] ?? 'Unknown Campus';
                }
            } elseif ($requestType === 'reset') {
                $resetModel = new \App\Models\ResetRequestModel();
                $resetRequest = $resetModel->find($requestId);
                if ($resetRequest) {
                    $requestNo = $resetRequest['ref_no'] ?? $requestNo;
                    $clientName = $resetRequest['requester_name'] ?? $clientName;
                    $office = $resetRequest['office'] ?? $office;
                }
            }
            
            // Create notification data
            $notificationData = [
                'request_no' => $requestNo,
                'request_type' => $requestType,
                'client_name' => $clientName,
                'office' => $office,
                'staff_name' => $staffName,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ];
            
            // Create the notification
            $notificationModel->createStatusUpdateNotification(
                $supervisorId,
                $requestId,
                $notificationData,
                $requestType
            );
            
        } catch (\Exception $e) {
            // Log error but don't break the status transition
            log_message('error', 'Failed to create supervisor notification: ' . $e->getMessage());
        }
    }
}
