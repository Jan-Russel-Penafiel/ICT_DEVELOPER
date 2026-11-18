<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\AuthGroups;

/**
 * RBAC Management Command
 * Provides CLI tools for managing roles, permissions, and user assignments
 */
class RbacManage extends BaseCommand
{
    protected $group = 'RBAC';
    protected $name = 'rbac:manage';
    protected $description = 'Manage RBAC roles, permissions, and user assignments';

    protected $usage = 'rbac:manage <action> [arguments]';
    protected $arguments = [
        'action' => 'Action to perform: list-roles, list-permissions, show-matrix, assign-role, remove-role, user-info',
    ];

    public function run(array $params)
    {
        $action = $params[0] ?? null;

        if ($action === null) {
            $this->showHelp();
            return;
        }

        match ($action) {
            'list-roles' => $this->listRoles(),
            'list-permissions' => $this->listPermissions(),
            'show-matrix' => $this->showMatrix(),
            'assign-role' => $this->assignRole($params),
            'remove-role' => $this->removeRole($params),
            'user-info' => $this->userInfo($params),
            default => $this->showHelp(),
        };
    }

    public function showHelp(): void
    {
        CLI::write('RBAC Management Commands', 'yellow');
        CLI::newLine();
        CLI::write('Usage: php spark rbac:manage <action> [arguments]');
        CLI::newLine();
        CLI::write('Available Actions:', 'yellow');
        CLI::write('  list-roles              - List all available roles');
        CLI::write('  list-permissions        - List all available permissions');
        CLI::write('  show-matrix            - Show role-permission matrix');
        CLI::write('  assign-role <user_id> <role>   - Assign role to user');
        CLI::write('  remove-role <user_id> <role>   - Remove role from user');
        CLI::write('  user-info <user_id>     - Show user\'s roles and permissions');
        CLI::newLine();
    }

    protected function listRoles(): void
    {
        $authGroups = config('AuthGroups');
        
        CLI::write('Available Roles', 'green');
        CLI::newLine();

        $table = [];
        foreach ($authGroups->groups as $role => $info) {
            $table[] = [
                'Role' => $role,
                'Title' => $info['title'] ?? '',
                'Description' => $info['description'] ?? '',
            ];
        }

        CLI::table($table, ['Role', 'Title', 'Description']);
    }

    protected function listPermissions(): void
    {
        $authGroups = config('AuthGroups');
        
        CLI::write('Available Permissions', 'green');
        CLI::newLine();

        $table = [];
        foreach ($authGroups->permissions as $permission => $description) {
            $table[] = [
                'Permission' => $permission,
                'Description' => $description,
            ];
        }

        CLI::table($table, ['Permission', 'Description']);
    }

    protected function showMatrix(): void
    {
        $authGroups = config('AuthGroups');
        
        CLI::write('Role-Permission Matrix', 'green');
        CLI::newLine();

        foreach ($authGroups->matrix as $role => $permissions) {
            CLI::write($role, 'yellow');
            
            if (in_array('*', $permissions, true)) {
                CLI::write('  * (All permissions)', 'cyan');
            } else {
                foreach ($permissions as $permission) {
                    CLI::write("  - {$permission}");
                }
            }
            
            CLI::newLine();
        }
    }

    protected function assignRole(array $params): void
    {
        $userId = $params[1] ?? null;
        $role = $params[2] ?? null;

        if ($userId === null || $role === null) {
            CLI::error('Usage: php spark rbac:manage assign-role <user_id> <role>');
            return;
        }

        // Verify user exists
        $userProvider = auth()->getProvider();
        $user = $userProvider->findById($userId);

        if ($user === null) {
            CLI::error("User with ID {$userId} not found");
            return;
        }

        // Verify role exists
        $authGroups = config('AuthGroups');
        if (!isset($authGroups->groups[$role])) {
            CLI::error("Role '{$role}' does not exist");
            CLI::write('Available roles: ' . implode(', ', array_keys($authGroups->groups)));
            return;
        }

        // Check if user already has role
        if ($user->inGroup($role)) {
            CLI::write("User already has role '{$role}'", 'yellow');
            return;
        }

        // Assign role
        $user->addGroup($role);

        CLI::write("Role '{$role}' assigned to user {$user->username} (ID: {$userId})", 'green');
    }

    protected function removeRole(array $params): void
    {
        $userId = $params[1] ?? null;
        $role = $params[2] ?? null;

        if ($userId === null || $role === null) {
            CLI::error('Usage: php spark rbac:manage remove-role <user_id> <role>');
            return;
        }

        // Verify user exists
        $userProvider = auth()->getProvider();
        $user = $userProvider->findById($userId);

        if ($user === null) {
            CLI::error("User with ID {$userId} not found");
            return;
        }

        // Check if user has role
        if (!$user->inGroup($role)) {
            CLI::write("User does not have role '{$role}'", 'yellow');
            return;
        }

        // Remove role
        $user->removeGroup($role);

        CLI::write("Role '{$role}' removed from user {$user->username} (ID: {$userId})", 'green');
    }

    protected function userInfo(array $params): void
    {
        $userId = $params[1] ?? null;

        if ($userId === null) {
            CLI::error('Usage: php spark rbac:manage user-info <user_id>');
            return;
        }

        // Get user
        $userProvider = auth()->getProvider();
        $user = $userProvider->findById($userId);

        if ($user === null) {
            CLI::error("User with ID {$userId} not found");
            return;
        }

        CLI::write("User Information", 'green');
        CLI::newLine();
        CLI::write("ID: {$user->id}");
        CLI::write("Username: {$user->username}");
        CLI::newLine();

        // Get roles
        $roles = $user->getGroups();
        CLI::write("Roles:", 'yellow');
        if (empty($roles)) {
            CLI::write("  No roles assigned");
        } else {
            foreach ($roles as $role) {
                CLI::write("  - {$role}");
            }
        }
        CLI::newLine();

        // Get permissions
        $rbac = service('rbac');
        $permissions = $rbac->getUserPermissions($user);
        CLI::write("Permissions:", 'yellow');
        if (empty($permissions)) {
            CLI::write("  No permissions");
        } else {
            foreach ($permissions as $permission) {
                CLI::write("  - {$permission}");
            }
        }
        CLI::newLine();

        // Department info
        $department = $rbac->getUserDepartment($user);
        if ($department !== null) {
            CLI::write("Department: {$department}", 'cyan');
        }

        // Special flags
        if ($rbac->isManager($user)) {
            CLI::write("Manager: Yes", 'cyan');
        }

        if ($rbac->canAssignTasks($user)) {
            CLI::write("Can Assign Tasks: Yes", 'cyan');
        }
    }
}
