<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\TaskManagerService;
use App\Models\TaskAssignmentModel;
use App\Models\StaffProfileModel;
use App\Models\NotificationModel;

/**
 * TasksController
 * Handles task management for superusers (ICT Director, MIT/MIS Chairpersons)
 */
final class TasksController extends BaseController
{
    private TaskManagerService $taskService;
    private StaffProfileModel $profileModel;
    private TaskAssignmentModel $assignmentModel;
    private NotificationModel $notificationModel;

    public function __construct()
    {
        $this->taskService = new TaskManagerService();
        $this->profileModel = new StaffProfileModel();
        $this->assignmentModel = new TaskAssignmentModel();
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Display requests page for superusers
     */
    public function index(): string
    {
        $user = auth()->user();
        $department = null;
        $requests = [];

        // Determine user's role and fetch appropriate requests
        if ($user->inGroup('ict_director')) {
            $requests = $this->taskService->getAllRequests();
            $viewType = 'all';
        } elseif ($user->inGroup('mit_chairperson')) {
            $department = 'MIT';
            $requests = $this->taskService->getRequestsForDepartment('MIT');
            $viewType = 'department';
        } elseif ($user->inGroup('mis_chairperson')) {
            $department = 'MIS';
            $requests = $this->taskService->getRequestsForDepartment('MIS');
            $viewType = 'department';
        } else {
            return redirect()->back()->with('error', 'Access denied');
        }

        // Get unread notification count
        $unreadCount = $this->notificationModel->getUnreadCount((int) $user->id);

        return view('staff/tasks/index', [
            'requests' => $requests,
            'department' => $department,
            'viewType' => $viewType,
            'unreadCount' => $unreadCount,
        ]);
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

        // Validation
        $rules = [
            'request_id' => 'required|integer',
            'assigned_to_user_id' => 'required|integer',
            'assignment_notes' => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $requestId = (int) $data['request_id'];
        $assignedToUserId = (int) $data['assigned_to_user_id'];
        $notes = $data['assignment_notes'] ?? null;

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
        $isAssigned = $this->assignmentModel->isRequestAssigned($requestId);

        if ($isAssigned) {
            // Reassign
            $result = $this->taskService->reassignTask($requestId, $assignedToUserId, (int) $user->id, $notes);
        } else {
            // New assignment
            $result = $this->taskService->assignTask($requestId, $assignedToUserId, (int) $user->id, $notes);
        }

        $statusCode = $result['success'] ? 200 : 500;

        return $this->response->setJSON($result)->setStatusCode($statusCode);
    }

    /**
     * View task detail
     */
    public function view(int $requestId): string
    {
        $user = auth()->user();

        // Get request details with assignment info
        $requestModel = new \App\Models\RepairRequestModel();
        $request = $requestModel->find($requestId);

        if ($request === null) {
            return redirect()->back()->with('error', 'Request not found');
        }

        // Get assignment details
        $assignment = $this->assignmentModel->getCurrentAssignment($requestId);

        // Check access permissions
        if ($user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson')) {
            if ($assignment !== null) {
                $staffDepartment = $this->profileModel->getDepartmentForUser((int) $assignment['assigned_to_user_id']);
                $userDepartment = $user->inGroup('mit_chairperson') ? 'MIT' : 'MIS';

                if ($staffDepartment !== $userDepartment) {
                    return redirect()->back()->with('error', 'Access denied');
                }
            }
        }

        // Get assignment history
        $historyModel = new \App\Models\AssignmentHistoryModel();
        $history = $historyModel->getHistoryForRequest($requestId);

        // Get task notes
        $noteModel = new \App\Models\TaskNoteModel();
        $notes = $noteModel->getNotesForRequest($requestId);

        return view('staff/tasks/view', [
            'request' => $request,
            'assignment' => $assignment,
            'history' => $history,
            'notes' => $notes,
        ]);
    }

    /**
     * Get notifications (AJAX)
     */
    public function getNotifications(): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $notifications = $this->notificationModel->getUnreadForUser((int) $user->id, 50);

        return $this->response->setJSON([
            'success' => true,
            'notifications' => $notifications,
            'count' => count($notifications),
        ]);
    }

    /**
     * Mark notification as read (AJAX)
     */
    public function markNotificationRead(int $notificationId): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();

        // Verify notification belongs to user
        $notification = $this->notificationModel->find($notificationId);

        if ($notification === null || (int) $notification['user_id'] !== (int) $user->id) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Notification not found',
            ])->setStatusCode(404);
        }

        $result = $this->notificationModel->markAsRead($notificationId);

        return $this->response->setJSON([
            'success' => $result,
            'message' => $result ? 'Marked as read' : 'Failed to update',
        ]);
    }

    /**
     * Dashboard with analytics
     */
    public function dashboard(): string
    {
        $user = auth()->user();
        $department = null;

        if ($user->inGroup('mit_chairperson')) {
            $department = 'MIT';
        } elseif ($user->inGroup('mis_chairperson')) {
            $department = 'MIS';
        }

        $startDate = $this->request->getGet('start_date') ?? date('Y-m-d', strtotime('-30 days'));
        $endDate = $this->request->getGet('end_date') ?? date('Y-m-d');

        $metrics = $department !== null
            ? $this->taskService->getDepartmentMetrics($department, $startDate, $endDate)
            : [];

        return view('staff/tasks/dashboard', [
            'metrics' => $metrics,
            'department' => $department,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}
