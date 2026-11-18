<?php

declare(strict_types=1);

namespace App\Models;

final class ResetRequestModel extends BaseIctModel
{
    protected $table = 'reset_requests';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['ref_no', 'student_id', 'student_no', 'requester_name', 'contact', 'channel', 'verified_by', 'status'];

    public function newestFirst(?int $filterByAssignedUserId = null, ?array $departmentStaffIds = null): array
    {
        $query = $this->select('reset_requests.*, ta.assigned_to_user_id, assigned_user.username as assigned_to_username, ta.assigned_at')
            ->join('task_assignments ta', 'ta.request_id = reset_requests.id AND ta.request_type = "reset" AND ta.deleted_at IS NULL', 'left')
            ->join('users as assigned_user', 'assigned_user.id = ta.assigned_to_user_id', 'left');
        
        // Filter by assigned user if provided
        if ($filterByAssignedUserId !== null) {
            $query->where('ta.assigned_to_user_id', $filterByAssignedUserId);
        }
        
        // For chairpersons: show unassigned OR assigned to department staff
        if ($departmentStaffIds !== null) {
            if (empty($departmentStaffIds)) {
                // Department has no staff, only show unassigned
                $query->where('ta.assigned_to_user_id IS NULL');
            } else {
                // Show unassigned OR assigned to department staff
                $query->groupStart()
                    ->where('ta.assigned_to_user_id IS NULL')
                    ->orWhereIn('ta.assigned_to_user_id', $departmentStaffIds)
                ->groupEnd();
            }
        }
        
        return $query->orderBy('reset_requests.created_at', 'DESC')->findAll();
    }

    public function findForTracking(string $reference): ?array
    {
        return $this->select('id, ref_no reference_no, status, created_at')
            ->where('ref_no', $reference)
            ->first();
    }
}
