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
        $department = null;

        if ($user->inGroup('mit_chairperson')) {
            $department = 'MIT';
        } elseif ($user->inGroup('mis_chairperson')) {
            $department = 'MIS';
        } elseif ($user->inGroup('ict_director')) {
            // ICT Director can assign to either department
            $department = $this->request->getGet('department') ?? 'MIT';
        }

        if ($department === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unable to determine department',
            ])->setStatusCode(403);
        }

        $staff = $this->taskService->getStaffForDepartment($department);

        return $this->response->setJSON([
            'success' => true,
            'staff' => $staff,
        ]);
    }

    /**
     * Assign a task to a staff member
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
        $requestId = (int) $data['request_id'];
        $assignedToUserId = (int) $data['assigned_to_user_id'];
        $notes = $data['assignment_notes'] ?? null;
        $requestType = $data['request_type'] ?? 'repair_request';

        // Check if staff member belongs to the correct department
        if ($user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson')) {
            $userDepartment = $user->inGroup('mit_chairperson') ? 'MIT' : 'MIS';
            $staffDepartment = $this->profileModel->getDepartmentForUser($assignedToUserId);

            if ($staffDepartment !== $userDepartment) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Staff member does not belong to your department',
                ])->setStatusCode(403);
            }
        }

        // Check if already assigned
        $isAssigned = $this->assignmentModel->isRequestAssigned($requestId, $requestType);

        if ($isAssigned) {
            // Reassign
            $result = $this->taskService->reassignTask($requestId, $assignedToUserId, (int) $user->id, $notes, $requestType);
        } else {
            // New assignment
            $result = $this->taskService->assignTask($requestId, $assignedToUserId, (int) $user->id, $notes, $requestType);
        }

        $statusCode = $result['success'] ? 200 : 500;

        return $this->response->setJSON($result)->setStatusCode($statusCode);
    }
}
