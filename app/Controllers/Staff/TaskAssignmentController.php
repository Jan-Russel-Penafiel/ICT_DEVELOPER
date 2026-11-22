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

        if ($user->inGroup('triads')) {
            // ICT In-charge receives every request first and assigns it to the
            // appropriate MIT or MIS chairperson.
            $chairpersons = $db->table('users')
                ->select('users.id as user_id, users.username, auth_groups_users.group')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->whereIn('auth_groups_users.group', ['mit_chairperson', 'mis_chairperson'])
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($chairpersons as $chairperson) {
                $chairperson['department_label'] = $chairperson['group'] === 'mit_chairperson'
                    ? 'MIT Chairperson'
                    : 'MIS Chairperson';
                unset($chairperson['group']);
                $allStaff[] = $chairperson;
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
            
        } elseif ($user->inGroup('mit_chairperson')) {
            $allStaff = $this->taskService->getStaffForDepartment('MIT');
            // Add department label
            foreach ($allStaff as &$member) {
                $member['department_label'] = 'MIT Chairperson';
            }
            
        } elseif ($user->inGroup('mis_chairperson')) {
            $allStaff = $this->taskService->getStaffForDepartment('MIS');
            // Add department label
            foreach ($allStaff as &$member) {
                $member['department_label'] = 'MIS Chairperson';
            }
            
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to determine department',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson')) {
            $excludedRoleUserIds = array_map('intval', array_column(
                $db->table('auth_groups_users')
                    ->select('user_id')
                    ->whereIn('group', ['mit_chairperson', 'mis_chairperson', 'triads', 'superstaff', 'ict_director', 'superuser', 'admin'])
                    ->get()
                    ->getResultArray(),
                'user_id'
            ));
            $allStaff = array_values(array_filter(
                $allStaff,
                static fn (array $member): bool => ! in_array((int) $member['user_id'], $excludedRoleUserIds, true)
            ));
        }
        
        if (! $user->inGroup('triads', 'mit_chairperson', 'mis_chairperson')) {
            $superusers = $db->table('users')
                ->select('users.id as user_id, users.username')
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
                
                // Format display name with department
                $displayName = "{$username} ({$department})";
                
                $uniqueStaff[] = [
                    'user_id' => $userId,
                    'username' => $username,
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

    /**
     * Assign a request to a supervisor or staff member.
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

        // Validation
        $rules = [
            'request_id' => 'required|integer',
            'assigned_to_user_id' => 'required|integer',
            'assignment_notes' => 'permit_empty|max_length[1000]',
            'request_type' => 'required|in_list[repair_request,id_request,replacement,reset]',
        ];

        if (! $this->validateData($data, $rules)) {
            log_message('error', 'Task Assignment Validation Failed: ' . json_encode($this->validator->getErrors()));
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $this->validator->getErrors()),
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $db = db_connect();
        $requestId = (int) $data['request_id'];
        $assignedToUserId = (int) $data['assigned_to_user_id'];
        $notes = $data['assignment_notes'] ?? null;
        $requestType = $data['request_type'] ?? 'repair_request';

        $staffAssignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff');
        $supervisorAssignment = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'supervisor');
        $isTriads = $user->inGroup('triads');
        $isChairperson = $user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson');

        // A task cannot be reassigned after its assigned staff member has changed its status.
        if ($staffAssignment !== null && $this->taskService->hasStatusChanged($requestId, $requestType)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot reassign a task after its status has changed',
            ])->setStatusCode(400);
        }

        if ($isTriads && $staffAssignment !== null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'The supervisor cannot be changed after staff work has been assigned.',
            ])->setStatusCode(409);
        }

        if (! $isTriads && $staffAssignment === null && $supervisorAssignment === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unassigned requests must first be assigned by Triads (ICT In-charge).',
            ])->setStatusCode(403);
        }

        if ($isTriads) {
            $isEligibleSupervisor = $db->table('users')
                ->join('auth_groups_users', 'auth_groups_users.user_id = users.id')
                ->where('users.id', $assignedToUserId)
                ->where('users.active', 1)
                ->where('users.deleted_at', null)
                ->whereIn('auth_groups_users.group', ['mit_chairperson', 'mis_chairperson'])
                ->countAllResults() > 0;

            if (! $isEligibleSupervisor) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Triads can assign requests only to an active MIT or MIS Chairperson.',
                ])->setStatusCode(403);
            }
            $assignmentStage = 'supervisor';
            $currentStageAssignment = $supervisorAssignment;
        } elseif ($isChairperson) {
            if (
                $supervisorAssignment === null
                || (int) $supervisorAssignment['assigned_to_user_id'] !== (int) $user->id
            ) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This request has not been routed to your chairperson role by Triads.',
                ])->setStatusCode(403);
            }

            $userDepartment = $user->inGroup('mit_chairperson') ? 'MIT' : 'MIS';
            $staffDepartment = $this->profileModel->getDepartmentForUser($assignedToUserId);
            $isActiveStaff = $db->table('users')
                ->where('id', $assignedToUserId)
                ->where('active', 1)
                ->where('deleted_at', null)
                ->countAllResults() > 0;
            $hasPrivilegedRole = $db->table('auth_groups_users')
                ->where('user_id', $assignedToUserId)
                ->whereIn('group', ['mit_chairperson', 'mis_chairperson', 'triads', 'superstaff', 'ict_director', 'superuser', 'admin'])
                ->countAllResults() > 0;

            if ($staffDepartment !== $userDepartment || ! $isActiveStaff || $hasPrivilegedRole) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'You can assign this request only to staff in your own department.',
                ])->setStatusCode(403);
            }

            $assignmentStage = 'staff';
            $currentStageAssignment = $staffAssignment;
        } else {
            $assignmentStage = 'staff';
            $currentStageAssignment = $staffAssignment;
        }

        if ($currentStageAssignment !== null) {
            $result = $this->taskService->reassignTask(
                $requestId,
                $assignedToUserId,
                (int) $user->id,
                $notes,
                $requestType,
                $assignmentStage
            );
        } else {
            $result = $this->taskService->assignTask(
                $requestId,
                $assignedToUserId,
                (int) $user->id,
                $notes,
                $requestType,
                $assignmentStage
            );
        }

        $statusCode = $result['success'] ? 200 : 500;

        return $this->response->setJSON($result)->setStatusCode($statusCode);
    }
}
