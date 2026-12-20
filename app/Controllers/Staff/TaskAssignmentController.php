<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Validation\PortalRules;
use App\Services\TaskManagerService;
use App\Models\TaskAssignmentModel;
use App\Models\StaffProfileModel;
use CodeIgniter\Exceptions\PageNotFoundException;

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

        if ($user->inGroup('triads') || ($user->inGroup('superstaff') && $riskLevel === 'high')) {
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
                $allStaff[] = $chairperson;
            }

            // High Risk requests can also be routed to the ICT Director.
            if ($riskLevel === 'high') {
                $directors = $db->table('users')
                    ->select("users.id as user_id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_groups_users.group AS role, (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles")
                    ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                    ->where('auth_groups_users.group', 'ict_director')
                    ->where('users.active', 1)
                    ->where('users.deleted_at', null)
                    ->get()
                    ->getResultArray();

                foreach ($directors as $director) {
                    $allStaff[] = $director;
                }
            }
        } elseif ($user->inGroup('superstaff') || $user->inGroup('ict_director')) {
            $allStaff = array_merge(
                $this->profileModel->getStaffBySupervisorRole('chief_ict'),
                $this->profileModel->getStaffBySupervisorRole('chief_mis')
            );
        } elseif ($user->inGroup('chief_ict')) {
            $allStaff = $this->profileModel->getStaffBySupervisor((int) $user->id);
        } elseif ($user->inGroup('chief_mis')) {
            $allStaff = $this->profileModel->getStaffBySupervisor((int) $user->id);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to determine the staff supervision scope.',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_ict') || $user->inGroup('chief_mis')) {
            $excludedRoleUserIds = array_map('intval', array_column(
                $db->table('auth_groups_users')
                    ->select('user_id')
                    ->whereIn('group', ['chief_ict', 'chief_mis', 'triads', 'superstaff', 'ict_director'])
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
            $directors = $db->table('users')
                ->select("users.id as user_id, users.username, COALESCE(NULLIF(users.full_name, ''), users.username) AS full_name, auth_groups_users.group AS role, (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = users.id) AS roles")
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('auth_groups_users.group', 'ict_director')
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($directors as $director) {
                $allStaff[] = $director;
            }
        }
        
        // Remove duplicates and format for display
        $uniqueStaff = [];
        $seenIds = [];
        
        foreach ($allStaff as $member) {
            $userId = (int) $member['user_id'];
            if (!in_array($userId, $seenIds, true)) {
                $username = $member['username'];
                $displayName = staff_account_label($member);
                
                $uniqueStaff[] = [
                    'user_id' => $userId,
                    'username' => $username,
                    'full_name' => $member['full_name'] ?? $username,
                    'display_name' => $displayName,
                ];
                $seenIds[] = $userId;
            }
        }
        
        usort($uniqueStaff, static function (array $a, array $b): int {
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
        if ($riskLevel === 'high' && ($assignedToUserId < 1 || $notes === '' || mb_strlen($notes) > 1000)) {
            return redirect()->back()->with('error', 'Choose an eligible supervisor and enter assignment notes of 1 to 1,000 characters.');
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
                ->whereIn('auth_groups_users.group', ['chief_ict', 'chief_mis', 'ict_director'])
                ->countAllResults() > 0;
            if (! $eligible) {
                return redirect()->back()->with('error', 'The selected supervisor is not eligible for High Risk requests.');
            }
        }

        $ids = [];
        foreach ($rawIds as $id) {
            if (! PortalRules::validId($id)) {
                return redirect()->back()->with('error', 'The selected request list is invalid.');
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));

        $succeeded = [];
        $failed = [];
        foreach ($ids as $id) {
            try {
                $request = $db->table($types[$requestType]['table'])
                    ->where('id', $id)
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();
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
                $succeeded[] = $id;
            } catch (PageNotFoundException | \RuntimeException $exception) {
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
        $data = $this->submittedData();

        // Map request type to internal format if needed
        $hasRequestType = isset($data['request_type']);
        if (isset($data['request_type'])) {
            if (! is_string($data['request_type'])) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request type.',
                ])->setStatusCode(400);
            }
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
        if (! in_array($data['request_type'], [
            'id_request',
            'replacement',
            'reset',
            'repair_request',
            'institutional_email_request',
        ], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unsupported request type.',
            ])->setStatusCode(400);
        }

        $action = $data['action'] ?? 'assign_supervisor';
        $requestId = filter_var($data['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $assignedToUserId = filter_var($data['assigned_to_user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $notes = $data['assignment_notes'] ?? null;
        $requestType = $data['request_type'] ?? 'repair_request';
        $riskLevel = isset($data['risk_level']) && in_array($data['risk_level'], ['high', 'low'], true)
            ? $data['risk_level']
            : null;
        $user = auth()->user();

        if (! in_array($action, ['assign_staff', 'assign_visible_staff', 'mark_risk', 'assign_supervisor'], true)) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Choose a valid assignment action.']);
        }

        if ($requestId === false || ($notes !== null && (! is_string($notes) || mb_strlen($notes) > 1000))) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose a valid request and keep assignment notes within 1,000 characters.',
            ])->setStatusCode(400);
        }

        if (in_array($action, ['assign_staff', 'assign_visible_staff'], true)) {
            if ($user === null || ! $user->inGroup('chief_ict', 'chief_mis')) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Only MIT and MIS chiefs can assign requests to staff.',
                ])->setStatusCode(403);
            }
            if (! $hasRequestType) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'A request type is required.',
                ])->setStatusCode(400);
            }
            if (
                ! is_array($data)
                || ! isset($data['request_id'], $data['assigned_to_user_id'])
                || ! is_scalar($data['request_id'])
                || ! is_scalar($data['assigned_to_user_id'])
                || ! ctype_digit((string) $data['request_id'])
                || ! ctype_digit((string) $data['assigned_to_user_id'])
            ) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'A valid request and staff member must be selected.',
                ])->setStatusCode(400);
            }

            $notes = $data['assignment_notes'] ?? '';
            if (! is_string($notes) || mb_strlen($notes) > 1000) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Assignment notes must be 1,000 characters or fewer.',
                ])->setStatusCode(400);
            }

            return $this->assignRequestToSupervisedStaff(
                (int) $data['request_id'],
                (int) $data['assigned_to_user_id'],
                trim($notes),
                (string) $requestType,
                (int) $user->id,
                $action === 'assign_visible_staff'
            );
        }

        if (! $riskLevel) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Risk level is required.',
            ])->setStatusCode(400);
        }

        $db = db_connect();
        $isTriads = $user !== null && $user->inGroup('triads');
        $isSuperStaff = $user !== null && $user->inGroup('superstaff');

        if (! $isTriads && ! ($isSuperStaff && $riskLevel === 'high')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Only Triads can mark request risk; SuperStaff can assign or reroute High Risk supervisors.',
            ])->setStatusCode(403);
        }

        if ($action === 'mark_risk' && $riskLevel !== 'low') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Select a supervisor to mark a request as High Risk.',
            ])->setStatusCode(400);
        }

        if ($riskLevel === 'low') {
            try {
                $this->setRequestRiskLevel($requestType, $requestId, 'low');
            } catch (PageNotFoundException) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'The selected request could not be found.',
                ])->setStatusCode(404);
            }
            return $this->response->setJSON([
                'success' => true,
                'action' => 'mark_risk',
                'message' => 'Request marked as Low Risk. It is now visible to all staff.',
            ]);
        }

        if (trim($notes ?? '') === '') {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Enter assignment notes for high-risk requests.']);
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

        // High Risk: eligible groups are the chiefs and ICT Director.
        $eligibleGroups = ['chief_ict', 'chief_mis', 'ict_director'];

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

        $statusCode = $result['success'] ? 200 : 500;

        return $this->response->setJSON([
            'success' => $result['success'],
            'action' => 'assign_supervisor',
            'message' => $result['message'] ?? 'Supervisor assigned.',
            'assignment_id' => $result['assignment_id'] ?? null,
        ])->setStatusCode($statusCode);
    }

    /**
     * Assign an unassigned request to a staff member supervised by the chief.
     */
    private function assignRequestToSupervisedStaff(
        int $requestId,
        int $assignedToUserId,
        string $notes,
        string $requestType,
        int $assignedByUserId,
        bool $requireLowRisk = false
    ): \CodeIgniter\HTTP\ResponseInterface {
        $tables = [
            'id_request' => ['table' => 'id_requests', 'terminal' => ['released', 'rejected', 'cancelled']],
            'replacement' => ['table' => 'id_requests', 'terminal' => ['completed', 'cancelled', 'closed', 'rejected', 'released']],
            'reset' => ['table' => 'reset_requests', 'terminal' => ['closed', 'rejected']],
            'repair_request' => ['table' => 'repair_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
            'institutional_email_request' => ['table' => 'institutional_email_requests', 'terminal' => ['completed', 'rejected', 'cancelled']],
        ];
        if ($requestId < 1 || $assignedToUserId < 1 || ! isset($tables[$requestType])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'The request type or assignment details are invalid.',
            ])->setStatusCode(400);
        }

        $db = db_connect();
        $eligibleStaff = $db->table('staff_profiles')
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where('staff_profiles.user_id', $assignedToUserId)
            ->where('staff_profiles.supervisor_user_id', $assignedByUserId)
            ->where('staff_profiles.deleted_at', null)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->countAllResults() > 0;
        $hasIneligibleRole = $db->table('auth_groups_users')
            ->where('user_id', $assignedToUserId)
            ->whereIn('group', ['chief_ict', 'chief_mis', 'triads', 'superstaff', 'ict_director'])
            ->countAllResults() > 0;
        if (! $eligibleStaff || $hasIneligibleRole) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'The selected staff member is not active under your supervision.',
            ])->setStatusCode(403);
        }

        $request = $db->table($tables[$requestType]['table'])
            ->where('id', $requestId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (
            $request === null
            || ($requestType === 'id_request' && ($request['type'] ?? null) === 'replacement')
            || ($requestType === 'replacement' && ($request['type'] ?? null) !== 'replacement')
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'The selected request could not be found.',
            ])->setStatusCode(404);
        }
        if (in_array(strtolower((string) ($request['status'] ?? '')), $tables[$requestType]['terminal'], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'This request is already complete and cannot be assigned.',
            ])->setStatusCode(409);
        }
        if ($requireLowRisk) {
            if (($request['risk_level'] ?? null) !== 'low') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Only low-risk requests can be assigned from the visible requests page.',
                ])->setStatusCode(403);
            }
        }
        if ($this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff') !== null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'This request has already been assigned to staff.',
            ])->setStatusCode(409);
        }

        $riskLevel = in_array($request['risk_level'] ?? null, ['high', 'low'], true)
            ? $request['risk_level']
            : null;
        $result = $this->taskService->assignTask(
            $requestId,
            $assignedToUserId,
            $assignedByUserId,
            $notes,
            $requestType,
            'staff',
            $riskLevel
        );
        $statusCode = $result['success'] ? 200 : 422;

        return $this->response->setJSON([
            'success' => $result['success'],
            'action' => 'assign_staff',
            'message' => $result['message'] ?? 'Task assignment failed.',
            'assignment_id' => $result['assignment_id'] ?? null,
        ])->setStatusCode($statusCode);
    }

    /**
     * Persist the risk level on the request table itself (so it is visible
     * without requiring a task assignment record).
     */
    private function setRequestRiskLevel(string $requestType, int $requestId, string $riskLevel): void
    {
        if ($requestId < 1 || ! in_array($riskLevel, ['high', 'low'], true)) {
            throw new \RuntimeException('Invalid request risk update.');
        }

        $db = db_connect();
        $table = match ($requestType) {
            'id_request', 'replacement' => 'id_requests',
            'reset' => 'reset_requests',
            'institutional_email_request' => 'institutional_email_requests',
            'repair', 'repair_request' => 'repair_requests',
            default => throw new \RuntimeException('Unsupported request type.'),
        };
        $query = $db->table($table)
            ->where('id', $requestId)
            ->where('deleted_at', null);
        if ($requestType === 'id_request') {
            $query->where('type !=', 'replacement');
        } elseif ($requestType === 'replacement') {
            $query->where('type', 'replacement');
        }

        if ($query->countAllResults() < 1) {
            throw PageNotFoundException::forPageNotFound('The selected request could not be found.');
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
            throw new \RuntimeException('Could not save the request risk level.');
        }
    }
}
