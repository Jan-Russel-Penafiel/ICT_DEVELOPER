<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\TaskManagerService;
use App\Models\TaskAssignmentModel;
use App\Models\StaffProfileModel;

/**
 * TaskAssignmentController
 * Handles task assignment functionality for the modals in queue pages
 */
final class TaskAssignmentController extends BaseController
{
    private TaskManagerService $taskService;
    private StaffProfileModel $profileModel;
    private TaskAssignmentModel $assignmentModel;

    public function __construct()
    {
        $this->taskService = new TaskManagerService();
        $this->profileModel = new StaffProfileModel();
        $this->assignmentModel = new TaskAssignmentModel();
    }

    /**
     * Get staff members for assignment dropdown (AJAX)
     */
    public function getStaffForAssignment(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $db = db_connect();
        $allStaff = [];

        // Risk level passed by the triads when marking a request High/Low Risk.
        $riskLevel = $this->request->getGet('risk_level') ?? null;

        if ($user->inGroup('triads')) {
            // ICT In-charge receives every request first and assigns it to the
            // appropriate Chief - Information Communication Technology or Chief - Management Information System.
            $chairpersons = $db->table('users')
                ->select("users.id as user_id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_groups_users.group AS role, (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles")
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->whereIn('auth_groups_users.group', ['chief_ict', 'chief_mis'])
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($chairpersons as $chairperson) {
                $chairperson['department_label'] = $chairperson['role'] === 'chief_ict'
                    ? 'Chief - Information Communication Technology'
                    : 'Chief - Management Information System';
                $allStaff[] = $chairperson;
            }

            // High Risk requests can also be routed to Superusers / Administrators.
            if ($riskLevel === 'high') {
                $superusers = $db->table('users')
                    ->select("users.id as user_id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_groups_users.group AS role, (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles")
                    ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                    ->whereIn('auth_groups_users.group', ['superuser', 'admin'])
                    ->where('users.active', 1)
                    ->where('users.deleted_at', null)
                    ->get()
                    ->getResultArray();

                foreach ($superusers as $su) {
                    $su['department_label'] = 'Superuser';
                    $allStaff[] = $su;
                }
            }
        } elseif ($user->inGroup('superstaff') || $user->inGroup('ict_director')) {
            // SuperStaff and ICT Director can assign to both MIT and MIS departments
            $mitStaff = $this->taskService->getStaffForDepartment('MIT');
            $misStaff = $this->taskService->getStaffForDepartment('MIS');
            
            // Add department label to each staff member
            foreach ($mitStaff as $member) {
                $member['department_label'] = 'MIT';
                $allStaff[] = $member;
            }
            
            foreach ($misStaff as $member) {
                $member['department_label'] = 'MIS';
                $allStaff[] = $member;
            }
            
        } elseif ($user->inGroup('chief_ict')) {
            $allStaff = $this->taskService->getStaffForDepartment('MIT');
            // Add department label
            foreach ($allStaff as &$member) {
                $member['department_label'] = 'Chief - Information Communication Technology';
            }
            
        } elseif ($user->inGroup('chief_mis')) {
            $allStaff = $this->taskService->getStaffForDepartment('MIS');
            // Add department label
            foreach ($allStaff as &$member) {
                $member['department_label'] = 'Chief - Management Information System';
            }
            
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to determine department',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_ict') || $user->inGroup('chief_mis')) {
            $excludedRoleUserIds = array_map('intval', array_column(
                $db->table('auth_groups_users')
                    ->select('user_id')
                    ->whereIn('group', ['chief_ict', 'chief_mis', 'triads', 'superstaff', 'ict_director', 'superuser', 'admin'])
                    ->get()
                    ->getResultArray(),
                'user_id'
            ));
            $allStaff = array_values(array_filter(
                $allStaff,
                static fn (array $member): bool => ! in_array((int) $member['user_id'], $excludedRoleUserIds, true)
            ));
        }
        
