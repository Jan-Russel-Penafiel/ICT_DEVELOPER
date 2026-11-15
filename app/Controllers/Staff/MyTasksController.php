<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\TaskManagerService;
use App\Models\TaskAssignmentModel;
use App\Models\NotificationModel;
use App\Models\TaskNoteModel;

/**
 * MyTasksController
 * Handles task viewing and status updates for staff members
 */
final class MyTasksController extends BaseController
{
    private TaskManagerService $taskService;
    private TaskAssignmentModel $assignmentModel;
    private NotificationModel $notificationModel;
    private TaskNoteModel $noteModel;

    public function __construct()
    {
        $this->taskService = new TaskManagerService();
        $this->assignmentModel = new TaskAssignmentModel();
        $this->notificationModel = new NotificationModel();
        $this->noteModel = new TaskNoteModel();
    }

    /**
     * Display my assigned tasks
     */
    public function index(): string
    {
        $user = auth()->user();
        $status = $this->request->getGet('status');
        $search = $this->request->getGet('search');

        // Get assignments for this staff member
        $assignments = $this->assignmentModel->getAssignmentsForStaff((int) $user->id, $status);

        // Filter by search if provided
        if ($search !== null) {
            $assignments = array_filter($assignments, function ($assignment) use ($search) {
                return stripos($assignment['request_no'], $search) !== false
                    || stripos($assignment['requester'], $search) !== false;
            });
        }

        // Get status counts
        $statusCounts = $this->assignmentModel->getStatusCounts((int) $user->id);

        // Get unread notification count
        $unreadCount = $this->notificationModel->getUnreadCount((int) $user->id);

        return view('staff/my-tasks/index', [
            'assignments' => $assignments,
            'statusCounts' => $statusCounts,
            'currentStatus' => $status,
            'search' => $search,
            'unreadCount' => $unreadCount,
        ]);
    }

    /**
     * View task detail
     */
    public function view(int $requestId): string
    {
        $user = auth()->user();

        // Get request details
        $requestModel = new \App\Models\RepairRequestModel();
        $request = $requestModel->find($requestId);

        if ($request === null) {
            return redirect()->back()->with('error', 'Request not found');
        }

        // Get assignment and verify it belongs to this user
        $assignment = $this->assignmentModel->getCurrentAssignment($requestId);

        if ($assignment === null || (int) $assignment['assigned_to_user_id'] !== (int) $user->id) {
            return redirect()->back()->with('error', 'Access denied');
        }

        // Get task notes
        $notes = $this->noteModel->getNotesForRequest($requestId);

        // Get assignment history
        $historyModel = new \App\Models\AssignmentHistoryModel();
        $history = $historyModel->getHistoryForRequest($requestId);

        return view('staff/my-tasks/view', [
            'request' => $request,
            'assignment' => $assignment,
            'notes' => $notes,
            'history' => $history,
        ]);
    }

    /**
     * Update task status
     */
    public function updateStatus(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Validation
        $rules = [
            'request_id' => 'required|integer',
            'status' => 'required|in_list[in_progress,completed,cancelled]',
            'notes' => 'required|min_length[10]|max_length[1000]',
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
        $newStatus = $data['status'];
        $notes = $data['notes'];

        // Verify this task is assigned to the user
        $assignment = $this->assignmentModel->getCurrentAssignment($requestId);

        if ($assignment === null || (int) $assignment['assigned_to_user_id'] !== (int) $user->id) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Access denied: This task is not assigned to you',
            ])->setStatusCode(403);
        }

        // Update status
        $result = $this->taskService->updateTaskStatus($requestId, (int) $user->id, $newStatus, $notes);

        $statusCode = $result['success'] ? 200 : 400;

        return $this->response->setJSON($result)->setStatusCode($statusCode);
    }

    /**
     * Add a general note to a task
     */
    public function addNote(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Validation
        $rules = [
            'request_id' => 'required|integer',
            'note' => 'required|min_length[1]|max_length[1000]',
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
        $note = $data['note'];

        // Verify this task is assigned to the user
        $assignment = $this->assignmentModel->getCurrentAssignment($requestId);

        if ($assignment === null || (int) $assignment['assigned_to_user_id'] !== (int) $user->id) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Access denied',
            ])->setStatusCode(403);
        }

        // Add note
        $noteId = $this->noteModel->addGeneralNote($requestId, (int) $user->id, $note);

        if ($noteId === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to add note',
            ])->setStatusCode(500);
        }

        // Record in history
        $historyModel = new \App\Models\AssignmentHistoryModel();
        $historyModel->recordNoteAdded($requestId, (int) $user->id, $note);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Note added successfully',
            'note_id' => $noteId,
        ]);
    }

    /**
     * Edit a note (within 15 minutes)
     */
    public function editNote(int $noteId): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Validation
        $rules = [
            'note' => 'required|min_length[1]|max_length[1000]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $newNote = $data['note'];

        // Check if user can edit this note
        if (! $this->noteModel->canEditNote($noteId, (int) $user->id)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot edit note: Either you are not the author or 15 minutes have passed',
            ])->setStatusCode(403);
        }

        // Edit note
        $result = $this->noteModel->editNote($noteId, $newNote);

        return $this->response->setJSON([
            'success' => $result,
            'message' => $result ? 'Note updated successfully' : 'Failed to update note',
        ]);
    }

    /**
     * Get notifications for staff member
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
     * Mark notification as read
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
}
