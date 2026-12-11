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
 * AccomplishedReportsController
 * Displays accomplished reports for ICT Director showing finished tasks by all staff
 */
final class AccomplishedReportsController extends BaseController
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
     * Display accomplished reports with filtering by staff, month, and year
     */
    public function index(): string
    {
        $user = auth()->user();
        
        // Check if user is ICT Director
        if (!$user->inGroup('ict_director')) {
            return redirect()->to('staff')->with('error', 'Access denied. Only ICT Director can view this page.');
        }

        // Get filters from query params
        $staffFilter = $this->request->getGet('staff') ?? 'all'; // Can be 'all' or username
        // Get all staff members who have completed tasks (from task_assignments table)
        // This ensures we only show tabs for staff who actually have accomplished tasks
        $db = \Config\Database::connect();
        $staffQuery = $db->query("
            SELECT DISTINCT u.id as user_id, u.username,
                COALESCE(NULLIF(u.full_name, ''), u.username) AS full_name,
                (SELECT GROUP_CONCAT(agu.group SEPARATOR ',')
                 FROM auth_groups_users agu WHERE agu.user_id = u.id) AS roles
            FROM task_assignments ta
            JOIN users u ON u.id = ta.assigned_to_user_id
            WHERE ta.assignment_stage = 'staff' AND ta.deleted_at IS NULL
            ORDER BY full_name ASC
        ");
        $staffMembers = $staffQuery->getResultArray();

        // Debug: log staff members count
        log_message('debug', 'Staff members with accomplished tasks found: ' . count($staffMembers));
        foreach ($staffMembers as $staff) {
            log_message('debug', 'Staff: ' . $staff['username'] . ' (ID: ' . $staff['user_id'] . ')');
        }

        // Build query for completed tasks
        $builder = $this->assignmentModel
            ->select('task_assignments.*')
            ->where('task_assignments.assignment_stage', 'staff')
            ->distinct();

        // Apply staff filter - now accepts username instead of user_id
        if ($staffFilter !== 'all') {
            // Find user_id by username
            $selectedStaff = array_filter($staffMembers, function($staff) use ($staffFilter) {
                return $staff['username'] === $staffFilter;
            });
            
            if (!empty($selectedStaff)) {
                $selectedStaff = reset($selectedStaff);
                $builder->where('task_assignments.assigned_to_user_id', (int) $selectedStaff['user_id']);
            } else {
                // Invalid username, show no results
                $builder->where('1=0', null, false);
            }
        } else {
            // Get all staff user IDs who have tasks
            $staffIds = array_column($staffMembers, 'user_id');
            if (!empty($staffIds)) {
                $builder->whereIn('task_assignments.assigned_to_user_id', $staffIds);
            }
        }

        $assignments = $builder->orderBy('task_assignments.assigned_at', 'DESC')->findAll();

        // Enrich assignments with request details and filter completed only
        $accomplishedTasks = [];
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
                    // Only include completed or rejected tasks
                    if (!in_array(strtolower($repairRequest['status']), ['completed', 'rejected'], true)) {
                        continue;
                    }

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
                    $taskData['completed_at'] = $repairRequest['updated_at'];
                    
                    $isCompleted = true;
                }
            } elseif ($assignment['request_type'] === 'institutional_email_request') {
                $emailRequest = $this->institutionalEmailModel
                    ->select('institutional_email_requests.*, assigned_by.username as assigned_by_username, COALESCE(NULLIF(assigned_by.full_name, \'\'), assigned_by.username) as assigned_by_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_by.id) as assigned_by_roles, assigned_to.username as assigned_to_username, COALESCE(NULLIF(assigned_to.full_name, \'\'), assigned_to.username) as assigned_to_full_name, (SELECT GROUP_CONCAT(agu.group SEPARATOR \',\') FROM auth_groups_users agu WHERE agu.user_id = assigned_to.id) as assigned_to_roles')
                    ->join('users assigned_by', 'assigned_by.id = ' . (int) ($assignment['assigned_by_user_id'] ?? 0), 'left')
                    ->join('users assigned_to', 'assigned_to.id = ' . (int) ($assignment['assigned_to_user_id'] ?? 0), 'left')
                    ->find($assignment['request_id']);

                if ($emailRequest) {
                    if (!in_array(strtolower($emailRequest['status']), ['completed', 'rejected'], true)) {
                        continue;
                    }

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
                    $taskData['completed_at'] = $emailRequest['updated_at'];
                    $isCompleted = true;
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
                    // Only include released, rejected, or cancelled tasks
                    if (!in_array(strtolower($idRequest['status']), ['released', 'rejected', 'cancelled'], true)) {
                        continue;
                    }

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
                    $taskData['completed_at'] = $idRequest['updated_at'];
                    
                    $isCompleted = true;
                }
            }

            if ($isCompleted) {
                $accomplishedTasks[] = $taskData;
                
                // Group by staff member
                $staffUserId = $taskData['assigned_to_user_id'];
                if (!isset($tasksByStaff[$staffUserId])) {
                    $tasksByStaff[$staffUserId] = [];
                }
                $tasksByStaff[$staffUserId][] = $taskData;
            }
        }

        // Count tasks by staff
        $staffCounts = [];
        foreach ($staffMembers as $staff) {
            $staffCounts[$staff['user_id']] = isset($tasksByStaff[$staff['user_id']]) 
                ? count($tasksByStaff[$staff['user_id']]) 
                : 0;
        }

        // Get tasks for currently selected staff/all
        $displayTasks = $accomplishedTasks;

        return view('staff/accomplished_reports', [
            'title' => 'Accomplished Reports',
            'staffMembers' => $staffMembers,
            'accomplishedTasks' => $displayTasks,
            'staffCounts' => $staffCounts,
            'tasksByStaff' => $tasksByStaff,
            'staffFilter' => $staffFilter,
            'totalCount' => count($accomplishedTasks),
        ]);
    }
}