        if (! $user->inGroup('triads', 'chief_ict', 'chief_mis')) {
            $superusers = $db->table('users')
                ->select("users.id as user_id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_groups_users.group AS role, (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles")
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->whereIn('auth_groups_users.group', ['superuser', 'admin'])
                ->where('users.active', 1)
                ->get()
                ->getResultArray();

            foreach ($superusers as $su) {
                $su['department_label'] = 'Admin';
                $allStaff[] = $su;
            }
        }
        
        // Remove duplicates and format for display
        $uniqueStaff = [];
        $seenIds = [];
        
        foreach ($allStaff as $member) {
            $userId = (int) $member['user_id'];
            if (!in_array($userId, $seenIds, true)) {
                $username = $member['username'];
                $department = $member['department_label'] ?? 'Unknown';
                $displayName = staff_account_label($member);
                
                $uniqueStaff[] = [
                    'user_id' => $userId,
                    'username' => $username,
                    'full_name' => $member['full_name'] ?? $username,
                    'display_name' => $displayName,
                    'department' => $department,
                ];
                $seenIds[] = $userId;
            }
        }
        
        // Sort by department then username
        usort($uniqueStaff, function($a, $b) {
            $deptCompare = strcmp($a['department'], $b['department']);
            if ($deptCompare !== 0) {
                return $deptCompare;
            }
            return strcmp($a['username'], $b['username']);
        });

