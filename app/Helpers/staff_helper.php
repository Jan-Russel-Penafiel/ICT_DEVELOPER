<?php

declare(strict_types=1);

use App\Models\StaffProfileModel;

if (! function_exists('staff_account_label')) {
    function staff_account_label(array $account, string $prefix = ''): string
    {
        $name = trim((string) ($account[$prefix . 'full_name'] ?? $account['full_name'] ?? $account['assigned_to_full_name'] ?? ''));
        $username = $account[$prefix . 'username'] ?? $account['username'] ?? $account['assigned_to_username'] ?? '';
        if ($name === '') {
            $name = trim((string) $username);
        }
        if ($name === '') {
            $name = 'Unknown account';
        }

        $roles = $account[$prefix . 'roles'] ?? $account['roles'] ?? $account['role'] ?? $account['assigned_to_roles'] ?? '';
        if (! is_array($roles)) {
            $roles = explode(',', (string) $roles);
        }

        $groupTitles = config('AuthGroups')->groups;
        $roleAbbreviations = [
            'superadmin' => 'Super Admin',
            'chief_mis' => 'Chief - MIS',
            'chief_ict' => 'Chief - ICT',
            'information_system_analyst' => 'IS Analyst',
            'technical_staff_ict' => 'Technical Staff - ICT',
        ];
        $roleTitles = [];
        foreach ($roles as $role) {
            $role = trim((string) $role);
            if ($role !== '') {
                $roleTitles[] = $roleAbbreviations[$role] ?? ($groupTitles[$role]['title'] ?? $role);
            }
        }

        return $name . ' (' . ($roleTitles === [] ? 'Unassigned' : implode(', ', array_unique($roleTitles))) . ')';
    }
}

if (! function_exists('staff_campus_id')) {
    function staff_campus_id(): ?int
    {
        $user = auth()->user();
        if ($user === null || $user->inGroup('superuser', 'admin', 'ict', 'ict_director', 'triads', 'chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) return null;
        $campusId = (new StaffProfileModel())->campusIdForUser((int) $user->id);
        return $campusId ?? -1;
    }
}

if (! function_exists('staff_can')) {
    function staff_can(string ...$groups): bool
    {
        $user = auth()->user();
        return $user !== null && $user->inGroup(...$groups);
    }
}

if (! function_exists('staff_should_filter_by_assignment')) {
    /**
     * Check if the current staff should only see tasks assigned to them
     * Directors, Chairpersons, SuperStaff, Admins, and Superusers can see all tasks
     * Regular staff members can only see their assigned tasks
     */
    function staff_should_filter_by_assignment(): bool
    {
        $user = auth()->user();
        if ($user === null) return true;
        
        // Superusers, Directors, chairpersons, superstaff, and admins can see all tasks
        if ($user->inGroup('superuser', 'admin', 'ict_director', 'triads', 'chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) {
            return false;
        }
        
        // Regular staff members should only see their assigned tasks
        return true;
    }
}

if (! function_exists('staff_filter_user_id')) {
    /**
     * Get the user ID to filter by, or null if the staff can see all tasks
     */
    function staff_filter_user_id(): ?int
    {
        if (!staff_should_filter_by_assignment()) {
            return null;
        }
        
        $user = auth()->user();
        return $user ? (int)$user->id : null;
    }
}

if (! function_exists('staff_get_department_staff_ids')) {
    /**
     * Get all staff user IDs under the current chairperson's department
     * Returns null for non-chairpersons/superstaff or if no department is found
     * SuperStaff gets all MIT and MIS staff combined
     */
    function staff_get_department_staff_ids(): ?array
    {
        $user = auth()->user();
        if ($user === null) return null;
        
        // Only chairpersons and superstaff need department filtering
        if (!$user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) {
            return null;
        }
        
        $staffModel = new \App\Models\StaffProfileModel();
        
        // SuperStaff gets both MIT and MIS departments
        if ($user->inGroup('superstaff')) {
            $mitStaff = $staffModel->getStaffByDepartment('MIT');
            $misStaff = $staffModel->getStaffByDepartment('MIS');
            $allStaff = array_merge($mitStaff, $misStaff);
            
            if (empty($allStaff)) {
                return [];
            }
            
            return array_map(fn($staff) => (int)$staff['user_id'], $allStaff);
        }

        // Legacy MIT/MIS chairperson accounts should only see tasks assigned
        // to them, not requests routed to another staff member in the department.
        if (
            $user->inGroup('mit_chairperson', 'mis_chairperson')
            && ! $user->inGroup('chief_ict', 'chief_mis')
        ) {
            return [(int) $user->id];
        }
        
        // Get chairperson's department
        $department = null;
        if ($user->inGroup('chief_ict', 'mit_chairperson')) {
            $department = 'MIT';
        } elseif ($user->inGroup('chief_mis', 'mis_chairperson')) {
            $department = 'MIS';
        }
        
        if ($department === null) {
            return null;
        }
        
        // Get all staff in the department
        $staffMembers = $staffModel->getStaffByDepartment($department);
        
        $staffIds = array_map(fn($staff) => (int) $staff['user_id'], $staffMembers);
        $staffIds[] = (int) $user->id;

        return array_values(array_unique($staffIds));
    }
}

if (! function_exists('is_chairperson')) {
    /**
     * Check if the current user is a chairperson (MIT, MIS, or SuperStaff)
     */
    function is_chairperson(): bool
    {
        $user = auth()->user();
        if ($user === null) return false;
        
        return $user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff');
    }
}
