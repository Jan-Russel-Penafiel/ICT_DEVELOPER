<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\StaffProfileModel;
use App\Models\TaskAssignmentModel;
use CodeIgniter\Shield\Authentication\Passwords;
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
     * Display staff grouped by the role of their supervising chief.
     */
    public function index(): string
    {
        $user = auth()->user();
        $viewType = 'none';
        $staff = [];

        if ($user->inGroup('ict_director')) {
            $mitStaff = $this->profileModel->getStaffBySupervisorRole('chief_ict');
            $misStaff = $this->profileModel->getStaffBySupervisorRole('chief_mis');
            foreach ($mitStaff as &$member) {
                $member['supervisor_role'] = 'chief_ict';
            }
            unset($member);
            foreach ($misStaff as &$member) {
                $member['supervisor_role'] = 'chief_mis';
            }
            unset($member);
            $staff = array_merge($mitStaff, $misStaff);
            $viewType = 'all';
        } elseif ($user->inGroup('chief_ict')) {
            $staff = $this->profileModel->getStaffBySupervisor((int) $user->id);
            foreach ($staff as &$member) {
                $member['supervisor_role'] = 'chief_ict';
            }
            unset($member);
            $viewType = 'supervised';
        } elseif ($user->inGroup('chief_mis')) {
            $staff = $this->profileModel->getStaffBySupervisor((int) $user->id);
            foreach ($staff as &$member) {
                $member['supervisor_role'] = 'chief_mis';
            }
            unset($member);
            $viewType = 'supervised';
        } elseif ($user->inGroup('superstaff')) {
            $mitStaff = $this->profileModel->getStaffBySupervisorRole('chief_ict');
            $misStaff = $this->profileModel->getStaffBySupervisorRole('chief_mis');
            foreach ($mitStaff as &$member) {
                $member['supervisor_role'] = 'chief_ict';
            }
            unset($member);
            foreach ($misStaff as &$member) {
                $member['supervisor_role'] = 'chief_mis';
            }
            unset($member);
            $staff = array_merge($mitStaff, $misStaff);
            $viewType = 'all';
        } else {
            return redirect()->back()->with('error', 'Access denied');
        }

        // Get assignment counts for each staff member
        foreach ($staff as &$member) {
            $counts = $this->assignmentModel->getStatusCounts((int) $member['user_id']);
            $member['task_counts'] = $counts;
            $member['total_tasks'] = $counts['total'];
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

        $supervisors = array_values(array_filter($allUsers, static function (User $candidate): bool {
            return $candidate->active
                && ($candidate->inGroup('chief_ict') || $candidate->inGroup('chief_mis'));
        }));
        $supervisorFilter = $this->request->getGet('role') ?? 'all';
        if (! in_array($supervisorFilter, ['all', 'chief_ict', 'chief_mis'], true)) {
            $supervisorFilter = 'all';
        }

        return view('staff/my-staff/index', [
            'staff' => $staff,
            'viewType' => $viewType,
            'availableUsers' => $availableUsers,
            'supervisors' => $supervisors,
            'supervisorFilter' => $supervisorFilter,
            'supervisorLabel' => $user->inGroup('chief_ict')
                ? 'MIT Chief'
                : ($user->inGroup('chief_mis') ? 'MIS Chief' : ''),
            'staffRoles' => self::ASSIGNABLE_STAFF_ROLES,
        ]);
    }

    /**
     * Add a staff member under a supervisor (AJAX)
     */
    public function addStaff(): \CodeIgniter\HTTP\ResponseInterface
    {
        $data = $this->submittedData();
        $user = auth()->user();

        $rules = [
            'user_id' => 'required|is_natural_no_zero',
        ];
        if ($user->inGroup('ict_director', 'superstaff')) {
            $rules['supervisor_user_id'] = 'required|is_natural_no_zero';
        }

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $userId = (int) $data['user_id'];
        $staffUser = auth()->getProvider()->findById($userId);

        if (
            $staffUser === null
            || ! $staffUser->active
            || ! $staffUser->inGroup(...array_keys(self::ASSIGNABLE_STAFF_ROLES))
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose an active staff account with an assignable staff role.',
            ])->setStatusCode(400);
        }

        $supervisorId = $this->resolveSupervisorUserId($user, $data['supervisor_user_id'] ?? null);
        if ($supervisorId === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose an active MIT or MIS chief as the supervisor.',
            ])->setStatusCode(400);
        }

        $existingProfile = $this->profileModel->where('user_id', $userId)->first();
        if (
            $user->inGroup('chief_ict', 'chief_mis')
            && $existingProfile !== null
            && ! empty($existingProfile['supervisor_user_id'])
            && (int) $existingProfile['supervisor_user_id'] !== $supervisorId
        ) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You cannot reassign a staff member supervised by another chief.',
            ])->setStatusCode(403);
        }

        $result = $this->profileModel->updateSupervisorAssignment($userId, $supervisorId);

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
        $data = $this->submittedData();
        $user = auth()->user();

        $tables = config('Auth')->tables;
        $rules = [
            'username' => 'required|min_length[3]|max_length[30]|regex_match[/^[\p{L}\p{M}\p{N} ._\x27-]+$/uD]|is_unique[' . $tables['users'] . '.username]',
            'email' => 'required|max_length[254]|valid_email|is_unique[' . $tables['identities'] . '.secret]',
            'password' => 'required|min_length[8]|' . Passwords::getMaxLengthRule(),
            'password_confirm' => 'required|matches[password]',
            'role' => 'required|in_list[' . implode(',', array_keys(self::ASSIGNABLE_STAFF_ROLES)) . ']',
        ];
        if ($user->inGroup('ict_director', 'superstaff')) {
            $rules['supervisor_user_id'] = 'required|is_natural_no_zero';
        }

        if (! $this->validateData($data, $rules)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Validation failed. Please check all required fields.',
                'errors' => $this->validator->getErrors(),
            ])->setStatusCode(400);
        }

        $candidateUser = new User([
            'username' => $data['username'],
            'email'    => $data['email'],
        ]);
        $passwordCheck = service('passwords')->check((string) $data['password'], $candidateUser);
        if (! $passwordCheck->isOK()) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $passwordCheck->reason() ?? 'Choose a stronger password.',
            ])->setStatusCode(400);
        }

        $supervisorId = $this->resolveSupervisorUserId($user, $data['supervisor_user_id'] ?? null);
        if ($supervisorId === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Choose an active MIT or MIS chief as the supervisor.',
            ])->setStatusCode(400);
        }

        $role = $data['role'];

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

            // Link the new account to its supervising chief.
            if (isset(self::ASSIGNABLE_STAFF_ROLES[$role])) {
                $this->profileModel->insert([
                    'user_id' => $userId,
                    'supervisor_user_id' => $supervisorId,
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
            log_message('error', 'Failed to create staff account: {message}', ['message' => $e->getMessage()]);

            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to create staff account. Please check the submitted details and try again.',
            ])->setStatusCode(500);
        }
    }

    /**
     * Remove a staff member from supervision (AJAX)
     */
    public function removeStaff(int $userId): \CodeIgniter\HTTP\ResponseInterface
    {
        $user = auth()->user();
        $staffUser = auth()->getProvider()->findById($userId);
        if ($staffUser === null || $this->profileModel->where('user_id', $userId)->first() === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Staff member not found.',
            ])->setStatusCode(404);
        }

        if (! $this->canManageStaffMember($user, $userId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'You can only remove staff members under your supervision.',
            ])->setStatusCode(403);
        }

        if ($this->assignmentModel->getStatusCounts($userId)['active'] > 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cannot remove staff member with active assignments',
            ])->setStatusCode(400);
        }

        $result = $this->profileModel->updateSupervisorAssignment($userId, null);
        if ($result) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Staff member removed from your supervision.',
            ]);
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
        $userModel = auth()->getProvider();
        $staffUser = $userModel->findById($userId);
        $profile = $this->profileModel->where('user_id', $userId)->first();
        if ($staffUser === null || $profile === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Staff member not found.',
            ])->setStatusCode(404);
        }

        if (! $this->canManageStaffMember($user, $userId)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Access denied',
            ])->setStatusCode(403);
        }

        // Get task statistics
        $statusCounts = $this->assignmentModel->getStatusCounts($userId);
        $assignments = $this->assignmentModel->getAssignmentsForStaff($userId);

        // Get user groups/roles
        $groups = $staffUser->getGroups();
        $primaryRole = $groups[0] ?? 'Unknown';
        $staffRolePriority = [
            'ict',
            'id_staff',
            'it_officer',
            'information_system_analyst',
            'technical_staff_ict',
            'staff',
        ];
        foreach ($staffRolePriority as $staffRole) {
            if (\in_array($staffRole, $groups, true)) {
                $primaryRole = $staffRole;
                break;
            }
        }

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
                'role' => $primaryRole,
                'campus' => $campusName,
                'supervisor' => $supervisorName,
                'active' => $staffUser->active ?? false,
            ],
            'statistics' => [
                'status_counts' => $statusCounts,
                'total_tasks' => $statusCounts['total'],
                'recent_assignments' => array_slice($assignments, 0, 5),
            ],
        ]);
    }

    private function resolveSupervisorUserId(User $manager, mixed $requestedSupervisorId): ?int
    {
        if ($manager->inGroup('chief_ict', 'chief_mis')) {
            return (int) $manager->id;
        }

        if (! $manager->inGroup('ict_director', 'superstaff') || ! is_scalar($requestedSupervisorId)) {
            return null;
        }

        $supervisorId = filter_var($requestedSupervisorId, FILTER_VALIDATE_INT);
        if ($supervisorId === false || $supervisorId < 1) {
            return null;
        }

        $supervisor = auth()->getProvider()->findById($supervisorId);
        if (
            $supervisor === null
            || ! $supervisor->active
            || ! ($supervisor->inGroup('chief_ict') || $supervisor->inGroup('chief_mis'))
        ) {
            return null;
        }

        return $supervisorId;
    }

    private function canManageStaffMember(User $manager, int $staffUserId): bool
    {
        $profile = $this->profileModel->where('user_id', $staffUserId)->first();
        if ($profile === null) {
            return false;
        }

        if ($manager->inGroup('chief_ict', 'chief_mis')) {
            return (int) ($profile['supervisor_user_id'] ?? 0) === (int) $manager->id;
        }

        return $manager->inGroup('ict_director', 'superstaff');
    }
}