        return $this->response->setJSON([
            'success' => true,
            'staff' => $uniqueStaff,
            'count' => count($uniqueStaff),
        ]);
    }

    public function bulkAssign()
    {
        $rawIds = $this->request->getPost('request_ids');
        $requestTypeValue = $this->request->getPost('request_type');
        $riskLevelValue = $this->request->getPost('risk_level');
        $assignedToValue = $this->request->getPost('assigned_to_user_id');
        $notesValue = $this->request->getPost('assignment_notes');
        $requestType = is_string($requestTypeValue) ? $requestTypeValue : '';
        $riskLevel = is_string($riskLevelValue) ? $riskLevelValue : '';
        $assignedToUserId = is_scalar($assignedToValue) && ctype_digit((string) $assignedToValue)
            ? (int) $assignedToValue
            : 0;
        $notes = is_string($notesValue) ? trim($notesValue) : '';
        $types = [
            'id_request' => ['table' => 'id_requests', 'terminal' => ['released', 'rejected', 'cancelled']],
            'replacement' => ['table' => 'id_requests', 'terminal' => ['completed', 'cancelled', 'closed', 'rejected', 'released']],
            'reset' => ['table' => 'reset_requests', 'terminal' => ['closed', 'rejected']],
            'repair_request' => ['table' => 'repair_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
            'institutional_email_request' => ['table' => 'institutional_email_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
        ];

        if (! is_array($rawIds) || $rawIds === [] || count($rawIds) > 100) {
            return redirect()->back()->with('error', 'Select between 1 and 100 requests to assign.');
        }
        if (! isset($types[$requestType]) || ! in_array($riskLevel, ['high', 'low'], true)) {
            return redirect()->back()->with('error', 'Choose a valid request type and risk level.');
        }
        if ($riskLevel === 'high' && ($assignedToUserId < 1 || mb_strlen($notes) > 1000)) {
            return redirect()->back()->with('error', 'Choose an eligible supervisor and keep assignment notes under 1,000 characters.');
        }

        $user = auth()->user();
        if ($user === null || ! $user->inGroup('triads')) {
            return redirect()->back()->with('error', 'Only Triads can assign requests from the supervision queue.');
        }

        $db = db_connect();
        if ($riskLevel === 'high') {
            $eligible = $db->table('users')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('users.id', $assignedToUserId)
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->whereIn('auth_groups_users.group', ['chief_ict', 'chief_mis', 'superuser', 'admin'])
                ->countAllResults() > 0;
            if (! $eligible) {
                return redirect()->back()->with('error', 'The selected supervisor is not eligible for High Risk requests.');
            }
        }

        $ids = [];
        foreach ($rawIds as $id) {
            if (! is_scalar($id) || ! ctype_digit((string) $id) || (int) $id < 1) {
                return redirect()->back()->with('error', 'The selected request list is invalid.');
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));

        $succeeded = [];
        $failed = [];
        foreach ($ids as $id) {
            try {
                $request = $db->table($types[$requestType]['table'])->where('id', $id)->get()->getRowArray();
                if ($request === null) {
                    throw new \RuntimeException('Request not found.');
                }
                if (
                    ($requestType === 'id_request' && ($request['type'] ?? null) === 'replacement')
                    || ($requestType === 'replacement' && ($request['type'] ?? null) !== 'replacement')
                ) {
                    throw new \RuntimeException('This request does not match the selected queue.');
                }
                if (in_array(strtolower((string) ($request['status'] ?? '')), $types[$requestType]['terminal'], true)) {
                    throw new \RuntimeException('This request is already complete and cannot be assigned.');
                }

                if ($riskLevel === 'low') {
                    $this->setRequestRiskLevel($requestType, $id, 'low');
                    $succeeded[] = $id;
                    continue;
                }

                $staffAssignment = $this->assignmentModel->getCurrentAssignment($id, $requestType, 'staff');
                $supervisorAssignment = $this->assignmentModel->getCurrentAssignment($id, $requestType, 'supervisor');
                if ($staffAssignment !== null && $this->taskService->hasStatusChanged($id, $requestType)) {
                    throw new \RuntimeException('A supervisor cannot be changed after staff work has started.');
                }

                $result = $supervisorAssignment !== null
                    ? $this->taskService->reassignTask($id, $assignedToUserId, (int) $user->id, $notes, $requestType, 'supervisor', 'high')
                    : $this->taskService->assignTask($id, $assignedToUserId, (int) $user->id, $notes, $requestType, 'supervisor', 'high');

                if (empty($result['success'])) {
                    throw new \RuntimeException((string) ($result['message'] ?? 'Assignment failed.'));
                }
                $this->setRequestRiskLevel($requestType, $id, 'high');
                $succeeded[] = $id;
            } catch (\RuntimeException $exception) {
                $failed[$id] = $exception->getMessage();
            }
        }

        $successMessage = count($succeeded) . ' of ' . count($ids) . ' selected requests updated.';
        $failureDetails = [];
        foreach (array_slice($failed, 0, 5, true) as $id => $message) {
            $failureDetails[] = '#' . $id . ': ' . $message;
        }
        if (count($failed) > 5) {
            $failureDetails[] = 'and ' . (count($failed) - 5) . ' more';
        }

        $redirect = redirect()->back();
        if ($succeeded !== []) {
            $redirect = $redirect->with('success', $successMessage);
        }
        if ($failed !== []) {
            $redirect = $redirect->with('error', 'Could not assign ' . count($failed) . ' request(s). ' . implode(' ', $failureDetails));
        }

        return $redirect;
    }

    /**
     * Assign a request to a supervisor (High Risk) or mark its risk level (Low Risk).
     */
    public function assign(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Log incoming data for debugging
        log_message('debug', 'Task Assignment Request Data: ' . json_encode($data));

        // Map request type to internal format if needed
        if (isset($data['request_type'])) {
            $typeMap = [
                'id' => 'id_request',
                'repair' => 'repair_request',
                'replacement' => 'replacement',
                'reset' => 'reset',
                'institutional_email_request' => 'institutional_email_request',
                'account' => 'repair_request',
                'task' => 'repair_request', // default fallback
                'id_request' => 'id_request', // already in correct format
                'repair_request' => 'repair_request', // already in correct format
            ];

            // If it's already in the correct format, keep it; otherwise map it
            if (isset($typeMap[$data['request_type']])) {
                $data['request_type'] = $typeMap[$data['request_type']];
            }
        } else {
            // Default to repair_request if not specified
            $data['request_type'] = 'repair_request';
        }

        $action = $data['action'] ?? 'assign_supervisor';
        $requestId = (int) ($data['request_id'] ?? 0);
        $assignedToUserId = isset($data['assigned_to_user_id']) ? (int) $data['assigned_to_user_id'] : 0;
        $notes = $data['assignment_notes'] ?? null;
        $requestType = $data['request_type'] ?? 'repair_request';
        $riskLevel = isset($data['risk_level']) && in_array($data['risk_level'], ['high', 'low'], true)
            ? $data['risk_level']
            : null;

        if (! $riskLevel) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Risk level is required.',
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $db = db_connect();
        $isTriads = $user->inGroup('triads');

        if (! $isTriads) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Only Triads (ICT In-charge) can mark risk or assign supervisors.',
            ])->setStatusCode(403);
        }

        // ---- LOW RISK: Mark Risk only (no staff assignment) ----
        if ($action === 'mark_risk' || $riskLevel === 'low') {
            $this->setRequestRiskLevel($requestType, $requestId, 'low');
            return $this->response->setJSON([
                'success' => true,
                'action' => 'mark_risk',
                'message' => 'Request marked as Low Risk. It is now visible to all staff.',
            ]);
        }

        // ---- HIGH RISK: Assign to Supervisor ----
        if ($riskLevel !== 'high') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid risk level for supervisor assignment.',
            ])->setStatusCode(400);
        }

        // Validate assigned_to_user_id is present for High Risk
        if (! $assignedToUserId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'A supervisor must be selected for High Risk requests.',
            ])->setStatusCode(400);
        }

        $staffAssignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff');
        $supervisorAssignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'supervisor');

        // A task cannot be reassigned after its assigned staff member has changed its status.
        if ($staffAssignment !== null && $this->taskService->hasStatusChanged($requestId, $requestType)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'The supervisor cannot be changed after staff work has been assigned.',
            ])->setStatusCode(409);
        }

        // High Risk: eligible groups are the department chiefs, superuser, and admin.
        $eligibleGroups = ['chief_ict', 'chief_mis', 'superuser', 'admin'];

        $isEligibleSupervisor = $db->table('users')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
            ->where('users.id', $assignedToUserId)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->whereIn('auth_groups_users.group', $eligibleGroups)
            ->countAllResults() > 0;

        if (! $isEligibleSupervisor) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'High Risk requests can only be assigned to an active Chief - Information Communication Technology, Chief - Management Information System, or Superuser/Administrator.',
            ])->setStatusCode(403);
        }

        $assignmentStage = 'supervisor';
        $currentStageAssignment = $supervisorAssignment;

        if ($currentStageAssignment !== null) {
            $result = $this->taskService->reassignTask(
                $requestId,
                $assignedToUserId,
                (int) $user->id,
                $notes,
                $requestType,
                $assignmentStage,
                'high'
            );
        } else {
            $result = $this->taskService->assignTask(
                $requestId,
                $assignedToUserId,
                (int) $user->id,
                $notes,
                $requestType,
                $assignmentStage,
                'high'
            );
        }

        // Also persist risk_level='high' on the request table itself
        $this->setRequestRiskLevel($requestType, $requestId, 'high');

        $statusCode = $result['success'] ? 200 : 500;

        return $this->response->setJSON([
            'success' => $result['success'],
            'action' => 'assign_supervisor',
            'message' => $result['message'] ?? 'Supervisor assigned.',
            'assignment_id' => $result['assignment_id'] ?? null,
        ])->setStatusCode($statusCode);
    }

    /**
     * Persist the risk level on the request table itself (so it is visible
     * without requiring a task assignment record).
     */
    private function setRequestRiskLevel(string $requestType, int $requestId, string $riskLevel): void
    {
        $db = db_connect();
        $table = match ($requestType) {
            'id_request', 'replacement' => 'id_requests',
            'reset' => 'reset_requests',
            'institutional_email_request' => 'institutional_email_requests',
            'repair', 'repair_request' => 'repair_requests',
            default => throw new \RuntimeException('Unsupported request type.'),
        };
        if (! $db->table($table)->where('id', $requestId)->update(['risk_level' => $riskLevel])) {
            throw new \RuntimeException('Could not save the request risk level.');
        }
    }
}
