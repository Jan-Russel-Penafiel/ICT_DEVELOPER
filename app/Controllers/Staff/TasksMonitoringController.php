<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\AssignmentDetails;
use App\Models\TaskAssignmentModel;
use App\Models\StaffProfileModel;

/**
 * TasksMonitoringController
 * Displays all tasks (in-progress, pending, assigned) for monitoring by ICT Director
 * Shows tasks for all staff members with filtering by staff
 */
final class TasksMonitoringController extends BaseController
{
    private TaskAssignmentModel $assignmentModel;
    private StaffProfileModel $profileModel;

    public function __construct()
    {
        $this->assignmentModel = new TaskAssignmentModel();
        $this->profileModel = new StaffProfileModel();
    }

    /**
     * Display tasks monitoring with filtering by staff, status, and date
     */
    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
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

        // Build query for tasks
        $builder = $this->assignmentModel
            ->withoutImportedReleases()
            ->select('task_assignments.*')
            ->where('task_assignments.assignment_stage', 'staff');

        // Load only tasks for the selected team.
        $staffIds = array_column($staffGroups[$roleFilter] ?? [], 'user_id');
        if (!empty($staffIds)) {
            $builder->whereIn('task_assignments.assigned_to_user_id', $staffIds);
        } else {
            $builder->where('1=0', null, false);
        }

        if ($yearFilter !== '') {
            [$start, $end] = TaskAssignmentModel::assignmentPeriod((int) $yearFilter, (int) $monthFilter);
            $builder->where('task_assignments.assigned_at >=', $start)
                ->where('task_assignments.assigned_at <', $end);
        }

        $assignments = $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        $details = (new AssignmentDetails())->forAssignments($assignments);

        // Enrich assignments with request details
        $allTasks = [];
        $activeTasks = [];
        $completedTasks = [];
        $tasksByStaff = [];
        
        foreach ($assignments as $assignment) {
            if (! isset($details[$assignment['id']])) {
                continue;
            }
            $taskData = $assignment;
            $isCompleted = false;
            
            if ($assignment['request_type'] === 'repair_request') {
                $repairRequest = $details[$assignment['id']] ?? null;
                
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
                $emailRequest = $details[$assignment['id']] ?? null;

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
                $idRequest = $details[$assignment['id']] ?? null;
                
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
