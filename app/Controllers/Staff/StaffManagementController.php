<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\StaffProfileModel;
use App\Models\TaskAssignmentModel;
use CodeIgniter\Shield\Entities\User;

/**
 * StaffManagementController
 * Manages staff members for MIT/Chief - Management Information Systems
 */
final class StaffManagementController extends BaseController
{
    private const ASSIGNABLE_STAFF_ROLES = [
        'ict' => 'ICT Staff',
        'id_staff' => 'ID Staff',
    ];

    private StaffProfileModel $profileModel;
    private TaskAssignmentModel $assignmentModel;

    public function __construct()
    {
        $this->profileModel = new StaffProfileModel();
        $this->assignmentModel = new TaskAssignmentModel();
    }

    /**
     * Display My Staff page for chairpersons
     */
    public function index(): string
    {
        $user = auth()->user();
        $department = null;
        $viewType = 'none';

        // Determine user's department
        if ($user->inGroup('ict_director')) {
            $mitStaff = $this->profileModel->getStaffByDepartment('MIT');
            $misStaff = $this->profileModel->getStaffByDepartment('MIS');
            $staff = array_merge($mitStaff, $misStaff);
            $viewType = 'all';
        } elseif ($user->inGroup('chief_ict')) {
            $department = 'MIT';
            $staff = $this->profileModel->getStaffByDepartment('MIT');
            $viewType = 'department';
        } elseif ($user->inGroup('chief_mis')) {
            $department = 'MIS';
            $staff = $this->profileModel->getStaffByDepartment('MIS');
            $viewType = 'department';
        } elseif ($user->inGroup('superstaff')) {
            // SuperStaff can see both MIT and MIS departments
            $mitStaff = $this->profileModel->getStaffByDepartment('MIT');
            $misStaff = $this->profileModel->getStaffByDepartment('MIS');
            $staff = array_merge($mitStaff, $misStaff);
            $viewType = 'all';
        } else {
            return redirect()->back()->with('error', 'Access denied');
        }

        // Get assignment counts for each staff member
        foreach ($staff as &$member) {
            $counts = $this->assignmentModel->getStatusCounts((int) $member['user_id']);
            $member['task_counts'] = $counts;
            $member['total_tasks'] = array_sum($counts);
        }

        // Get all available users for adding new staff
        $userModel = auth()->getProvider();
        $allUsers = $userModel->findAll();
        
        // Filter out users who are already staff
        $existingStaffIds = array_column($staff, 'user_id');
        $assignableRoles = array_keys(self::ASSIGNABLE_STAFF_ROLES);
        $availableUsers = array_filter($allUsers, function ($u) use ($existingStaffIds, $assignableRoles) {
            return ! in_array($u->id, $existingStaffIds) && $u->inGroup(...$assignableRoles);
        });

        // Get department filter from query string
        $departmentFilter = $this->request->getGet('dept') ?? 'all';

        return view('staff/my-staff/index', [
            'staff' => $staff,
            'department' => $department,
            'viewType' => $viewType,
            'availableUsers' => $availableUsers,
            'departmentFilter' => $departmentFilter,
            'staffRoles' => self::ASSIGNABLE_STAFF_ROLES,
        ]);
    }

