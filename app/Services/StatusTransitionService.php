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

        if (in_array($entityType, ['repair_request', 'institutional_email_request', 'reset_request', 'id_request'], true)) {
            (new RequestStatusEmailNotifier())->notify($entityType, $row, $from, $to);
        }

        $requesterUserId = (int) ($row['requester_user_id'] ?? 0);
        if ($requesterUserId > 0) {
            $requestNumber = (string) ($row['request_no'] ?? $row['reference_no'] ?? $row['ref_no'] ?? '#' . $id);
            (new NotificationModel())->createRequesterStatusNotification(
                $requesterUserId,
                $id,
                [
                    'request_no' => $requestNumber,
                    'request_label' => ucwords(str_replace('_', ' ', $entityType)),
                    'request_type' => $entityType,
                    'from_status' => $from,
                    'to_status' => $to,
                ],
                $entityType
            );
        }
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
            $assignment = $assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff')
                ?? $assignmentModel->getCurrentAssignment($requestId, $requestType, 'supervisor');
            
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
            
            if ($requestType === 'repair_request' || $requestType === 'institutional_email_request') {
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
            } elseif ($requestType === 'reset_request') {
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
            
            // Notify the direct supervisor/assignor
            $notificationModel->createStatusUpdateNotification(
                $supervisorId,
                $requestId,
                $notificationData,
                $requestType
            );
            
            // Notify chairpersons and superUser (MIT) about status updates
            $this->notifyChairpersonsOnStatusUpdate($staffId, $requestId, $notificationData, $requestType, $notificationModel);
            
        } catch (\Exception $e) {
            // Log error but don't break the status transition
            log_message('error', 'Failed to create supervisor notification: ' . $e->getMessage());
        }
    }
    
    /**
     * Notify chairpersons (MIT/MIS) when their department staff updates task status
     */
    private function notifyChairpersonsOnStatusUpdate(int $staffId, int $requestId, array $notificationData, string $requestType, NotificationModel $notificationModel): void
    {
        try {
            log_message('debug', "Attempting to notify chairpersons for staff ID: {$staffId}, request ID: {$requestId}, type: {$requestType}");
            
            // Get staff member's department
            $staffProfileModel = new \App\Models\StaffProfileModel();
            $staffProfile = $staffProfileModel->where('user_id', $staffId)->first();
            
            log_message('debug', "Staff profile found: " . json_encode($staffProfile));
            
            if (!$staffProfile || empty($staffProfile['department'])) {
                log_message('info', "No staff profile or department found for user ID: {$staffId}");
                return;
            }
            
            $department = $staffProfile['department'];
            $userModel = auth()->getProvider();
            
            log_message('debug', "Staff department: {$department}");
            
            // Determine which chairperson group to notify based on department
            $chairpersonGroup = null;
            if (strtoupper($department) === 'MIT') {
                $chairpersonGroup = 'chief_ict';
            } elseif (strtoupper($department) === 'MIS') {
                $chairpersonGroup = 'chief_mis';
            }
            
            log_message('debug', "Chairperson group determined: " . ($chairpersonGroup ?? 'NONE'));
            
            if ($chairpersonGroup === null) {
                log_message('info', "No chairperson group found for department: {$department}");
                return;
            }
            
            // Get all users in the chairperson group
            $db = db_connect();
            $chairpersons = $db->table('users')
                ->select('users.id')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('auth_groups_users.group', $chairpersonGroup)
                ->where('users.active', 1)
                ->get()
                ->getResultArray();
            
            log_message('debug', "Found " . count($chairpersons) . " chairpersons to notify");
            
            // Notify each chairperson
            foreach ($chairpersons as $chairperson) {
                $chairpersonId = (int) $chairperson['id'];
                
                // Don't send notification to the staff member themselves if they are also a chairperson
                if ($chairpersonId === $staffId) {
                    continue;
                }
                
                // Create notification for chairperson
                log_message('info', "Creating notification for chairperson ID: {$chairpersonId}, request ID: {$requestId}");
                $notificationModel->createStatusUpdateNotification(
                    $chairpersonId,
                    $requestId,
                    $notificationData,
                    $requestType
                );
                log_message('info', "Notification created successfully for chairperson ID: {$chairpersonId}");
            }
            
        } catch (\Exception $e) {
            // Log error but don't break the status transition
            log_message('error', 'Failed to notify chairpersons: ' . $e->getMessage());
        }
    }
}
