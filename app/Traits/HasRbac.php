<?php

declare(strict_types=1);

namespace App\Traits;

use CodeIgniter\Shield\Entities\User;
use App\Libraries\RbacService;

/**
 * HasRbac Trait
 * Provides RBAC methods to any class that includes it
 */
trait HasRbac
{
    protected ?RbacService $rbacService = null;

    /**
     * Get the RBAC service instance
     */
    protected function rbac(): RbacService
    {
        if ($this->rbacService === null) {
            $this->rbacService = service('rbac');
        }

        return $this->rbacService;
    }

    /**
     * Check if user has permission
     */
    protected function userCan(User $user, string $permission): bool
    {
        return $this->rbac()->hasPermission($user, $permission);
    }

    /**
     * Check if user has role
     */
    protected function userHasRole(User $user, string $role): bool
    {
        return $this->rbac()->hasRole($user, $role);
    }

    /**
     * Check if user has any of the specified roles
     */
    protected function userHasAnyRole(User $user, array $roles): bool
    {
        return $this->rbac()->hasAnyRole($user, $roles);
    }

    /**
     * Get user's department
     */
    protected function getUserDepartment(User $user): ?string
    {
        return $this->rbac()->getUserDepartment($user);
    }

    /**
     * Check if user is a manager
     */
    protected function userIsManager(User $user): bool
    {
        return $this->rbac()->isManager($user);
    }

    /**
     * Check if user can assign tasks
     */
    protected function userCanAssignTasks(User $user): bool
    {
        return $this->rbac()->canAssignTasks($user);
    }

    /**
     * Check if user can access department
     */
    protected function userCanAccessDepartment(User $user, string $department): bool
    {
        return $this->rbac()->canAccessDepartment($user, $department);
    }

    /**
     * Get user permissions
     */
    protected function getUserPermissions(User $user): array
    {
        return $this->rbac()->getUserPermissions($user);
    }

    /**
     * Get user roles
     */
    protected function getUserRoles(User $user): array
    {
        return $this->rbac()->getUserRoles($user);
    }
}
