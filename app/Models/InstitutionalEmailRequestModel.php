<?php

declare(strict_types=1);

namespace App\Models;

final class InstitutionalEmailRequestModel extends BaseIctModel
{
    protected $table = 'institutional_email_requests';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'request_no',
        'requester_user_id',
        'office',
        'client_name',
        'contact_number',
        'institutional_email',
        'request_date',
        'service_description',
        'is_priority',
        'schedule',
        'received_by_staff_id',
        'received_by_signature',
        'received_at',
        'can_be_repaired',
        'diagnosis_parts_replacement',
        'diagnosis_cost_exceeds_30_percent',
        'diagnosis_incompatible_software',
        'acquisition_cost',
        'assessment',
        'assessment_date',
        'assessed_by_staff_id',
        'assessed_by_signature',
        'conforme_client_name',
        'conforme_signature',
        'conforme_date',
        'status',
        'risk_level',
    ];

    public function newestFirst(?int $assignedUserId = null, ?array $supervisedStaffIds = null): array
    {
        $query = $this->select('institutional_email_requests.*,
                            ta.assigned_to_user_id,
                            assigned_user.username as assigned_to_username,
                            COALESCE(NULLIF(assigned_user.full_name, \'\'), assigned_user.username) as assigned_to_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_user.id) as assigned_to_roles,
                            ta.assigned_at,
                            supervisor_assignment.assigned_to_user_id as supervisor_user_id,
                            supervisor_user.username as supervisor_username,
                            COALESCE(NULLIF(supervisor_user.full_name, \'\'), supervisor_user.username) as supervisor_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = supervisor_user.id) as supervisor_roles,
                            supervisor_assignment.risk_level as supervisor_risk_level')
            ->join(
                'task_assignments ta',
                'ta.request_id = institutional_email_requests.id AND ta.request_type = "institutional_email_request" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL',
                'left'
            )
            ->join('users as assigned_user', 'assigned_user.id = ta.assigned_to_user_id', 'left')
            ->join(
                'task_assignments supervisor_assignment',
                'supervisor_assignment.request_id = institutional_email_requests.id AND supervisor_assignment.request_type = "institutional_email_request" AND supervisor_assignment.assignment_stage = "supervisor" AND supervisor_assignment.deleted_at IS NULL',
                'left'
            )
            ->join('users as supervisor_user', 'supervisor_user.id = supervisor_assignment.assigned_to_user_id', 'left')
            ->orderBy('institutional_email_requests.created_at', 'DESC');

        if ($assignedUserId !== null || $supervisedStaffIds !== null) {
            $visibleStaffIds = $supervisedStaffIds ?? [$assignedUserId];
            if ($visibleStaffIds === []) {
                $visibleStaffIds = [-1];
            }

            $query->groupStart()
                ->whereIn('ta.assigned_to_user_id', $visibleStaffIds);
            $user = auth()->user();
            if ($user !== null && $user->inGroup('chief_ict', 'chief_mis')) {
                $query->orWhere('supervisor_assignment.assigned_to_user_id', (int) $user->id);
                $query->orGroupStart()
                    ->where('ta.assigned_to_user_id', null)
                    ->where('supervisor_assignment.assigned_to_user_id', null)
                    ->where('institutional_email_requests.risk_level', 'low')
                    ->groupEnd();
            } elseif ($assignedUserId !== null) {
                $query->orWhere('supervisor_assignment.assigned_to_user_id', $assignedUserId);
            } else {
                $query->orWhereIn('supervisor_assignment.assigned_to_user_id', $visibleStaffIds);
            }
            $query->groupEnd();
        }

        return $query->findAll();
    }

    public function institutionalEmailRequests(): array
    {
        return $this->select('id, request_no, office, client_name, contact_number, institutional_email, service_description, is_priority, status, created_at')
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    public function findForTracking(string $reference): ?array
    {
        return $this->select('id, request_no reference_no, status, created_at')
            ->where('request_no', $reference)
            ->first();
    }
}
