<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\TaskAssignmentModel;
use App\Models\RepairRequestModel;
use App\Models\InstitutionalEmailRequestModel;
use App\Models\IdRequestModel;
use App\Models\StaffProfileModel;

/**
 * TasksMonitoringController
 * Displays all tasks (in-progress, pending, assigned) for monitoring by ICT Director
 * Shows tasks for all staff members with filtering by staff
 */
final class TasksMonitoringController extends BaseController
{
    private TaskAssignmentModel $assignmentModel;
    private RepairRequestModel $repairModel;
    private InstitutionalEmailRequestModel $institutionalEmailModel;
    private IdRequestModel $idRequestModel;
    private StaffProfileModel $profileModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->repairModel = new RepairRequestModel();
        $this->institutionalEmailModel = new InstitutionalEmailRequestModel();
        $this->idRequestModel = new IdRequestModel();
        $this->profileModel = new StaffProfileModel();
    }

    /**
     * Display tasks monitoring with filtering by staff, status, and date
     */
    public function index(): string
    {
        $user = auth()->user();
        
        // Check if user is ICT Director
        if (!$user->inGroup('ict_director')) {
            return redirect()->to('staff')->with('error', 'Access denied. Only ICT Director can view this page.');
        }

        // Get selected team and staff from query params.
        $roleFilter = $this->request->getGet('role') ?? '';
        if (! in_array($roleFilter, ['chief_ict', 'chief_mis'], true)) {
            $roleFilter = '';
        }
        $staffFilter = $this->request->getGet('staff') ?? 'all'; // Can be 'all' or username
        $statusFilter = $this->request->getGet('status') ?? 'active';
        $monthFilter = $this->request->getGet('month') ?? '';
        $yearFilter = $this->request->getGet('year') ?? date('Y');

        // Match My Staff: include all active staff assigned to each chief.
        $staffGroups = [];
        foreach (['chief_ict', 'chief_mis'] as $supervisorRole) {
            $staffGroups[$supervisorRole] = $this->profileModel->getStaffBySupervisorRole($supervisorRole);
            usort($staffGroups[$supervisorRole], static function ($left, $right) {
                return strcasecmp($left['full_name'], $right['full_name']);
            });
        }
        $staffMembers = array_merge($staffGroups['chief_ict'], $staffGroups['chief_mis']);
        $teamCounts = [
            'chief_ict' => count($staffGroups['chief_ict']),
            'chief_mis' => count($staffGroups['chief_mis']),
        ];

        // Debug: log staff members available for the tabs.
        log_message('debug', 'Staff members available for task monitoring: ' . count($staffMembers));
        foreach ($staffMembers as $staff) {
            log_message('debug', 'Staff: ' . $staff['username'] . ' (ID: ' . $staff['user_id'] . ')');
        }

        // Build query for tasks
        $builder = $this->assignmentModel
            ->withoutImportedReleases()
            ->select('task_assignments.*')
            ->where('task_assignments.assignment_stage', 'staff')
            ->distinct();

        // Load only tasks for the selected team.
        $staffIds = array_column($staffGroups[$roleFilter] ?? [], 'user_id');
        if (!empty($staffIds)) {
            $builder->whereIn('task_assignments.assigned_to_user_id', $staffIds);
        } else {
            $builder->where('1=0', null, false);
        }

        // Apply date filters
        if ($monthFilter && $yearFilter) {
            $startDate = date('Y-m-01', strtotime("{$yearFilter}-{$monthFilter}-01"));
            $endDate = date('Y-m-t', strtotime("{$yearFilter}-{$monthFilter}-01"));
            $builder->where('DATE(task_assignments.assigned_at) >=', $startDate);
            $builder->where('DATE(task_assignments.assigned_at) <=', $endDate);
        } elseif ($yearFilter) {
            $builder->where('YEAR(task_assignments.assigned_at)', $yearFilter);
        }

        $assignments = $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        // Enrich assignments with request details
        $allTasks = [];
        $activeTasks = [];
        $completedTasks = [];
        $tasksByStaff = [];
        
        foreach ($assignments as $assignment) {
            $taskData = $assignment;
            $isCompleted = false;
            
            if ($assignment['request_type'] === 'repair_request') {
                $repairRequest = $this->repairModel
                    ->select('repair_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles, assigned_to.username as assigned_to_username, COALESCE(NULLIF(assigned_to.full_name, \'\'), assigned_to.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_to.id) as assigned_to_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->join('users assigned_to', 'assigned_to.id = ' . (int) ($assignment['assigned_to_user_id'] ?? 0), 'left')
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
                    $taskData['assigned_by_full_name'] = $repairRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $repairRequest['assigned_by_roles'];
                    $taskData['assigned_to_username'] = $repairRequest['assigned_to_username'];
                    $taskData['assigned_to_full_name'] = $repairRequest['assigned_to_full_name'];
                    $taskData['assigned_to_roles'] = $repairRequest['assigned_to_roles'];
                    $taskData['updated_at'] = $repairRequest['updated_at'];
                    
                    // Check if completed
                    if (in_array(strtolower($repairRequest['status']), ['completed', 'rejected'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    } else {
                        $activeTasks[] = $taskData;
                    }
                    
                    $allTasks[] = $taskData;
                }
            } elseif ($assignment['request_type'] === 'institutional_email_request') {
                $emailRequest = $this->institutionalEmailModel
                    ->select('institutional_email_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles, assigned_to.username as assigned_to_username, COALESCE(NULLIF(assigned_to.full_name, \'\'), assigned_to.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_to.id) as assigned_to_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->join('users assigned_to', 'assigned_to.id = ' . (int) ($assignment['assigned_to_user_id'] ?? 0), 'left')
                    ->find($assignment['request_id']);

                if ($emailRequest) {
                    $taskData['request_no'] = $emailRequest['request_no'];
                    $taskData['client_name'] = $emailRequest['client_name'];
                    $taskData['contact_number'] = $emailRequest['contact_number'];
                    $taskData['office'] = $emailRequest['office'];
                    $taskData['institutional_email'] = $emailRequest['institutional_email'];
                    $taskData['service_description'] = $emailRequest['service_description'];
                    $taskData['status'] = $emailRequest['status'];
                    $taskData['is_priority'] = $emailRequest['is_priority'];
                    $taskData['assigned_by_username'] = $emailRequest['assigned_by_username'];
                    $taskData['assigned_by_full_name'] = $emailRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $emailRequest['assigned_by_roles'];
                    $taskData['assigned_to_username'] = $emailRequest['assigned_to_username'];
                    $taskData['assigned_to_full_name'] = $emailRequest['assigned_to_full_name'];
                    $taskData['assigned_to_roles'] = $emailRequest['assigned_to_roles'];
                    $taskData['updated_at'] = $emailRequest['updated_at'];

                    if (in_array(strtolower($emailRequest['status']), ['completed', 'rejected'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    } else {
                        $activeTasks[] = $taskData;
                    }

                    $allTasks[] = $taskData;
                }
            } elseif ($assignment['request_type'] === 'id_request' || $assignment['request_type'] === 'replacement') {
                $idRequest = $this->idRequestModel
                    ->select('id_requests.*, students.student_no, students.first_name, students.last_name, students.campus_id, campuses.name as campus, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles, assigned_to.username as assigned_to_username, COALESCE(NULLIF(assigned_to.full_name, \'\'), assigned_to.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_to.id) as assigned_to_roles')
                    ->join('students', 'students.id = id_requests.student_id')
                    ->join('campuses', 'campuses.id = students.campus_id')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->join('users assigned_to', 'assigned_to.id = ' . (int) ($assignment['assigned_to_user_id'] ?? 0), 'left')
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
                    $taskData['assigned_by_full_name'] = $idRequest['assigned_by_full_name'];
                    $taskData['assigned_by_roles'] = $idRequest['assigned_by_roles'];
                    $taskData['assigned_to_username'] = $idRequest['assigned_to_username'];
                    $taskData['assigned_to_full_name'] = $idRequest['assigned_to_full_name'];
                    $taskData['assigned_to_roles'] = $idRequest['assigned_to_roles'];
                    $taskData['updated_at'] = $idRequest['updated_at'];
                    
                    // Check if completed
                    if (in_array(strtolower($idRequest['status']), ['released', 'rejected', 'cancelled'], true)) {
                        $isCompleted = true;
                        $completedTasks[] = $taskData;
                    } else {
                        $activeTasks[] = $taskData;
                    }
                    
                    $allTasks[] = $taskData;
                }
            }

            // Group by staff member
            $staffUserId = $taskData['assigned_to_user_id'];
            if (!isset($tasksByStaff[$staffUserId])) {
                $tasksByStaff[$staffUserId] = [
                    'active' => 0,
                    'completed' => 0,
                    'total' => 0,
                ];
            }
            
            if ($isCompleted) {
                $tasksByStaff[$staffUserId]['completed']++;
            } else {
                $tasksByStaff[$staffUserId]['active']++;
            }
            $tasksByStaff[$staffUserId]['total']++;
        }

        // Count tasks by staff
        $staffCounts = [];
        $countType = $statusFilter === 'completed'
            ? 'completed'
            : ($statusFilter === 'active' ? 'active' : 'total');
        foreach ($staffMembers as $staff) {
            $staffCounts[$staff['user_id']] = $tasksByStaff[$staff['user_id']][$countType] ?? 0;
        }

        // Get available years for filter
        $availableYears = [];
        $currentYear = (int) date('Y');
        for ($i = 0; $i < 5; $i++) {
            $availableYears[] = $currentYear - $i;
        }

        // Determine which tasks to display based on status filter
        if ($statusFilter === 'completed') {
            $displayTasks = $completedTasks;
        } elseif ($statusFilter === 'active') {
            $displayTasks = $activeTasks;
        } else {
            $displayTasks = $allTasks;
        }

        $teamStaffIds = array_map('intval', array_column($staffGroups[$roleFilter] ?? [], 'user_id'));
        $displayTasks = $roleFilter === ''
            ? []
            : array_values(array_filter($displayTasks, static function ($task) use ($teamStaffIds) {
                return in_array((int) $task['assigned_to_user_id'], $teamStaffIds, true);
            }));
        $totalDisplayCount = count($displayTasks);
        if ($roleFilter !== '' && $staffFilter !== 'all') {
            $selectedStaff = array_values(array_filter($staffGroups[$roleFilter], static function ($staff) use ($staffFilter) {
                return $staff['username'] === $staffFilter;
            }));
            $selectedUserId = $selectedStaff[0]['user_id'] ?? null;
            $displayTasks = $selectedUserId === null
                ? []
                : array_values(array_filter($displayTasks, static function ($task) use ($selectedUserId) {
                    return (int) $task['assigned_to_user_id'] === (int) $selectedUserId;
                }));
        }

        return view('staff/tasks_monitoring', [
            'title' => 'Tasks Monitoring',
            'staffMembers' => $staffMembers,
            'staffGroups' => $staffGroups,
            'teamCounts' => $teamCounts,
            'tasks' => $displayTasks,
            'staffCounts' => $staffCounts,
            'tasksByStaff' => $tasksByStaff,
            'roleFilter' => $roleFilter,
            'staffFilter' => $staffFilter,
            'statusFilter' => $statusFilter,
            'monthFilter' => $monthFilter,
            'yearFilter' => $yearFilter,
            'availableYears' => $availableYears,
            'totalCount' => $totalDisplayCount,
            'activeCount' => count($activeTasks),
            'completedCount' => count($completedTasks),
        ]);
    }
}
