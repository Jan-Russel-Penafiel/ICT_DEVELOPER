<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\TaskAssignmentModel;
use App\Models\RepairRequestModel;
use App\Models\StaffProfileModel;
use App\Models\AssignmentHistoryModel;
use App\Models\NotificationModel;
use CodeIgniter\Database\RawSql;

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
    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $user = auth()->user();
        if ($user->inGroup('triads')) {
            return redirect()->to(site_url('staff/triads/requests'));
        }

        $userId = (int) $user->id;
        $canViewSupervisorTasks = $user->inGroup('mit_chairperson', 'mis_chairperson');

        // Get filter from query params
        $requestTypeFilter = $this->request->getGet('type') ?? 'all';
        $pageView = $this->request->getGet('view') === 'visible' ? 'visible' : 'tasks';
        $visibleRequestTypeFilter = $this->request->getGet('visible_type') ?? 'all';
        $visibleRequestTypes = ['all', 'repair_request', 'id_request', 'replacement', 'reset'];
        if (! \in_array($visibleRequestTypeFilter, $visibleRequestTypes, true)) {
            $visibleRequestTypeFilter = 'all';
        }
        $dateFilter = $this->request->getGet('date_filter') ?? 'all'; // all, weekly, monthly

        // Get all task assignments for this staff member
        $builder = $this->assignmentModel
            ->select('task_assignments.*')
            ->where('task_assignments.assigned_to_user_id', $userId)
            ->groupStart()
                ->where('task_assignments.assignment_stage', 'staff');
        if ($canViewSupervisorTasks) {
            $builder->orWhere('task_assignments.assignment_stage', 'supervisor');
        }
        $builder->groupEnd();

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
            } elseif ($assignment['request_type'] === 'reset') {
                $resetRequest = (new \App\Models\ResetRequestModel())
                    ->select('reset_requests.*, assigned_by.username as assigned_by_username')
                    ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                    ->find($assignment['request_id']);

                if ($resetRequest) {
                    $taskData['request_no'] = $resetRequest['ref_no'];
                    $taskData['client_name'] = $resetRequest['requester_name'];
                    $taskData['contact_number'] = $resetRequest['student_no'];
                    $taskData['office'] = $resetRequest['channel'];
                    $taskData['status'] = $resetRequest['status'];
                    $taskData['assigned_by_username'] = $resetRequest['assigned_by_username'];

                    if (in_array(strtolower($resetRequest['status']), ['closed', 'rejected'], true)) {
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
            'reset' => 0,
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

        // All staff-visible requests: unassigned (any risk) + low-risk (assigned or not).
        $visibleRequests = $pageView === 'visible' ? $this->getVisibleRequests() : [];
        if ($visibleRequestTypeFilter !== 'all') {
            $visibleRequests = array_values(array_filter(
                $visibleRequests,
                static fn (array $request): bool => $request['request_type'] === $visibleRequestTypeFilter
            ));
        }

        return view('staff/my_task', [
            'title' => 'My Tasks',
            'pageView' => $pageView,
            'tasks' => $tasks,
            'typeCounts' => $typeCounts,
            'completedCount' => count($completedTasks),
            'requestTypeFilter' => $requestTypeFilter,
            'visibleRequestTypeFilter' => $visibleRequestTypeFilter,
            'dateFilter' => $dateFilter,
            'availableStaff' => $availableStaff,
            'unassignedRequests' => $visibleRequests,
        ]);
    }

    /**
     * Fetch all requests visible to any staff member:
     *   - Every unassigned request (any risk) -> can be taken
     *   - Every Low Risk request (assigned or not) -> visible to all staff
     */
    private function getVisibleRequests(): array
    {
        $db = db_connect();
        $visible = [];
        $typeLabels = [
            'repair_request' => 'ICT Service Request',
            'id_request' => 'ID Request',
            'replacement' => 'ID Replacement',
            'reset' => 'Password Reset',
        ];

        // Helper to normalize a row
        $normalize = function (array $row, string $requestType, ?array $assignment = null) use ($typeLabels): array {
            $assignedTo = null;
            if ($assignment) {
                $assignedTo = $assignment['assigned_to_username'] ?? null;
            }
            return [
                'request_id' => (int) $row['id'],
                'request_type' => $requestType,
                'request_no' => $row['reference_no'] ?? $row['request_no'] ?? $row['ref_no'] ?? '',
                'client_name' => $row['client_name']
                    ?? trim((string) ($row['last_name'] ?? '') . ', ' . (string) ($row['first_name'] ?? ''))
                    ?? $row['requester_name'] ?? '',
                'contact_number' => $row['student_no'] ?? $row['contact_number'] ?? '',
                'office' => $row['campus'] ?? $row['office'] ?? $row['channel'] ?? '',
                'status' => $row['status'],
                'risk_level' => $row['risk_level'] ?? null,
                'type_label' => $row['type_label'] ?? $typeLabels[$requestType] ?? 'Request',
                'created_at' => $row['created_at'],
                'assigned_to_username' => $assignedTo,
                'is_assigned' => $assignment !== null,
                'can_take' => $assignment === null,
            ];
        };

        // --- ID requests & Lost-ID replacements ---
        $idRows = $db->table('id_requests ir')
            ->select('ir.id, ir.reference_no, ir.type, ir.status, ir.risk_level, ir.created_at,
                      s.student_no, s.first_name, s.last_name, c.name as campus,
                      ta.assigned_to_user_id, u.username as assigned_to_username')
            ->join('students s', 's.id = ir.student_id')
            ->join('campuses c', 'c.id = s.campus_id')
            ->join('task_assignments ta', new RawSql('ta.request_id = ir.id AND ta.request_type IN ("id_request", "replacement") AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
            ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
            ->where('ir.deleted_at', null)
            ->groupStart()
                ->where('ta.id', null)
                ->orWhere('ir.risk_level', 'low')
            ->groupEnd()
            ->groupStart()
                ->where('ir.risk_level', null)
                ->orWhere('ir.risk_level !=', 'high')
            ->groupEnd()
            ->orderBy('ir.created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($idRows as $row) {
            $assignment = $row['assigned_to_user_id'] ? [
                'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                'assigned_to_username' => $row['assigned_to_username'],
            ] : null;
            $visible[] = $normalize($row,
                $row['type'] === 'replacement' ? 'replacement' : 'id_request',
                $assignment);
        }

        // --- Repair / ICT Service Requests ---
        $repairRows = $db->table('repair_requests rr')
            ->select('rr.id, rr.request_no, rr.client_name, rr.contact_number, rr.office, rr.status, rr.risk_level, rr.created_at,
                      ta.assigned_to_user_id, u.username as assigned_to_username')
            ->join('task_assignments ta', new RawSql('ta.request_id = rr.id AND ta.request_type = "repair_request" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
            ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
            ->where('rr.deleted_at', null)
            ->groupStart()
                ->where('ta.id', null)
                ->orWhere('rr.risk_level', 'low')
            ->groupEnd()
            ->groupStart()
                ->where('rr.risk_level', null)
                ->orWhere('rr.risk_level !=', 'high')
            ->groupEnd()
            ->orderBy('rr.created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($repairRows as $row) {
            $assignment = $row['assigned_to_user_id'] ? [
                'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                'assigned_to_username' => $row['assigned_to_username'],
            ] : null;
            $visible[] = $normalize($row, 'repair_request', $assignment);
        }

        // --- Password reset tickets ---
        $resetRows = $db->table('reset_requests rr')
            ->select('rr.id, rr.ref_no, rr.requester_name, rr.student_no, rr.channel, rr.status, rr.risk_level, rr.created_at,
                      ta.assigned_to_user_id, u.username as assigned_to_username')
            ->join('task_assignments ta', new RawSql('ta.request_id = rr.id AND ta.request_type = "reset" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
            ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
            ->where('rr.deleted_at', null)
            ->groupStart()
                ->where('ta.id', null)
                ->orWhere('rr.risk_level', 'low')
            ->groupEnd()
            ->groupStart()
                ->where('rr.risk_level', null)
                ->orWhere('rr.risk_level !=', 'high')
            ->groupEnd()
            ->orderBy('rr.created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($resetRows as $row) {
            $assignment = $row['assigned_to_user_id'] ? [
                'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                'assigned_to_username' => $row['assigned_to_username'],
            ] : null;
            $visible[] = $normalize($row, 'reset', $assignment);
        }

        usort($visible, function (array $a, array $b): int {
            $aTime = strtotime((string) ($a['created_at'] ?? ''));
            $bTime = strtotime((string) ($b['created_at'] ?? ''));
            return $bTime <=> $aTime;
        });

        return $visible;
    }

    /**
     * Allow a staff member to take (claim) an unassigned request.
     */
    public function takeTask(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $rules = [
            'request_id' => 'required|integer',
            'request_type' => 'required|in_list[id_request,replacement,repair_request,reset]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed: ' . implode(', ', $this->validator->getErrors()),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $userId = (int) $user->id;
        $requestId = (int) $data['request_id'];
        $requestType = $data['request_type'];

        // Triads use the supervision queue instead of taking tasks here.
        if ($user->inGroup('triads')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Use the Request Supervision queue to assign requests.',
            ])->setStatusCode(403);
        }

        // Verify the request exists and has no active staff-stage assignment.
        $existing = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff');
        if ($existing !== null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'This request has already been assigned to a staff member.',
            ])->setStatusCode(409);
        }

        $request = null;
        if ($requestType === 'id_request' || $requestType === 'replacement') {
            $idModel = new \App\Models\IdRequestModel();
            $request = $idModel->find($requestId);
        } elseif ($requestType === 'repair_request') {
            $request = $this->repairModel->find($requestId);
        } elseif ($requestType === 'reset') {
            $resetModel = new \App\Models\ResetRequestModel();
            $request = $resetModel->find($requestId);
        }

        if ($request === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Request not found.',
            ])->setStatusCode(404);
        }

        $db = db_connect();
        $db->transStart();

        $assignmentId = $this->assignmentModel->insert([
            'request_id' => $requestId,
            'request_type' => $requestType,
            'assignment_stage' => 'staff',
            'assigned_to_user_id' => $userId,
            'assigned_by_user_id' => $userId,
            'assignment_notes' => 'Self-assigned from unassigned queue.',
            'assigned_at' => date('Y-m-d H:i:s'),
        ]);

        if ($assignmentId === false) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to take request: ' . implode(', ', $this->assignmentModel->errors()),
            ])->setStatusCode(500);
        }

        // For repair requests, mark as received so work can begin.
        if ($requestType === 'repair_request') {
            $this->repairModel->update($requestId, [
                'status' => 'received',
                'received_by_staff_id' => $userId,
                'received_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $this->historyModel->recordAssignment($requestId, $userId, $userId, 'Self-assigned from unassigned queue.', $requestType);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to take request.',
            ])->setStatusCode(500);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Request taken successfully. It is now assigned to you.',
            'assignment_id' => (int) $assignmentId,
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
