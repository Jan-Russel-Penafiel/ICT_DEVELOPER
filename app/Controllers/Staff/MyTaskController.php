<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\TaskAssignmentModel;
use App\Models\RepairRequestModel;
use App\Models\StaffProfileModel;
use App\Models\AssignmentHistoryModel;
use App\Models\NotificationModel;

/**
 * MyTaskController
 * Handles staff member's assigned tasks and task routing/passing functionality
 */
final class MyTaskController extends BaseController
{
    private TaskAssignmentModel $assignmentModel;
    private RepairRequestModel $repairModel;
    private StaffProfileModel $profileModel;
    private AssignmentHistoryModel $historyModel;
    private NotificationModel $notificationModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->repairModel = new RepairRequestModel();
        $this->profileModel = new StaffProfileModel();
        $this->historyModel = new AssignmentHistoryModel();
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Display staff member's assigned tasks with filtering tabs
     */
    public function index(): string
    {
        $user = auth()->user();
        $userId = (int) $user->id;

        // Get filter from query params
        $requestTypeFilter = $this->request->getGet('type') ?? 'all';
        $dateFilter = $this->request->getGet('date_filter') ?? 'all'; // all, weekly, monthly

        // Get all task assignments for this staff member
        $builder = $this->assignmentModel
            ->select('task_assignments.*')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->where('task_assignments.assignment_stage', 'staff');

        // Apply request type filter
        if ($requestTypeFilter === 'completed') {
            // Don't filter by request_type for completed - we'll filter by status later
        } elseif ($requestTypeFilter !== 'all') {
            $builder->where('task_assignments.request_type', $requestTypeFilter);
        }

        // Note: Date filtering is now handled client-side in JavaScript for better UX
        // Server-side filtering removed to allow instant filtering without page reload

        $assignments = $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        // Enrich assignments with request details
        $tasks = [];
        $completedTasks = [];
        
        foreach ($assignments as $assignment) {
            $taskData = $assignment;
            $isCompleted = false;
            
            if ($assignment['request_type'] === 'repair_request') {
                $repairRequest = $this->repairModel
                    ->select('repair_requests.*, assigned_by.username as assigned_by_username')
                    ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                    ->find($assignment['request_id']);
                
                if ($repairRequest) {
                    $taskData['request_no'] = $repairRequest['request_no'];
                    $taskData['client_name'] = $repairRequest['client_name'];
                    $taskData['contact_number'] = $repairRequest['contact_number'];
                    $taskData['office'] = $repairRequest['office'];
                    $taskData['service_description'] = $repairRequest['service_description'];
                    $taskData['status'] = $repairRequest['status'];
                    $taskData['is_priority'] = $repairRequest['is_priority'];
                    $taskData['service_type_network'] = $repairRequest['service_type_network'];
                    $taskData['service_type_hardware'] = $repairRequest['service_type_hardware'];
                    $taskData['service_type_software'] = $repairRequest['service_type_software'];
                    $taskData['service_type_it_assistance'] = $repairRequest['service_type_it_assistance'];
                    $taskData['service_type_others'] = $repairRequest['service_type_others'];
                    $taskData['assigned_by_username'] = $repairRequest['assigned_by_username'];
                    
                    // Check if completed
                    if (in_array(strtolower($repairRequest['status']), ['completed', 'rejected'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    }
                    
                    $tasks[] = $taskData;
                }
            } elseif ($assignment['request_type'] === 'id_request' || $assignment['request_type'] === 'replacement') {
                $idRequestModel = new \App\Models\IdRequestModel();
                $idRequest = $idRequestModel
                    ->select('id_requests.*, students.student_no, students.first_name, students.last_name, students.campus_id, campuses.name as campus, assigned_by.username as assigned_by_username')
                    ->join('students', 'students.id = id_requests.student_id')
                    ->join('campuses', 'campuses.id = students.campus_id')
                    ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                    ->find($assignment['request_id']);
                
                if ($idRequest) {
                    $taskData['request_no'] = $idRequest['reference_no'];
                    $taskData['client_name'] = $idRequest['last_name'] . ', ' . $idRequest['first_name'];
                    $taskData['contact_number'] = $idRequest['student_no'];
                    $taskData['office'] = $idRequest['campus'];
                    $taskData['status'] = $idRequest['status'];
                    $taskData['is_priority'] = 0;
                    $taskData['id_type'] = $idRequest['type'];
                    $taskData['or_number'] = $idRequest['or_number'] ?? '';
                    $taskData['assigned_by_username'] = $idRequest['assigned_by_username'];
                    
                    // Check if completed (Released or Rejected for ID requests)
                    if (in_array(strtolower($idRequest['status']), ['released', 'rejected', 'cancelled'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    }
                    
                    $tasks[] = $taskData;
                }
            }
        }

        // Filter tasks based on request type filter
        if ($requestTypeFilter === 'completed') {
            $tasks = $completedTasks;
        } elseif ($requestTypeFilter !== 'all') {
            // Tasks are already filtered by request_type in the query
        }

        // Count tasks by type (excluding completed)
        $typeCounts = [
            'repair_request' => 0,
            'id_request' => 0,
            'replacement' => 0,
        ];
        
        foreach ($tasks as $task) {
            $type = $task['request_type'];
            $status = strtolower($task['status']);
            
            // Don't count completed tasks in type counts
            if (!in_array($status, ['completed', 'rejected', 'released', 'cancelled'], true)) {
                if (isset($typeCounts[$type])) {
                    $typeCounts[$type]++;
                }
            }
        }

        // Get available staff members from the same department for task routing
        $staffProfile = $this->profileModel->where('user_id', $userId)->first();
        $department = $staffProfile['department'] ?? null;
        
        $availableStaff = [];
        if ($department) {
            $availableStaff = $this->profileModel
                ->select('staff_profiles.user_id, users.username, staff_profiles.department')
                ->join('users', 'users.id = staff_profiles.user_id')
                ->where('staff_profiles.department', $department)
                ->where('staff_profiles.user_id !=', $userId)
                ->findAll();
        }

        return view('staff/my_task', [
            'title' => 'My Tasks',
            'tasks' => $tasks,
            'typeCounts' => $typeCounts,
            'completedCount' => count($completedTasks),
            'requestTypeFilter' => $requestTypeFilter,
            'dateFilter' => $dateFilter,
            'availableStaff' => $availableStaff,
        ]);
    }

    /**
     * Route/pass a task to another staff member with notes
     */
    public function routeTask(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Validation
        $rules = [
            'task_assignment_id' => 'required|integer',
            'route_to_user_id' => 'required|integer',
            'routing_notes' => 'required|max_length[1000]',
            'request_id' => 'required|integer',
            'request_type' => 'required|in_list[repair_request,id_request,replacement]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $userId = (int) $user->id;
        $taskAssignmentId = (int) $data['task_assignment_id'];
        $routeToUserId = (int) $data['route_to_user_id'];
        $routingNotes = $data['routing_notes'];
        $requestId = (int) $data['request_id'];
        $requestType = $data['request_type'];

        // Verify that the current user owns the exact task assignment being routed.
        $currentAssignment = $this->assignmentModel->find($taskAssignmentId);

        if (
            ! $currentAssignment
            || $currentAssignment['assignment_stage'] !== 'staff'
            || (int) $currentAssignment['assigned_to_user_id'] !== $userId
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only route tasks assigned to you',
            ])->setStatusCode(403);
        }

        if (
            (int) $currentAssignment['request_id'] !== $requestId
            || $currentAssignment['request_type'] !== $requestType
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Task assignment does not match the request',
            ])->setStatusCode(400);
        }

        // Only tasks that are currently assigned may be routed.
        if ($requestType === 'repair_request') {
            $request = $this->repairModel->find($requestId);
        } elseif ($requestType === 'id_request' || $requestType === 'replacement') {
            $idRequestModel = new \App\Models\IdRequestModel();
            $request = $idRequestModel->find($requestId);
        }

        if ($request === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Task not found',
            ])->setStatusCode(404);
        }

