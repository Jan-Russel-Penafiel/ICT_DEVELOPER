<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Shield\Entities\User;
use Config\AuthGroups;

/**
 * RbacService
 * Centralized Role-Based Access Control service for managing permissions
 * and authorization logic across the application
 */
class RbacService
{
    private AuthGroups $authGroups;
    private array $permissionCache = [];
    
    public function __construct()
    {
        $this->authGroups = config('AuthGroups');
    }

    /**
     * Check if a user has a specific permission
     */
    public function hasPermission(User $user, string $permission): bool
    {
        // Superadmin has all permissions
        if ($user->inGroup('superadmin')) {
            return true;
        }

        // Check cache first
        $cacheKey = $user->id . '_' . $permission;
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }

        // Get user groups
        $userGroups = $user->getGroups();
        
        // Check each group's permissions
        foreach ($userGroups as $group) {
            $groupPermissions = $this->authGroups->matrix[$group] ?? [];
            
            // Wildcard permission grants all
            if (in_array('*', $groupPermissions, true)) {
                $this->permissionCache[$cacheKey] = true;
                return true;
            }
            
            // Check specific permission
            if (in_array($permission, $groupPermissions, true)) {
                $this->permissionCache[$cacheKey] = true;
                return true;
            }
        }

        $this->permissionCache[$cacheKey] = false;
        return false;
    }

    /**
     * Check if user has any of the specified permissions
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if user has all of the specified permissions
     */
    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($user, $permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Check if user belongs to a specific role/group
     */
    public function hasRole(User $user, string $role): bool
    {
        return $user->inGroup($role);
    }

    /**
     * Check if user has any of the specified roles
     */
    public function hasAnyRole(User $user, array $roles): bool
    {
        foreach ($roles as $role) {
            if ($user->inGroup($role)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if user has all specified roles
     */
    public function hasAllRoles(User $user, array $roles): bool
    {
        foreach ($roles as $role) {
            if (!$user->inGroup($role)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get all permissions for a user
     */
    public function getUserPermissions(User $user): array
    {
        $permissions = [];
        $userGroups = $user->getGroups();

        foreach ($userGroups as $group) {
            $groupPermissions = $this->authGroups->matrix[$group] ?? [];
            
            // If group has wildcard, return all available permissions
            if (in_array('*', $groupPermissions, true)) {
                return array_keys($this->authGroups->permissions);
            }

            $permissions = array_merge($permissions, $groupPermissions);
        }

        return array_unique($permissions);
    }

    /**
     * Get all roles/groups for a user
     */
    public function getUserRoles(User $user): array
    {
        return $user->getGroups();
    }

    /**
     * Check if user can access a specific resource type
     */
    public function canAccessResource(User $user, string $resourceType): bool
    {
        $resourcePermissionMap = [
            'ids' => 'ids.manage',
            'accounts' => 'accounts.manage',
            'resets' => 'resets.manage',
            'repairs' => 'repairs.manage',
            'links' => 'links.manage',
            'settings' => 'settings.manage',
            'tasks' => 'tasks.assign',
            'audit' => 'audit.view',
        ];

        $permission = $resourcePermissionMap[$resourceType] ?? null;
        
        if ($permission === null) {
            return false;
        }

        return $this->hasPermission($user, $permission);
    }

    /**
     * Check if user can perform an action on a resource
     */
    public function canPerformAction(User $user, string $action, string $resource): bool
    {
        // Build permission string
        $permission = "{$resource}.{$action}";
        
        // Check if this permission exists
        if (!isset($this->authGroups->permissions[$permission])) {
            // Fall back to basic resource permission
            $permission = "{$resource}.manage";
        }

        return $this->hasPermission($user, $permission);
    }

    /**
     * Check if user is a manager (director or chairperson)
     */
    public function isManager(User $user): bool
    {
        return $this->hasAnyRole($user, [
            'ict_director',
            'mit_chairperson',
            'mis_chairperson',
            'admin'
        ]);
    }

    /**
     * Check if user is staff member (can be assigned tasks)
     */
    public function isStaffMember(User $user): bool
    {
        return $this->hasRole($user, 'staff');
    }

    /**
     * Check if user can assign tasks
     */
    public function canAssignTasks(User $user): bool
    {
        return $this->hasPermission($user, 'tasks.assign');
    }

    /**
     * Check if user can view audit logs
     */
    public function canViewAudit(User $user): bool
    {
        return $this->hasPermission($user, 'audit.view');
    }

    /**
     * Check if user can manage staff (for their department)
     */
    public function canManageStaff(User $user): bool
    {
        return $this->hasAnyRole($user, [
            'ict_director',
            'mit_chairperson',
            'mis_chairperson',
            'admin'
        ]);
    }

    /**
     * Get user's department (MIT, MIS, or null if not applicable)
     */
    public function getUserDepartment(User $user): ?string
    {
        if ($user->inGroup('mit_chairperson')) {
            return 'MIT';
        }
        
        if ($user->inGroup('mis_chairperson')) {
            return 'MIS';
        }

        // Check staff profile for staff members
        if ($user->inGroup('staff')) {
            $profileModel = new \App\Models\StaffProfileModel();
            return $profileModel->getDepartmentForUser((int) $user->id);
        }

        return null;
    }

    /**
     * Check if user can access department resources
     */
    public function canAccessDepartment(User $user, string $department): bool
    {
        // Admin and ICT Director can access all departments
        if ($this->hasAnyRole($user, ['admin', 'ict_director'])) {
            return true;
        }

        // Check if user belongs to the department
        $userDepartment = $this->getUserDepartment($user);
        return $userDepartment === $department;
    }

    /**
     * Check if user can assign tasks to a specific staff member
     */
    public function canAssignToStaff(User $user, int $targetUserId): bool
    {
        if (!$this->canAssignTasks($user)) {
            return false;
        }

        // Admin and ICT Director can assign to anyone
        if ($this->hasAnyRole($user, ['admin', 'ict_director'])) {
            return true;
        }

        // Chairpersons can only assign to their department staff
        $profileModel = new \App\Models\StaffProfileModel();
        $targetDepartment = $profileModel->getDepartmentForUser($targetUserId);
        
        if ($targetDepartment === null) {
            return false;
        }

        return $this->canAccessDepartment($user, $targetDepartment);
    }

    /**
     * Get accessible request types for user
     */
    public function getAccessibleRequestTypes(User $user): array
    {
        $types = [];

        if ($this->hasPermission($user, 'ids.manage')) {
            $types[] = 'id_request';
            $types[] = 'replacement';
        }

        if ($this->hasPermission($user, 'resets.manage')) {
            $types[] = 'reset';
        }

        if ($this->hasPermission($user, 'repairs.manage')) {
            $types[] = 'repair_request';
        }

        return $types;
    }

    /**
     * Check if user can modify a specific request
     */
    public function canModifyRequest(User $user, string $requestType): bool
    {
        $permissionMap = [
            'id_request' => 'ids.manage',
            'replacement' => 'ids.manage',
            'reset' => 'resets.manage',
            'repair_request' => 'repairs.manage',
        ];

        $permission = $permissionMap[$requestType] ?? null;
        
        if ($permission === null) {
            return false;
        }

        return $this->hasPermission($user, $permission);
    }

    /**
     * Clear permission cache
     */
    public function clearCache(): void
    {
        $this->permissionCache = [];
    }

    /**
     * Get authorization context for views
     */
    public function getAuthContext(User $user): array
    {
        return [
            'user' => $user,
            'roles' => $this->getUserRoles($user),
            'permissions' => $this->getUserPermissions($user),
            'department' => $this->getUserDepartment($user),
            'is_manager' => $this->isManager($user),
            'is_staff' => $this->isStaffMember($user),
            'can_assign_tasks' => $this->canAssignTasks($user),
            'can_view_audit' => $this->canViewAudit($user),
            'can_manage_staff' => $this->canManageStaff($user),
            'accessible_request_types' => $this->getAccessibleRequestTypes($user),
        ];
    }
}
