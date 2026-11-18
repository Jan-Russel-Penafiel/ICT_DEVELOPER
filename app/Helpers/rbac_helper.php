<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use App\Libraries\RbacService;

if (!function_exists('rbac')) {
    /**
     * Get the RBAC service instance
     */
    function rbac(): RbacService
    {
        return service('rbac');
    }
}

if (!function_exists('can')) {
    /**
     * Check if the current user has a specific permission
     * 
     * @param string $permission Permission to check
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function can(string $permission, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->hasPermission($user, $permission);
    }
}

if (!function_exists('cannot')) {
    /**
     * Check if the current user does NOT have a specific permission
     * 
     * @param string $permission Permission to check
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function cannot(string $permission, ?User $user = null): bool
    {
        return !can($permission, $user);
    }
}

if (!function_exists('hasRole')) {
    /**
     * Check if the current user has a specific role
     * 
     * @param string $role Role to check
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function hasRole(string $role, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->hasRole($user, $role);
    }
}

if (!function_exists('hasAnyRole')) {
    /**
     * Check if the current user has any of the specified roles
     * 
     * @param array $roles Roles to check
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function hasAnyRole(array $roles, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->hasAnyRole($user, $roles);
    }
}

if (!function_exists('hasAllRoles')) {
    /**
     * Check if the current user has all specified roles
     * 
     * @param array $roles Roles to check
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function hasAllRoles(array $roles, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->hasAllRoles($user, $roles);
    }
}

if (!function_exists('canAccess')) {
    /**
     * Check if user can access a resource type
     * 
     * @param string $resourceType Resource type (ids, accounts, repairs, etc.)
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function canAccess(string $resourceType, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->canAccessResource($user, $resourceType);
    }
}

if (!function_exists('canPerform')) {
    /**
     * Check if user can perform an action on a resource
     * 
     * @param string $action Action to perform (create, update, delete, etc.)
     * @param string $resource Resource name
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function canPerform(string $action, string $resource, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->canPerformAction($user, $action, $resource);
    }
}

if (!function_exists('isManager')) {
    /**
     * Check if current user is a manager (director or chairperson)
     * 
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function isManager(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->isManager($user);
    }
}

if (!function_exists('getUserDepartment')) {
    /**
     * Get the department of the current user
     * 
     * @param User|null $user User to check (defaults to current user)
     * @return string|null
     */
    function getUserDepartment(?User $user = null): ?string
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return null;
        }

        return rbac()->getUserDepartment($user);
    }
}

if (!function_exists('canAssignToStaff')) {
    /**
     * Check if current user can assign tasks to a specific staff member
     * 
     * @param int $targetUserId Target staff user ID
     * @param User|null $user User to check (defaults to current user)
     * @return bool
     */
    function canAssignToStaff(int $targetUserId, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return false;
        }

        return rbac()->canAssignToStaff($user, $targetUserId);
    }
}

if (!function_exists('authorize')) {
    /**
     * Authorize a permission or throw an exception
     * 
     * @param string $permission Permission to check
     * @param User|null $user User to check (defaults to current user)
     * @param string $message Custom error message
     * @throws CodeIgniter\Exceptions\PageNotFoundException
     * @return void
     */
    function authorize(string $permission, ?User $user = null, string $message = 'Access Denied'): void
    {
        if (!can($permission, $user)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException($message);
        }
    }
}

if (!function_exists('authorizeRole')) {
    /**
     * Authorize a role or throw an exception
     * 
     * @param string|array $role Role(s) to check
     * @param User|null $user User to check (defaults to current user)
     * @param string $message Custom error message
     * @throws CodeIgniter\Exceptions\PageNotFoundException
     * @return void
     */
    function authorizeRole($role, ?User $user = null, string $message = 'Access Denied'): void
    {
        $roles = is_array($role) ? $role : [$role];
        
        if (!hasAnyRole($roles, $user)) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException($message);
        }
    }
}

if (!function_exists('getAuthContext')) {
    /**
     * Get authorization context for the current user (useful for views)
     * 
     * @param User|null $user User to get context for (defaults to current user)
     * @return array
     */
    function getAuthContext(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        
        if ($user === null) {
            return [
                'user' => null,
                'roles' => [],
                'permissions' => [],
                'department' => null,
                'is_manager' => false,
                'is_staff' => false,
                'can_assign_tasks' => false,
                'can_view_audit' => false,
                'can_manage_staff' => false,
                'accessible_request_types' => [],
            ];
        }

        return rbac()->getAuthContext($user);
    }
}
