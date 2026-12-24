<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\CompletedIdRecordModel;
use App\Models\IdRequestModel;
use App\Models\RequestTypeModel;
use App\Models\TaskAssignmentModel;
use App\Services\RequestTabs;
use App\Services\CompletedIdImport;
use App\Services\IdTaskDetails;
use App\Models\RepairRequestModel;
use App\Models\InstitutionalEmailRequestModel;
use App\Models\StaffProfileModel;
use App\Models\AssignmentHistoryModel;
use App\Models\NotificationModel;
use App\Services\RequestStatusEmailNotifier;
use CodeIgniter\Database\RawSql;

/**
 * MyTaskController
 * Handles staff member's assigned tasks and task routing/passing functionality
 */
final class MyTaskController extends BaseController
{
    private TaskAssignmentModel $assignmentModel;
    private RepairRequestModel $repairModel;
    private InstitutionalEmailRequestModel $institutionalEmailModel;
    private StaffProfileModel $profileModel;
    private AssignmentHistoryModel $historyModel;
    private NotificationModel $notificationModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->repairModel = new RepairRequestModel();
        $this->institutionalEmailModel = new InstitutionalEmailRequestModel();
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
        if ($user->inGroup('ict_director')) {
            return redirect()->to(site_url('staff/tasks-monitoring'));
        }

        if ($user->inGroup('superstaff')) {
            return redirect()->to(site_url('staff/ids'));
        }

        if ($user->inGroup('triads')) {
            return redirect()->to(site_url('staff/triads/requests'));
        }

        $userId = (int) $user->id;
        $isChiefRole = $user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson');
        $isDepartmentChief = $user->inGroup('chief_ict', 'chief_mis');
        $canViewSupervisorTasks = $isChiefRole;
        $canViewVisibleRequests = ! $user->inGroup('superstaff');

