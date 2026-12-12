<?php

declare(strict_types=1);

namespace App\Models;

final class RepairRequestModel extends BaseIctModel
{
    protected $table = 'repair_requests';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'request_no',
        'requester_user_id',
        'office',
        'client_name',
        'contact_number',
        'request_date',
        'service_type_network',
        'service_type_hardware',
        'service_type_software',
        'service_type_it_assistance',
        'service_type_others',
        'service_type_others_specify',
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
        'status'
    ];

    public function getCounts(?int $campusId = null): array
    {
        $query = $this->select('repair_requests.*')
            ->where('repair_requests.status', 'open');

        if ($campusId !== null) {
            $query->join('students', 'students.id = repair_requests.student_id')
                ->where('students.campus_id', $campusId);
        }

        return ['count' => $query->countAllResults()];
    }

    public function newestFirst(?int $filterByAssignedUserId = null, ?array $supervisedStaffIds = null): array
    {
        $query = $this->select('repair_requests.*,
                            received_staff.username as received_by_name,
                            received_staff.username as received_by_username,
                            COALESCE(NULLIF(received_staff.full_name, \'\'), received_staff.username) as received_by_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = received_staff.id) as received_by_roles,
                            assessed_staff.username as assessed_by_name,
                            assessed_staff.username as assessed_by_username,
                            COALESCE(NULLIF(assessed_staff.full_name, \'\'), assessed_staff.username) as assessed_by_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assessed_staff.id) as assessed_by_roles,
                            ta.assigned_to_user_id,
                            assigned_user.username as assigned_to_username,
                            COALESCE(NULLIF(assigned_user.full_name, \'\'), assigned_user.username) as assigned_to_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_user.id) as assigned_to_roles,
                            ta.assigned_at,
                            COALESCE(NULLIF(received_staff.full_name, \'\'), received_staff.username) as received_by_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = received_staff.id) as received_by_roles,
                            assessed_staff.username as assessed_by_name,
                            assessed_staff.username as assessed_by_username,
                            COALESCE(NULLIF(assessed_staff.full_name, \'\'), assessed_staff.username) as assessed_by_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assessed_staff.id) as assessed_by_roles,
                            ta.assigned_to_user_id,
                            assigned_user.username as assigned_to_username,
                            COALESCE(NULLIF(assigned_user.full_name, \'\'), assigned_user.username) as assigned_to_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_user.id) as assigned_to_roles,
                            ta.assigned_at,
                            supervisor_assignment.assigned_to_user_id as supervisor_user_id,
                            supervisor_user.username as supervisor_username,
                            COALESCE(NULLIF(supervisor_user.full_name, \'\'), supervisor_user.username) as supervisor_full_name,
                            (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = supervisor_user.id) as supervisor_roles,
                            supervisor_assignment.assigned_at as supervisor_assigned_at,
                            supervisor_assigner.username as supervisor_assigned_by_username,
                            CASE
                                WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_ict") THEN "Chief - Information Communication Technology"
                                WHEN EXISTS (SELECT 1 FROM auth_groups_users WHERE user_id = supervisor_assignment.assigned_to_user_id AND `group` = "chief_mis") THEN "Chief - Management Information System"
                                ELSE "Supervisor"
                            END as supervisor_role,
                            supervisor_assignment.risk_level as supervisor_risk_level')
            ->join('users as received_staff', 'received_staff.id = repair_requests.received_by_staff_id', 'left')
            ->join('users as assessed_staff', 'assessed_staff.id = repair_requests.assessed_by_staff_id', 'left')
            ->join('task_assignments ta', 'ta.request_id = repair_requests.id AND ta.request_type = "repair_request" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL', 'left')
            ->join('users as assigned_user', 'assigned_user.id = ta.assigned_to_user_id', 'left')
            ->join('task_assignments supervisor_assignment', 'supervisor_assignment.request_id = repair_requests.id AND supervisor_assignment.request_type = "repair_request" AND supervisor_assignment.assignment_stage = "supervisor" AND supervisor_assignment.deleted_at IS NULL', 'left')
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
                    ->where('repair_requests.risk_level', 'low')
                    ->groupEnd();
            } else {
                $query->orWhereIn('supervisor_assignment.assigned_to_user_id', $supervisedIds);
            }
            $query->groupEnd();
        }
        
        return $query->orderBy('repair_requests.created_at', 'DESC')->findAll();
    }

    public function officeOptions(): array
    {
        return $this->select('office')->distinct()->orderBy('office')->findAll();
    }

    public function findByRequestNumber(string $requestNumber): ?array
    {
        return $this->select('repair_requests.*, 
                            received_staff.username as received_by_name,
                            assessed_staff.username as assessed_by_name')
            ->join('users as received_staff', 'received_staff.id = repair_requests.received_by_staff_id', 'left')
            ->join('users as assessed_staff', 'assessed_staff.id = repair_requests.assessed_by_staff_id', 'left')
            ->where('request_no', $requestNumber)
            ->first();
    }

    public function findForTracking(string $reference): ?array
    {
        return $this->select('id, request_no reference_no, status, created_at, received_at, assessment_date, conforme_date')
            ->where('request_no', $reference)
            ->first();
    }

    public function getServiceTypes(array $request): array
    {
        $types = [];
        if (!empty($request['service_type_network'])) $types[] = 'Network';
        if (!empty($request['service_type_hardware'])) $types[] = 'Hardware';
        if (!empty($request['service_type_software'])) $types[] = 'Software';
        if (!empty($request['service_type_it_assistance'])) $types[] = 'IT Assistance';
        if (!empty($request['service_type_others'])) {
            $types[] = 'Others' . (!empty($request['service_type_others_specify']) ? ' (' . $request['service_type_others_specify'] . ')' : '');
        }
        return $types;
    }
}