    /**
     * Add a staff member to department (AJAX)
     */
    public function addStaff(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        $rules = [
            'user_id' => 'required|integer',
            'department' => 'required|in_list[MIT,MIS]',
        ];

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $userId = (int) $data['user_id'];
        $department = $data['department'];
        $staffUser = auth()->getProvider()->findById($userId);

        if ($staffUser === null || ! $staffUser->inGroup(...array_keys(self::ASSIGNABLE_STAFF_ROLES))) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose an existing staff account with an assignable staff role.',
            ])->setStatusCode(400);
        }

        // Verify chairperson can add to this department
        if ($user->inGroup('chief_ict') && $department !== 'MIT') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only add staff to MIT department',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_mis') && $department !== 'MIS') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only add staff to MIS department',
            ])->setStatusCode(403);
        }

        // Update staff profile
        $result = $this->profileModel->updateDepartmentAssignment(
            $userId,
            $department,
            (int) $user->id
        );

        if ($result) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Staff member added successfully',
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to add staff member',
        ])->setStatusCode(500);
    }

    /**
     * Create a new staff account (AJAX)
     */
    public function createStaffAccount(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();

        // Log incoming data for debugging
        log_message('debug', 'Create staff account data: ' . json_encode($data));

        $tables = config('Auth')->tables;
        $rules = [
            'username' => 'required|min_length[3]|max_length[50]|is_unique[' . $tables['users'] . '.username]',
            'email' => 'required|valid_email|is_unique[' . $tables['identities'] . '.secret]',
            'password' => 'required|min_length[8]',
            'role' => 'required|in_list[' . implode(',', array_keys(self::ASSIGNABLE_STAFF_ROLES)) . ']',
            'department' => 'required|in_list[MIT,MIS]',
        ];

        if (! $this->validateData($data, $rules)) {
            log_message('error', 'Create staff account validation failed: ' . json_encode($this->validator->getErrors()));
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed. Please check all required fields.',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $user = auth()->user();
        $department = $data['department'];
        $role = $data['role'];

        // Verify chairperson can create in this department
        if ($user->inGroup('chief_ict') && $department !== 'MIT') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only create staff accounts for MIT department',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_mis') && $department !== 'MIS') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only create staff accounts for MIS department',
            ])->setStatusCode(403);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Create user via Shield
            $users = auth()->getProvider();
            
            $newUser = new User([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'active' => 1,
            ]);

            $users->save($newUser);
            $userId = $users->getInsertID();

            if (!$userId) {
                throw new \RuntimeException('Failed to create user');
            }

            // Add to selected role group
            $newUser = $users->findById($userId);
            $newUser->addGroup($role);

            // Persist each department staff account in the My Staff listing.
            if (isset(self::ASSIGNABLE_STAFF_ROLES[$role])) {
                $this->profileModel->insert([
                    'user_id' => $userId,
                    'department' => $department,
                    'supervisor_user_id' => (int) $user->id,
                    'campus_id' => null,
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed');
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Staff account created successfully',
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            $db->transRollback();

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to create staff account: ' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }

    /**
     * Remove a staff member from department (AJAX)
     */
    public function removeStaff(int $userId): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();

        // Get staff member's current department
        $staffDepartment = $this->profileModel->getDepartmentForUser($userId);

        // Verify chairperson can remove from this department
        if ($user->inGroup('chief_ict') && $staffDepartment !== 'MIT') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only remove staff from MIT department',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_mis') && $staffDepartment !== 'MIS') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only remove staff from MIS department',
            ])->setStatusCode(403);
        }

        // Check if staff has active assignments
        $activeAssignments = $this->assignmentModel->getAssignmentsForStaff($userId);
        $hasActive = false;

        foreach ($activeAssignments as $assignment) {
            if (!in_array($assignment['status'], ['completed', 'cancelled'])) {
                $hasActive = true;
                break;
            }
        }

        if ($hasActive) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot remove staff member with active assignments',
            ])->setStatusCode(400);
        }

        // Remove department assignment (set to null)
        $profile = $this->profileModel->where('user_id', $userId)->first();
        
        if ($profile) {
            $result = $this->profileModel->update((int) $profile['id'], [
                'department' => null,
                'supervisor_user_id' => null,
            ]);

            if ($result) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Staff member removed from department',
                ]);
            }
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => 'Failed to remove staff member',
        ])->setStatusCode(500);
    }

    /**
     * Get staff member details with task statistics (AJAX)
     */
    public function getStaffDetails(int $userId): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();

        // Get staff member
        $staffDepartment = $this->profileModel->getDepartmentForUser($userId);

        // Verify access
        if ($user->inGroup('chief_ict') && $staffDepartment !== 'MIT') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Access denied',
            ])->setStatusCode(403);
        }

        if ($user->inGroup('chief_mis') && $staffDepartment !== 'MIS') {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Access denied',
            ])->setStatusCode(403);
        }

        // Get task statistics
        $statusCounts = $this->assignmentModel->getStatusCounts($userId);
        $assignments = $this->assignmentModel->getAssignmentsForStaff($userId);

        // Get user details
        $userModel = auth()->getProvider();
        $staffUser = $userModel->findById($userId);
        
        // Get user groups/roles
        $groups = $staffUser->getGroups();
        $primaryRole = !empty($groups) ? $groups[0] : 'Unknown';

        // Get staff profile details
        $profile = $this->profileModel->where('user_id', $userId)->first();
        
        // Get campus name if assigned
        $campusName = null;
        if ($profile && $profile['campus_id']) {
            $campusModel = new \App\Models\CampusModel();
            $campus = $campusModel->find($profile['campus_id']);
            $campusName = $campus['name'] ?? null;
        }

        // Get supervisor name if assigned
        $supervisorName = null;
        if ($profile && $profile['supervisor_user_id']) {
            $supervisor = $userModel->findById($profile['supervisor_user_id']);
            $supervisorName = $supervisor !== null
                ? staff_account_label([
                    'full_name' => $supervisor->full_name ?? '',
                    'username' => $supervisor->username ?? '',
                    'roles' => $supervisor->getGroups() ?? [],
                ])
                : null;
        }

        // Get email
        $email = $staffUser->email ?? null;

        return $this->response->setJSON([
            'success' => true,
            'staff' => [
                'id' => $userId,
                'username' => $staffUser->username ?? 'Unknown',
                'full_name' => trim((string) ($staffUser->full_name ?? '')) ?: ($staffUser->username ?? 'Unknown'),
                'email' => $email,
                'department' => $staffDepartment,
                'role' => $primaryRole,
                'campus' => $campusName,
                'supervisor' => $supervisorName,
                'active' => $staffUser->active ?? false,
            ],
            'statistics' => [
                'status_counts' => $statusCounts,
                'total_tasks' => array_sum($statusCounts),
                'recent_assignments' => array_slice($assignments, 0, 5),
            ],
        ]);
    }
}