        // Get filter from query params
        $pageView = $this->request->getGet('view') === 'visible' ? 'visible' : 'tasks';
        if (! $canViewVisibleRequests && $pageView === 'visible') {
            return redirect()->to(site_url('staff/my-task'));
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

        // Note: Date filtering is now handled client-side in JavaScript for better UX
        // Server-side filtering removed to allow instant filtering without page reload

        $assignments = $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();
        $assignedIds = (new IdRequestModel())->forAssignments($assignments, $userId);
        $campusId = staff_campus_id();

        // Enrich assignments with request details
        $tasks = [];
        $completedTasks = [];
        
        foreach ($assignments as $assignment) {
            $taskData = $assignment;
            $isCompleted = false;
            
            if ($assignment['request_type'] === 'repair_request') {
                $repairRequest = $this->repairModel
                    ->select('repair_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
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
                    $taskData['request_type_id'] = $repairRequest['request_type_id'] ?? null;
                    $taskData['service_type_others_specify'] = $repairRequest['service_type_others_specify'] ?? null;
                    $taskData['assigned_by_username'] = $repairRequest['assigned_by_username'];
                    $taskData['assigned_by_full_name'] = $repairRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $repairRequest['assigned_by_roles'];
                    
                    // Check if completed
                    if (in_array(strtolower($repairRequest['status']), ['completed', 'rejected'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    }
                    
                    $tasks[] = $taskData;
                }
            } elseif ($assignment['request_type'] === 'institutional_email_request') {
                $emailRequest = $this->institutionalEmailModel
                    ->select('institutional_email_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->find($assignment['request_id']);

                if ($emailRequest) {
                    $taskData['request_no'] = $emailRequest['request_no'];
                    $taskData['client_name'] = $emailRequest['client_name'];
                    $taskData['contact_number'] = $emailRequest['contact_number'];
                    $taskData['office'] = $emailRequest['office'];
                    $taskData['service_description'] = $emailRequest['service_description'];
                    $taskData['institutional_email'] = $emailRequest['institutional_email'];
                    $taskData['status'] = $emailRequest['status'];
                    $taskData['is_priority'] = $emailRequest['is_priority'];
                    $taskData['assigned_by_username'] = $emailRequest['assigned_by_username'];
                    $taskData['assigned_by_full_name'] = $emailRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $emailRequest['assigned_by_roles'];

                    if (in_array(strtolower($emailRequest['status']), ['completed', 'rejected'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    }

                    $tasks[] = $taskData;
                }
            } elseif ($assignment['request_type'] === 'id_request' || $assignment['request_type'] === 'replacement') {
                $idRequest = $assignedIds[$assignment['id']] ?? null;
                
                if ($idRequest) {
                    $taskData['imported'] = IdRequestModel::isImportedRelease($assignment, $idRequest);
                    if ($campusId !== null && (int) $idRequest['campus_id'] !== $campusId) {
                        continue;
                    }
                    if ($taskData['imported']) {
                        $taskData['history_key'] = 'legacy-' . $assignment['request_id'];
                    }
                    $taskData['request_no'] = $idRequest['reference_no'];
                    $taskData['client_name'] = $idRequest['last_name'] . ', ' . $idRequest['first_name'];
                    $taskData['contact_number'] = $idRequest['student_no'];
                    $taskData['office'] = $idRequest['campus'];
                    $taskData['status'] = $idRequest['status'];
                    $taskData['is_priority'] = 0;
                    $taskData['id_type'] = $idRequest['type'];
                    $taskData['released_at'] = $idRequest['released_at'] ?? null;
                    $taskData['or_number'] = $idRequest['or_number'] ?? '';
                    $taskData['assigned_by_username'] = $idRequest['assigned_by_username'];
                    $taskData['assigned_by_full_name'] = $idRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $idRequest['assigned_by_roles'];
                    
                    // Check if completed (Released or Rejected for ID requests)
                    if (in_array(strtolower($idRequest['status']), ['released', 'rejected', 'cancelled'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    }
                    
                    if (! $taskData['imported']) {
                        $tasks[] = $taskData;
                    }
                }
            } elseif ($assignment['request_type'] === 'reset') {
                $resetRequest = (new \App\Models\ResetRequestModel())
                    ->select('reset_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->find($assignment['request_id']);

                if ($resetRequest) {
                    $taskData['request_no'] = $resetRequest['ref_no'];
                    $taskData['client_name'] = $resetRequest['requester_name'];
                    $taskData['contact_number'] = $resetRequest['student_no'];
                    $taskData['office'] = $resetRequest['channel'];
                    $taskData['status'] = $resetRequest['status'];
                    $taskData['assigned_by_username'] = $resetRequest['assigned_by_username'];
                    $taskData['assigned_by_full_name'] = $resetRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $resetRequest['assigned_by_roles'];

                    if (in_array(strtolower($resetRequest['status']), ['closed', 'rejected'], true)) {
                        $completedTasks[] = $taskData;
                    }

                    $tasks[] = $taskData;
                }
            }
        }

        // Only offer active peers who report to the same supervisor.
        $staffProfile = $this->profileModel->where('user_id', $userId)->first();
        $availableStaff = [];
        $supervisorUserId = (int) ($staffProfile['supervisor_user_id'] ?? 0);
        if ($supervisorUserId > 0) {
            $availableStaff = array_values(array_filter(
                $this->profileModel->getStaffBySupervisor($supervisorUserId),
                static fn (array $staff): bool => (int) $staff['user_id'] !== $userId
            ));
        }

        // The visible queue contains low-risk requests for every staff role.
        $visibleRequests = $pageView === 'visible'
            ? $this->getVisibleRequests($this->visibleRiskLevel())
            : [];
        $visible = $pageView === 'visible';
        $labels = [
            'all' => $visible ? 'All Requests' : 'All Tasks',
            'repair_request' => 'ICT Service Requests',
            'institutional_email_request' => 'Institutional Email Repairs',
            'id_request' => 'ID Queue',
            'replacement' => 'Lost-ID Replacements',
            'reset' => 'Password Resets',
        ] + (new RequestTypeModel())->customTabs();
        $filter = $this->request->getGet($visible ? 'visible_type' : 'type');
        if (! $visible) {
            $history = new CompletedIdRecordModel();
            $tasks = array_merge($tasks, $history->readyForUser($userId, $campusId, $tasks));
        }
        $tabs = RequestTabs::filter($visible ? $visibleRequests : $tasks, $labels, $filter);
        if (! $visible) {
            $completedTasks = array_merge($completedTasks, $history->requestPrints($userId, $campusId, $completedTasks));
            $labels['completed'] = 'Completed Tasks';
            if ($filter === 'completed') {
                $completedTasks = array_merge($completedTasks, $history->forUser($userId, $campusId));
                $tabs['selected'] = 'completed';
                $tabs['records'] = $completedTasks;
            }
            $tabs['counts']['completed'] = count($completedTasks)
                + ($filter === 'completed' ? 0 : $history->countForUser($userId, $campusId));
        }

        $showCompletedIds = ! $visible && $tabs['selected'] === 'completed';
        $showImport = $showCompletedIds && $user->inGroup(...CompletedIdImport::GROUPS);

        return view('staff/my_task', [
            'completedIds' => $showCompletedIds ? array_filter(
                $completedTasks,
                static fn (array $task): bool => $task['request_type'] === 'id_request'
            ) : [],
            'importWindows' => $showImport ? (new CompletedIdImport())->windows($campusId) : null,
            'title' => 'My Tasks',
            'pageView' => $pageView,
            'canViewVisibleRequests' => $canViewVisibleRequests,
            'canAssignVisibleRequests' => $isDepartmentChief,
            'tasks' => $visible ? [] : $tabs['records'],
            'filterTabs' => $labels,
            'typeCounts' => $tabs['counts'],
            'requestTypeFilter' => $tabs['selected'],
            'dateFilter' => $dateFilter,
            'availableStaff' => $availableStaff,
            'unassignedRequests' => $visible ? $tabs['records'] : [],
        ]);
    }

    public function idDetails(string $source, int $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->response->noCache();
        $details = (new IdTaskDetails())->forCurrentUser($source, $id);
        if (! $details) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'ID task unavailable.']);
        }

        return $this->response->setJSON($details);
    }

    /**
     * Fetch requests matching the risk level allowed for the current role.
     */
    private function getVisibleRequests(string $riskLevel): array
    {
        $db = db_connect();
        $visible = [];
        $typeLabels = [
            'repair_request' => 'ICT Service Request',
            'institutional_email_request' => 'Institutional Email Repair',
            'id_request' => 'ID Request',
            'replacement' => 'ID Replacement',
            'reset' => 'Password Reset',
        ];
        $currentUser = auth()->user();

        $normalize = function (array $row, string $requestType, ?array $assignment = null) use ($typeLabels, $currentUser): array {
            $assignedTo = null;
            $assignedToFullName = null;
            $assignedToRoles = null;
            if ($assignment) {
                $assignedTo = $assignment['assigned_to_username'] ?? null;
                $assignedToFullName = $assignment['assigned_to_full_name'] ?? null;
                $assignedToRoles = $assignment['assigned_to_roles'] ?? null;
            }
            return [
                'request_id' => (int) $row['id'],
                'request_type_id' => $row['request_type_id'] ?? null,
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
                'assigned_to_full_name' => $assignedToFullName,
                'assigned_to_roles' => $assignedToRoles,
                'is_assigned' => $assignment !== null,
                'can_take' => $assignment === null
                    && $currentUser !== null
                    && $this->canAccessRequestQueue($currentUser)
                    && ! $currentUser->inGroup('chief_ict', 'chief_mis', 'superstaff'),
                'can_assign' => $assignment === null
                    && $currentUser !== null
                    && $currentUser->inGroup('chief_ict', 'chief_mis'),
            ];
        };

        $campusScopeId = staff_campus_id();

        // --- ID requests & Lost-ID replacements ---
        if ($currentUser !== null && $this->canAccessRequestQueue($currentUser)) {
            $idBuilder = $db->table('id_requests ir')
                ->select('ir.id, ir.reference_no, ir.type, ir.status, ir.risk_level, ir.created_at,
                          s.student_no, s.first_name, s.last_name, c.name as campus,
                          ta.assigned_to_user_id, u.username as assigned_to_username,
                          COALESCE(NULLIF(u.full_name, \'\'), u.username) as assigned_to_full_name,
                          (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = u.id) as assigned_to_roles')
                ->join('students s', 's.id = ir.student_id')
                ->join('campuses c', 'c.id = s.campus_id')
                ->join('task_assignments ta', new RawSql('ta.request_id = ir.id AND ta.request_type IN ("id_request", "replacement") AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
                ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
                ->where('ir.deleted_at', null)
                ->where('ir.risk_level', $riskLevel)
                ->where('ta.assigned_to_user_id', null);

            if ($campusScopeId !== null) {
                $idBuilder->where('s.campus_id', $campusScopeId);
            }

            $idRows = $idBuilder->orderBy('ir.created_at', 'DESC')->get()->getResultArray();

            foreach ($idRows as $row) {
                $assignment = $row['assigned_to_user_id'] ? [
                    'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                    'assigned_to_username' => $row['assigned_to_username'],
                    'assigned_to_full_name' => $row['assigned_to_full_name'],
                    'assigned_to_roles' => $row['assigned_to_roles'],
                ] : null;
                $visible[] = $normalize($row,
                    $row['type'] === 'replacement' ? 'replacement' : 'id_request',
                    $assignment);
            }
        }

        // --- Repair / ICT Service Requests ---
        if ($currentUser !== null && $this->canAccessRequestQueue($currentUser)) {
            $repairBuilder = $db->table('repair_requests rr')
                ->select('rr.id, rr.request_no, rr.request_type_id, rr.service_type_others_specify, rr.client_name, rr.contact_number, rr.office, rr.status, rr.risk_level, rr.created_at,
                          ta.assigned_to_user_id, u.username as assigned_to_username,
                          COALESCE(NULLIF(u.full_name, \'\'), u.username) as assigned_to_full_name,
                          (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = u.id) as assigned_to_roles')
                ->join('task_assignments ta', new RawSql('ta.request_id = rr.id AND ta.request_type = "repair_request" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
                ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
                ->where('rr.deleted_at', null)
                ->where('rr.risk_level', $riskLevel)
                ->where('ta.assigned_to_user_id', null);

            $repairRows = $repairBuilder->orderBy('rr.created_at', 'DESC')->get()->getResultArray();

            foreach ($repairRows as $row) {
                $assignment = $row['assigned_to_user_id'] ? [
                    'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                    'assigned_to_username' => $row['assigned_to_username'],
                    'assigned_to_full_name' => $row['assigned_to_full_name'],
                    'assigned_to_roles' => $row['assigned_to_roles'],
                ] : null;
                if (! empty($row['request_type_id'])) {
                    $row['type_label'] = $row['service_type_others_specify'];
                }
                $visible[] = $normalize($row, 'repair_request', $assignment);
            }
        }

        // --- Institutional email repair requests ---
        if ($currentUser !== null && $this->canAccessRequestQueue($currentUser)) {
            $emailBuilder = $db->table('institutional_email_requests ier')
                ->select('ier.id, ier.request_no, ier.client_name, ier.contact_number, ier.office, ier.institutional_email,
                          ier.status, ier.risk_level, ier.created_at, ta.assigned_to_user_id, u.username as assigned_to_username,
                          COALESCE(NULLIF(u.full_name, \'\'), u.username) as assigned_to_full_name,
                          (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = u.id) as assigned_to_roles')
                ->join('task_assignments ta', new RawSql('ta.request_id = ier.id AND ta.request_type = "institutional_email_request" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
                ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
                ->where('ier.deleted_at', null)
                ->where('ier.risk_level', $riskLevel)
                ->where('ta.assigned_to_user_id', null);

            $emailRows = $emailBuilder->orderBy('ier.created_at', 'DESC')->get()->getResultArray();

            foreach ($emailRows as $row) {
                $assignment = $row['assigned_to_user_id'] ? [
                    'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                    'assigned_to_username' => $row['assigned_to_username'],
                    'assigned_to_full_name' => $row['assigned_to_full_name'],
                    'assigned_to_roles' => $row['assigned_to_roles'],
                ] : null;
                $visible[] = $normalize($row, 'institutional_email_request', $assignment);
            }
        }

        // --- Password reset tickets ---
        if ($currentUser !== null && $this->canAccessRequestQueue($currentUser)) {
            $resetBuilder = $db->table('reset_requests rr')
                ->select('rr.id, rr.ref_no, rr.requester_name, rr.student_no, rr.channel, rr.status, rr.risk_level, rr.created_at,
                          ta.assigned_to_user_id, u.username as assigned_to_username,
                          COALESCE(NULLIF(u.full_name, \'\'), u.username) as assigned_to_full_name,
                          (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = u.id) as assigned_to_roles')
                ->join('task_assignments ta', new RawSql('ta.request_id = rr.id AND ta.request_type = "reset" AND ta.assignment_stage = "staff" AND ta.deleted_at IS NULL'), 'left')
                ->join('users u', 'u.id = ta.assigned_to_user_id', 'left')
                ->where('rr.deleted_at', null)
                ->where('rr.risk_level', $riskLevel)
                ->where('ta.assigned_to_user_id', null);

            $resetRows = $resetBuilder->orderBy('rr.created_at', 'DESC')->get()->getResultArray();

            foreach ($resetRows as $row) {
                $assignment = $row['assigned_to_user_id'] ? [
                    'assigned_to_user_id' => (int) $row['assigned_to_user_id'],
                    'assigned_to_username' => $row['assigned_to_username'],
                    'assigned_to_full_name' => $row['assigned_to_full_name'],
                    'assigned_to_roles' => $row['assigned_to_roles'],
                ] : null;
                $visible[] = $normalize($row, 'reset', $assignment);
            }
        }

        usort($visible, function (array $a, array $b): int {
            $aTime = strtotime((string) ($a['created_at'] ?? ''));
            $bTime = strtotime((string) ($b['created_at'] ?? ''));
            return $bTime <=> $aTime;
        });

        return $visible;
    }

    private function visibleRiskLevel(): string
    {
        return 'low';
    }

    private function canAccessRequestQueue(\CodeIgniter\Shield\Entities\User $user): bool
    {
        return $user->inGroup('ict_director', 'triads', 'superstaff', 'chief_ict', 'chief_mis', 'ict', 'it_officer', 'information_system_analyst', 'technical_staff_ict', 'staff', 'id_staff');
    }

    /**
     * Allow a staff member to take (claim) an unassigned request.
     */
    public function takeTask(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->submittedData();

        $rules = [
            'request_id' => 'required|is_natural_no_zero',
            'request_type' => 'required|in_list[id_request,replacement,repair_request,institutional_email_request,reset]',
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

        if ($user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Only staff members can take requests.',
            ])->setStatusCode(403);
        }

        if (! $this->canAccessRequestQueue($user)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Your role is not authorized to take this request type.',
            ])->setStatusCode(403);
        }

        $tableByType = [
            'id_request'                  => 'id_requests',
            'replacement'                 => 'id_requests',
            'repair_request'              => 'repair_requests',
            'institutional_email_request' => 'institutional_email_requests',
            'reset'                       => 'reset_requests',
        ];
        $targetTable = $tableByType[$requestType] ?? null;
        if ($targetTable === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unsupported request type.',
            ])->setStatusCode(400);
        }

        $db = db_connect();
        $db->transBegin();

        try {
            // Lock the request row inside the transaction to prevent TOCTOU double-claiming
            if (strtolower($db->DBDriver) === 'mysqli') {
                $request = $db->query("SELECT * FROM `{$targetTable}` WHERE id = ? AND deleted_at IS NULL FOR UPDATE", [$requestId])->getRowArray();
            } else {
                $request = $db->table($targetTable)->where('id', $requestId)->where('deleted_at', null)->get()->getRowArray();
            }

            if ($request === null) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Request not found.',
                ])->setStatusCode(404);
            }

            if (in_array($requestType, ['id_request', 'replacement'], true)) {
                $campusScopeId = staff_campus_id();
                if ($campusScopeId !== null) {
                    $studentRow = $db->table('students')->select('campus_id')->where('id', (int) ($request['student_id'] ?? 0))->get()->getRowArray();
                    if ((int) ($studentRow['campus_id'] ?? 0) !== $campusScopeId) {
                        $db->transRollback();
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'You can only claim ID requests belonging to your assigned campus.',
                        ])->setStatusCode(403);
                    }
                }
            }

            if (strtolower((string) ($request['risk_level'] ?? '')) !== $this->visibleRiskLevel()) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This request is not available for your role.',
                ])->setStatusCode(403);
            }

            $existing = $this->assignmentModel->getCurrentAssignment($requestId, $requestType, 'staff');
            if ($existing !== null) {
                $db->transRollback();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'This request has already been assigned to a staff member.',
                ])->setStatusCode(409);
            }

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
                throw new \RuntimeException('Failed to take request.');
            }

            if ($requestType === 'repair_request') {
                $updated = $this->repairModel->update($requestId, [
                    'status' => 'received',
                    'received_by_staff_id' => $userId,
                    'received_at' => date('Y-m-d H:i:s'),
                ]);
                if (! $updated) {
                    throw new \RuntimeException('Failed to update request status.');
                }
            } elseif ($requestType === 'institutional_email_request') {
                $updated = $this->institutionalEmailModel->update($requestId, [
                    'status' => 'received',
                    'received_by_staff_id' => $userId,
                    'received_at' => date('Y-m-d H:i:s'),
                ]);
                if (! $updated) {
                    throw new \RuntimeException('Failed to update institutional email request status.');
                }
            }

            $this->historyModel->recordAssignment($requestId, $userId, $userId, 'Self-assigned from unassigned queue.', $requestType);

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('Failed to take request.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'takeTask failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to take request. Please refresh and try again.',
            ])->setStatusCode(500);
        }

        if (
            in_array($requestType, ['repair_request', 'institutional_email_request'], true)
            && (string) ($request['status'] ?? '') !== 'received'
        ) {
            (new RequestStatusEmailNotifier())->notify(
                $requestType,
                $request,
                (string) $request['status'],
                'received'
            );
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
        $data = $this->submittedData();

        $rules = [
            'task_assignment_id' => 'required|is_natural_no_zero',
            'route_to_user_id' => 'required|is_natural_no_zero',
            'routing_notes' => 'required|max_length[1000]',
            'request_id' => 'required|is_natural_no_zero',
            'request_type' => 'required|in_list[repair_request,institutional_email_request,id_request,replacement,reset]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $userId = (int) $user->id;
        $taskAssignmentId = (int) $data['task_assignment_id'];
        $routeToUserId = (int) $data['route_to_user_id'];
        $routingNotes = trim((string) $data['routing_notes']);
        $requestId = (int) $data['request_id'];
        $requestType = $data['request_type'];

        if ($routingNotes === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Routing notes are required.',
            ])->setStatusCode(400);
        }

        if ($routeToUserId === $userId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose a different staff member to reroute this task.',
            ])->setStatusCode(400);
        }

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

        $request = match ($requestType) {
            'repair_request' => $this->repairModel->find($requestId),
            'institutional_email_request' => $this->institutionalEmailModel->find($requestId),
            'id_request', 'replacement' => (new \App\Models\IdRequestModel())->find($requestId),
            'reset' => (new \App\Models\ResetRequestModel())->find($requestId),
        };

        if ($request === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Task not found.',
            ])->setStatusCode(404);
        }

        if (\in_array(strtolower(trim((string) $request['status'])), [
            'completed',
            'closed',
            'rejected',
            'released',
            'cancelled',
        ], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Completed or closed tasks cannot be rerouted.',
            ])->setStatusCode(409);
        }

        $currentStaffProfile = $this->profileModel->where('user_id', $userId)->first();
        $supervisorUserId = (int) ($currentStaffProfile['supervisor_user_id'] ?? 0);

        if (! $currentStaffProfile || $supervisorUserId < 1) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You need an assigned supervisor before you can reroute tasks.',
            ])->setStatusCode(403);
        }

        $targetStaff = db_connect()->table('staff_profiles')
            ->select('staff_profiles.user_id')
            ->join('users', 'users.id = staff_profiles.user_id')
            ->where('staff_profiles.user_id', $routeToUserId)
            ->where('staff_profiles.supervisor_user_id', $supervisorUserId)
            ->where('staff_profiles.deleted_at', null)
            ->where('users.active', 1)
            ->where('users.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $targetStaff) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose an active staff member under your supervisor.',
            ])->setStatusCode(404);
        }

        $db = $this->assignmentModel->db;
        if (! $db->transBegin()) {
            log_message('error', 'Task routing could not start a database transaction.');

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to reroute the task. Please try again.',
            ])->setStatusCode(500);
        }

        try {
            // Atomically retire the current assignment so concurrent reroutes cannot both succeed.
            $now = date('Y-m-d H:i:s');
            $db->table('task_assignments')
                ->where('id', $taskAssignmentId)
                ->where('request_id', $requestId)
                ->where('request_type', $requestType)
                ->where('assignment_stage', 'staff')
                ->where('assigned_to_user_id', $userId)
                ->where('deleted_at', null)
                ->update(['deleted_at' => $now, 'updated_at' => $now]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException('The task assignment is no longer active.');
            }

            $newAssignmentData = [
                'request_id' => $requestId,
                'request_type' => $requestType,
                'assignment_stage' => 'staff',
                'assigned_to_user_id' => $routeToUserId,
                'assigned_by_user_id' => $userId,
                'assignment_notes' => $routingNotes,
                'assigned_at' => $now,
            ];

            $newAssignmentId = $this->assignmentModel->insert($newAssignmentData);

            if (!$newAssignmentId) {
                throw new \RuntimeException('Failed to create the new task assignment.');
            }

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
                'created_at' => $now,
            ];

            if ($this->historyModel->insert($historyData) === false) {
                throw new \RuntimeException('Failed to record the task routing history.');
            }

            $targetUser = model('UserModel')->find($routeToUserId);
            $requestNo = '#' . $requestId;
            $requestNo = $request['request_no']
                ?? $request['reference_no']
                ?? $request['ref_no']
                ?? $requestNo;
            $notificationData = [
                'request_no' => $requestNo,
                'from_user' => $user->username ?? 'a colleague',
                'notes' => $routingNotes,
            ];

            if ($this->notificationModel->createTaskRoutedNotification(
                $routeToUserId,
                $requestId,
                $notificationData,
                $requestType
            ) === false) {
                throw new \RuntimeException('Failed to notify the receiving staff member.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('The task routing transaction failed.');
            }

            if (! $db->transCommit()) {
                throw new \RuntimeException('The task routing transaction could not be committed.');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Task successfully rerouted to ' . ($targetUser->username ?? 'the selected staff member') . '.',
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Task routing failed: ' . $e->getMessage());

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to reroute the task. Please try again.',
            ])->setStatusCode(500);
        }
    }

    /**
     * Get routing history for a specific task
     */
    public function getRoutingHistory(int $requestId): \CodeIgniter\HTTP\ResponseInterface
    {
        $requestType = (string) ($this->request->getGet('request_type') ?? 'repair_request');
        if (! in_array($requestType, ['id_request', 'replacement', 'repair_request', 'institutional_email_request', 'reset'], true)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Unsupported request type.',
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $userId = (int) ($user?->id ?? 0);
        $isGlobalHistoryViewer = $user !== null && $user->inGroup('ict_director', 'triads');

        if (! $isGlobalHistoryViewer) {
            $db = db_connect();
            $participatedInAssignments = $db->table('task_assignments')
                ->where('request_id', $requestId)
                ->where('request_type', $requestType)
                ->groupStart()
                    ->where('assigned_to_user_id', $userId)
                    ->orWhere('assigned_by_user_id', $userId)
                ->groupEnd()
                ->countAllResults() > 0;

            $participatedInHistory = $participatedInAssignments || ($db->table('assignment_history')
                ->where('request_id', $requestId)
                ->where('request_type', $requestType)
                ->groupStart()
                    ->where('from_user_id', $userId)
                    ->orWhere('to_user_id', $userId)
                ->groupEnd()
                ->countAllResults() > 0);

            $supervisedStaffIds = [];
            if ($user !== null && $user->inGroup('chief_ict', 'chief_mis')) {
                $supervisedStaffIds = $this->profileModel->getUserIdsBySupervisor($userId);
            } elseif ($user !== null && $user->inGroup('superstaff')) {
                $supervisorIds = array_map(
                    'intval',
                    array_column(
                        $db->table('auth_groups_users')
                            ->select('user_id')
                            ->whereIn('group', ['chief_ict', 'chief_mis'])
                            ->get()
                            ->getResultArray(),
                        'user_id'
                    )
                );
                if ($supervisorIds !== []) {
                    $supervisedStaffIds = array_map(
                        'intval',
                        $this->profileModel->select('user_id')
                            ->whereIn('supervisor_user_id', $supervisorIds)
                            ->findColumn('user_id') ?: []
                    );
                }
            }

            $hasSupervisedAssignment = $supervisedStaffIds !== [] && $db->table('task_assignments')
                ->where('request_id', $requestId)
                ->where('request_type', $requestType)
                ->whereIn('assigned_to_user_id', $supervisedStaffIds)
                ->countAllResults() > 0;

            if (! $participatedInHistory && ! $hasSupervisedAssignment) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'You do not have permission to view routing history for this task.',
                ])->setStatusCode(403);
            }
        }

        $history = $this->historyModel
            ->select("assignment_history.*,
                      from_user.username as from_username,
                      COALESCE(NULLIF(from_user.full_name, ''), from_user.username) as from_full_name,
                      (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = from_user.id) as from_roles,
                      to_user.username as to_username,
                      COALESCE(NULLIF(to_user.full_name, ''), to_user.username) as to_full_name,
                      (SELECT GROUP_CONCAT(agu.group SEPARATOR ',') FROM auth_groups_users agu WHERE agu.user_id = to_user.id) as to_roles")
            ->join('users from_user', 'from_user.id = assignment_history.from_user_id', 'left')
            ->join('users to_user', 'to_user.id = assignment_history.to_user_id', 'left')
            ->where('assignment_history.request_id', $requestId)
            ->where('assignment_history.request_type', $requestType)
            ->where('assignment_history.event_type', 'task_routed')
            ->orderBy('assignment_history.created_at', 'ASC')
            ->findAll();

        foreach ($history as &$entry) {
            $entry['from_display_name'] = staff_account_label($entry, 'from_');
            $entry['to_display_name'] = staff_account_label($entry, 'to_');
        }
        unset($entry);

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
                ->select('repair_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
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
                    'custom_answers' => \App\Services\RequestFields::display($repairRequest['custom_answers'] ?? null),
                    'status' => $repairRequest['status'],
                    'is_priority' => (bool) $repairRequest['is_priority'],
                    'created_at' => $repairRequest['created_at'],
                    'service_types' => [
                        'network' => (bool) $repairRequest['service_type_network'],
                        'hardware' => (bool) $repairRequest['service_type_hardware'],
                        'software' => (bool) $repairRequest['service_type_software'],
                        'it_assistance' => (bool) $repairRequest['service_type_it_assistance'],
                        'others' => (bool) $repairRequest['service_type_others'],
                        'other_label' => $repairRequest['service_type_others_specify'] ?? null,
                    ],
                    'assigned_by' => ! empty($repairRequest['assigned_by_username'])
                        ? staff_account_label($repairRequest, 'assigned_by_')
                        : 'Unknown',
                ];
            }
        } elseif ($assignment['request_type'] === 'institutional_email_request') {
            $emailRequest = $this->institutionalEmailModel
                ->select('institutional_email_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
                ->join('users assigned_by', 'assigned_by.id = ' . $assignment['assigned_by_user_id'], 'left')
                ->find($assignment['request_id']);

            if ($emailRequest) {
                $requestDetails = [
                    'request_no' => $emailRequest['request_no'],
                    'type_label' => 'Institutional Email Repair',
                    'client_name' => $emailRequest['client_name'],
                    'contact_number' => $emailRequest['contact_number'],
                    'email' => $emailRequest['institutional_email'] ?: 'N/A',
                    'office' => $emailRequest['office'],
                    'service_description' => $emailRequest['service_description'],
                    'status' => $emailRequest['status'],
                    'is_priority' => (bool) $emailRequest['is_priority'],
                    'created_at' => $emailRequest['created_at'],
                    'assigned_by' => ! empty($emailRequest['assigned_by_username'])
                        ? staff_account_label($emailRequest, 'assigned_by_')
                        : 'Unknown',
                ];
            }
        } elseif ($assignment['request_type'] === 'id_request' || $assignment['request_type'] === 'replacement') {
            $idRequestModel = new \App\Models\IdRequestModel();
            $idRequest = $idRequestModel
                ->select('id_requests.*, students.student_no, students.first_name, students.last_name, 
                         students.middle_name, students.program_strand, students.year_level, students.section,
                         students.contact_no, students.email, students.campus_id, campuses.name as campus, 
                         assigned_by.username as assigned_by_username,
                         COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name,
                         (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles')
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
                    'assigned_by' => ! empty($idRequest['assigned_by_username'])
                        ? staff_account_label($idRequest, 'assigned_by_')
                        : 'Unknown',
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
