<?php

declare(strict_types=1);

namespace App\Models;

final class ResetRequestModel extends BaseIctModel
{
    protected $table = 'reset_requests';
    protected $useSoftDeletes = true;
    protected $allowedFields = ['ref_no', 'requester_user_id', 'student_id', 'student_no', 'requester_name', 'contact', 'channel', 'verified_by', 'status'];

    public function getCounts(?int $campusId = null): array
    {
        $query = $this->select('reset_requests.*')
            ->where('reset_requests.status', 'open');

        if ($campusId !== null) {
            $query->join('students', 'students.id = reset_requests.student_id')
                ->where('students.campus_id', $campusId);
        }

        return ['count' => $query->countAllResults()];
    }

    public function newestFirst(?int $filterByAssignedUserId = null, ?array $supervisedStaffIds = null): array
    {
        $query = $this->select('reset_requests.*, ta.assigned_to_user_id, assigned_user.username as assigned_to_username, COALESCE(NULLIF(assigned_user.full_name, \'\'), assigned_user.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_user.id) as assigned_to_roles, ta.assigned_at, supervisor_assignment.assigned_to_user_id as supervisor_user_id, supervisor_user.username as supervisor_username, COALESCE(NULLIF(supervisor_user.full_name, \'\'), supervisor_user.username) as supervisor_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = supervisor_user.id) as supervisor_roles, supervisor_assignment.assigned_at as supervisor_assigned_at, supervisor_assigner.username as supervisor_assigned_by_username, CASE WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_ict") THEN "Chief - Information Communication Technology" WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_mis") THEN "Chief - Management Information System" ELSE "Supervisor" END as supervisor_role, supervisor_assignment.risk_level as supervisor_risk_level')
            ->join('task_assignments ta', 'ta.request_id = reset_requests.id AND ta.request_type = "reset" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL', 'left')
            ->join('users as assigned_user', 'assigned_user.id = ta.assigned_to_user_id', 'left')
            ->join('task_assignments supervisor_assignment', 'supervisor_assignment.request_id = reset_requests.id AND supervisor_assignment.request_type = "reset" AND supervisor_assignment.assignment_stage = "supervisor" AND supervisor_assignment.deleted_at IS NULL', 'left')
            ->join('users as supervisor_user', 'supervisor_user.id = supervisor_assignment.assigned_to_user_id', 'left')
            ->join('users as supervisor_assigner', 'supervisor_assigner.id = supervisor_assignment.assigned_by_user_id', 'left');

        // Filter by assigned user if provided
        if ($filterByAssignedUserId !== null) {
            $query->where('ta.assigned_to_user_id', $filterByAssignedUserId);
        }

        // Chiefs also see unassigned Low Risk requests from the shared queue.
        if ($supervisedStaffIds !== null) {
            $supervisedIds = $supervisedStaffIds === [] ? [-1] : $supervisedStaffIds;
            $query->groupStart()->whereIn('ta.assigned_to_user_id', $supervisedIds);
            $user = auth()->user();
            if ($user !== null && $user->inGroup('chief_ict', 'chief_mis')) {
                $query->orWhere('supervisor_assignment.assigned_to_user_id', (int) $user->id);
                $query->orGroupStart()
                    ->where('ta.assigned_to_user_id', null)
                    ->where('supervisor_assignment.assigned_to_user_id', null)
                    ->where('reset_requests.risk_level', 'low')
                    ->groupEnd();
            } else {
                $query->orWhereIn('supervisor_assignment.assigned_to_user_id', $supervisedIds);
            }
            $query->groupEnd();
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