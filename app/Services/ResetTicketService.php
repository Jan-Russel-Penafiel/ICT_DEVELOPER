<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ResetRequestModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

final class ResetTicketService
{
    public function __construct(private readonly ResetRequestModel $requests = new ResetRequestModel()) {}

    public function all(?int $filterByAssignedUserId = null, ?array $departmentStaffIds = null): array { return $this->requests->newestFirst($filterByAssignedUserId, $departmentStaffIds); }

    public function update(int $id, array $data): void
    {
        if (! $this->requests->find($id)) throw PageNotFoundException::forPageNotFound();
        $this->requests->update($id, ['student_no'=>trim((string)$data['student_no']),'requester_name'=>trim((string)$data['requester_name']),'contact'=>trim((string)$data['contact']),'channel'=>(string)$data['channel']]);
    }

    public function archive(int $id): void
    {
        if (! $this->requests->find($id)) throw PageNotFoundException::forPageNotFound();
        if (! $this->requests->delete($id)) throw new RuntimeException('Could not archive the reset ticket.');
    }

    public function transition(int $id, string $status, ?int $userId): void
    {
        $current = $this->requests->find($id);
        if (! $current) throw PageNotFoundException::forPageNotFound();
        $user = auth()->user();
        $assignments = new \App\Models\TaskAssignmentModel();
        $staffAssignment = $assignments->getCurrentAssignment($id, 'reset', 'staff');
        $supervisorAssignment = $assignments->getCurrentAssignment($id, 'reset', 'supervisor');
        $isAssignedStaff = $staffAssignment !== null
            && (int) $staffAssignment['assigned_to_user_id'] === $userId;
        $isAssignedHighRiskSupervisor = $supervisorAssignment !== null
            && (int) $supervisorAssignment['assigned_to_user_id'] === $userId
            && strtolower((string) ($supervisorAssignment['risk_level'] ?? '')) === 'high';

        if ($user !== null && $user->inGroup('chief_ict', 'chief_mis')) {
            if (! $isAssignedHighRiskSupervisor) {
                throw new RuntimeException('Only the chairperson assigned this High Risk request by Triads can update its status.');
            }
        } elseif (
            ! ($user !== null && $user->inGroup('admin', 'ict'))
            && ! $isAssignedStaff
            && ! $isAssignedHighRiskSupervisor
        ) {
            throw new RuntimeException('Only the assigned staff member can update this reset ticket status.');
        }

        $flow = ['requested'=>['verified','rejected'],'verified'=>['reset','rejected'],'reset'=>['closed']];
        if (! in_array($status, $flow[$current['status']] ?? [], true)) throw new RuntimeException('That status change is not allowed.');
        
        $fromStatus = $current['status'];
        
        (new StatusTransitionService(db_connect()))->transition('reset_requests', $id, $status, ['verified','reset','closed','rejected'], 'reset_request', $status === 'verified' ? ['verified_by' => $userId] : []);
        
        // Notify chairpersons and supervisor on status update
        if ($userId !== null) {
            $this->notifyOnStatusUpdate($id, $current, $fromStatus, $status, $userId);
        }
    }
    
    /**
     * Notify chairpersons and supervisor when reset ticket status is updated
     */
    private function notifyOnStatusUpdate(int $requestId, array $request, string $fromStatus, string $toStatus, int $staffId): void
    {
        try {
            $notificationModel = new \App\Models\NotificationModel();
            $taskAssignmentModel = new \App\Models\TaskAssignmentModel();
            
            // Get staff info
            $userModel = auth()->getProvider();
            $staff = $userModel->findById($staffId);
            $staffName = $staff->username ?? 'Staff member';
            
            // Create notification data
            $notificationData = [
                'request_no' => $request['ref_no'] ?? '#' . $requestId,
                'request_type' => 'reset_request',
                'client_name' => $request['requester_name'] ?? 'N/A',
                'office' => $request['office'] ?? 'N/A',
                'staff_name' => $staffName,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
            ];
            
            // Get the assignment to notify the supervisor
            $assignment = $taskAssignmentModel->getCurrentAssignment($requestId, 'reset');
            
            if ($assignment !== null) {
                $supervisorId = (int) $assignment['assigned_by_user_id'];
                $assignedStaffId = (int) $assignment['assigned_to_user_id'];
                
                // Notify supervisor if different from the staff making the change
                if ($supervisorId !== $staffId && $assignedStaffId === $staffId) {
                    $notificationModel->createStatusUpdateNotification(
                        $supervisorId,
                        $requestId,
                        $notificationData,
                        'reset_request'
                    );
                }
            }
            
            // Notify chairpersons
            $this->notifyChairpersonsForResetUpdate($staffId, $requestId, $notificationData, $notificationModel);
            
        } catch (\Exception $e) {
            // Log error but don't break the status change
            log_message('error', 'Failed to send reset status update notifications: ' . $e->getMessage());
        }
    }
    
    /**
     * Notify chairpersons (MIT/MIS) when their department staff updates reset ticket status
     */
    private function notifyChairpersonsForResetUpdate(int $staffId, int $requestId, array $notificationData, $notificationModel): void
    {
        try {
            // Get staff member's department
            $staffProfileModel = new \App\Models\StaffProfileModel();
            $staffProfile = $staffProfileModel->where('user_id', $staffId)->first();
            
            if (!$staffProfile || empty($staffProfile['department'])) {
                return;
            }
            
            $department = $staffProfile['department'];
            $userModel = auth()->getProvider();
            
            // Determine which chairperson group to notify based on department
            $chairpersonGroup = null;
            if (strtoupper($department) === 'MIT') {
                $chairpersonGroup = 'chief_ict';
            } elseif (strtoupper($department) === 'MIS') {
                $chairpersonGroup = 'chief_mis';
            }
            
            if ($chairpersonGroup === null) {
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
            
            // Notify each chairperson
            foreach ($chairpersons as $chairperson) {
                $chairpersonId = (int) $chairperson['id'];
                
                // Don't send notification to the staff member themselves if they are also a chairperson
                if ($chairpersonId === $staffId) {
                    continue;
                }
                
                // Create notification for chairperson
                $notificationModel->createStatusUpdateNotification(
                    $chairpersonId,
                    $requestId,
                    $notificationData,
                    'reset_request'
                );
            }
            
        } catch (\Exception $e) {
            // Log error but don't break the status change
            log_message('error', 'Failed to notify chairpersons for reset update: ' . $e->getMessage());
        }
    }
}