        if (strtolower(trim((string) $request['status'])) !== 'assigned') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tasks can only be routed when their status is Assigned',
            ])->setStatusCode(400);
        }

        // Verify both staff members are in the same department
        $currentStaffProfile = $this->profileModel->where('user_id', $userId)->first();
        $targetStaffProfile = $this->profileModel->where('user_id', $routeToUserId)->first();

        if (!$currentStaffProfile || !$targetStaffProfile) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Staff profile not found',
            ])->setStatusCode(404);
        }

        if ($currentStaffProfile['department'] !== $targetStaffProfile['department']) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Can only route tasks within your department',
            ])->setStatusCode(403);
        }

        $this->assignmentModel->db->transStart();

        try {
            // Soft delete the current assignment (task is no longer with this user)
            $this->assignmentModel->delete($taskAssignmentId);
            
            // Create new assignment for the target staff member
            $newAssignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assignment_stage' => 'staff',
                'assigned_to_user_id' => $routeToUserId,
                'assigned_by_user_id' => $userId,
                'assignment_notes' => $routingNotes,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];

            $newAssignmentId = $this->assignmentModel->insert($newAssignmentData);

            if (!$newAssignmentId) {
                throw new \RuntimeException('Failed to create new assignment');
            }

            // Log the routing in assignment history
            $historyData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'event_type' => 'task_routed',
                'from_user_id' => $userId,
                'to_user_id' => $routeToUserId,
                'notes' => $routingNotes,
                'metadata' => json_encode([
                    'previous_assignment_id' => $taskAssignmentId,
                    'new_assignment_id' => $newAssignmentId,
                ]),
                'created_at' => date('Y-m-d H:i:s'),
            ];

            $this->historyModel->insert($historyData);

            // Create notification for the target staff member
            $targetUser = model('UserModel')->find($routeToUserId);
            
            // Get request details based on type
            $requestNo = '#' . $requestId;
            if ($requestType === 'repair_request') {
                $request = $this->repairModel->find($requestId);
                $requestNo = $request['request_no'] ?? $requestNo;
            } elseif ($requestType === 'id_request' || $requestType === 'replacement') {
                $idRequestModel = new \App\Models\IdRequestModel();
                $request = $idRequestModel->find($requestId);
                $requestNo = $request['reference_no'] ?? $requestNo;
            }
            
            $notificationData = [
                'request_no' => $requestNo,
                'from_user' => $user->username ?? 'a colleague',
                'notes' => $routingNotes,
            ];

            $this->notificationModel->createTaskRoutedNotification(
                $routeToUserId,
                $requestId,
                $notificationData,
                $requestType
            );

            $this->assignmentModel->db->transComplete();

            if ($this->assignmentModel->db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Task successfully routed to ' . ($targetUser->username ?? 'staff member') . '. The task has been removed from your list.',
            ]);

        } catch (\Exception $e) {
            $this->assignmentModel->db->transRollback();
            
            log_message('error', 'Task routing failed: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to route task: ' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }

    /**
     * Get routing history for a specific task
     */
    public function getRoutingHistory(int $requestId): \CodeIgniter\HTTP\ResponseInterface
    {
        $requestType = $this->request->getGet('request_type') ?? 'repair_request';

        $history = $this->historyModel
            ->select('assignment_history.*, 
                      from_user.username as from_username, 
                      to_user.username as to_username')
            ->join('users from_user', 'from_user.id = assignment_history.from_user_id', 'left')
            ->join('users to_user', 'to_user.id = assignment_history.to_user_id', 'left')
            ->where('assignment_history.request_id', $requestId)
            ->where('assignment_history.request_type', $requestType)
            ->where('assignment_history.event_type', 'task_routed')
            ->orderBy('assignment_history.created_at', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'success' => true,
            'history' => $history,
        ]);
    }

    /**
     * Get detailed task information including assignment notes
     */
    public function getTaskDetails(int $taskAssignmentId): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $userId = (int) $user->id;

        // Get the task assignment
        $assignment = $this->assignmentModel->find($taskAssignmentId);

        if (!$assignment) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Task assignment not found',
            ])->setStatusCode(404);
        }

        // Verify that the current user is the one assigned to this task
        if (
            $assignment['assignment_stage'] !== 'staff'
            || (int) $assignment['assigned_to_user_id'] !== $userId
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only view tasks assigned to you',
            ])->setStatusCode(403);
        }

        $taskDetails = $assignment;
        $requestDetails = null;

        // Get request details based on type
        if ($assignment['request_type'] === 'repair_request') {
            $repairRequest = $this->repairModel
                ->select('repair_requests.*, assigned_by.username as assigned_by_username')
                ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                ->find($assignment['request_id']);
            
            if ($repairRequest) {
                $requestDetails = [
                    'request_no' => $repairRequest['request_no'],
                    'type_label' => 'ICT Service Request',
                    'client_name' => $repairRequest['client_name'],
                    'contact_number' => $repairRequest['contact_number'],
                    'email' => 'N/A',
                    'office' => $repairRequest['office'],
                    'service_description' => $repairRequest['service_description'],
                    'status' => $repairRequest['status'],
                    'is_priority' => (bool) $repairRequest['is_priority'],
                    'created_at' => $repairRequest['created_at'],
                    'service_types' => [
                        'network' => (bool) $repairRequest['service_type_network'],
                        'hardware' => (bool) $repairRequest['service_type_hardware'],
                        'software' => (bool) $repairRequest['service_type_software'],
                        'it_assistance' => (bool) $repairRequest['service_type_it_assistance'],
                        'others' => (bool) $repairRequest['service_type_others'],
                    ],
                    'assigned_by' => $repairRequest['assigned_by_username'] ?? 'Unknown',
                ];
            }
        } elseif ($assignment['request_type'] === 'id_request' || $assignment['request_type'] === 'replacement') {
            $idRequestModel = new \App\Models\IdRequestModel();
            $idRequest = $idRequestModel
                ->select('id_requests.*, students.student_no, students.first_name, students.last_name, 
                         students.middle_name, students.program_strand, students.year_level, students.section,
                         students.contact_no, students.email, students.campus_id, campuses.name as campus, 
                         assigned_by.username as assigned_by_username')
                ->join('students', 'students.id = id_requests.student_id')
                ->join('campuses', 'campuses.id = students.campus_id')
                ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                ->find($assignment['request_id']);
            
            if ($idRequest) {
                $typeLabel = $assignment['request_type'] === 'id_request' ? 'New ID Request' : 'Lost ID Replacement';
                
                $requestDetails = [
                    'request_no' => $idRequest['reference_no'],
                    'type_label' => $typeLabel,
                    'client_name' => $idRequest['last_name'] . ', ' . $idRequest['first_name'] . ' ' . ($idRequest['middle_name'] ?? ''),
                    'contact_number' => $idRequest['student_no'],
                    'email' => $idRequest['email'] ?? 'N/A',
                    'office' => $idRequest['campus'],
                    'program_strand' => $idRequest['program_strand'] ?? 'N/A',
                    'year_level' => $idRequest['year_level'] ?? 'N/A',
                    'section' => $idRequest['section'] ?? 'N/A',
                    'student_contact' => $idRequest['contact_no'] ?? 'N/A',
                    'id_type' => $idRequest['type'] ?? 'N/A',
                    'or_number' => $idRequest['or_number'] ?? 'N/A',
                    'status' => $idRequest['status'],
                    'is_priority' => false,
                    'created_at' => $idRequest['created_at'],
                    'assigned_by' => $idRequest['assigned_by_username'] ?? 'Unknown',
                ];
            }
        }

        if (!$requestDetails) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request details not found',
            ])->setStatusCode(404);
        }

        return $this->response->setJSON([
            'success' => true,
            'task' => $taskDetails,
            'request' => $requestDetails,
        ]);
    }
}
