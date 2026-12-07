<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Verify SuperStaff Account
 * 
 * Displays comprehensive information about the SuperStaff account including
 * credentials, groups, permissions, and profile details.
 */
class VerifySuperstaff extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'superstaff:verify';
    protected $description = 'Verify SuperStaff account configuration and permissions';
    protected $usage       = 'superstaff:verify';

    public function run(array $params): int
    {
        $db = db_connect();
        
        CLI::write('═══════════════════════════════════════════════', 'cyan');
        CLI::write('   SuperStaff Account Verification', 'cyan');
        CLI::write('═══════════════════════════════════════════════', 'cyan');
        CLI::newLine();
        
        // Find the superstaff user
        $query = $db->query("
            SELECT u.id, u.username, u.active, 
                   i.secret AS email,
                   GROUP_CONCAT(gu.group SEPARATOR ', ') AS groups,
                   sp.campus_id, sp.supervisor_user_id
            FROM users u
            LEFT JOIN auth_identities i ON i.user_id = u.id AND i.type = 'email_password'
            LEFT JOIN auth_groups_users gu ON gu.user_id = u.id
            LEFT JOIN staff_profiles sp ON sp.user_id = u.id
            WHERE u.username = 'superstaff' AND u.deleted_at IS NULL
            GROUP BY u.id, u.username, u.active, i.secret, sp.campus_id, sp.supervisor_user_id
        ");
        
        $result = $query->getRow();
        
        if ($result === null) {
            CLI::error('✗ SuperStaff account not found!');
            CLI::newLine();
            CLI::write('To create the account, run:', 'yellow');
            CLI::write('  php spark db:seed SuperStaffSeeder', 'white');
            return 1;
        }
        
        // Display account details
        CLI::write('✓ Account Found', 'green');
        CLI::newLine();
        
        CLI::write('Account Details:', 'yellow');
        CLI::write("  User ID:      {$result->id}");
        CLI::write("  Username:     {$result->username}");
        CLI::write("  Email:        {$result->email}");
        CLI::write("  Active:       " . ($result->active ? CLI::color('Yes', 'green') : CLI::color('No', 'red')));
        CLI::write("  Groups:       {$result->groups}");
        CLI::write("  Campus:       " . ($result->campus_id ? "Campus ID {$result->campus_id}" : CLI::color('All Campuses', 'green')));
        CLI::write("  Supervisor:   " . ($result->supervisor_user_id ? "User ID {$result->supervisor_user_id}" : CLI::color('No Supervisor (Top Level)', 'green')));
        
        CLI::newLine();
        
        // Check permissions
        CLI::write('Permissions Analysis:', 'yellow');
        
        $authGroups = config('AuthGroups');
        $groups = array_filter(array_map('trim', explode(',', $result->groups)));
        $allPermissions = [];
        $hasWildcard = false;
        
        foreach ($groups as $group) {
            if (isset($authGroups->matrix[$group])) {
                $permissions = $authGroups->matrix[$group];
                
                if (in_array('*', $permissions, true)) {
                    CLI::write("  Group '{$group}': " . CLI::color('ALL PERMISSIONS (*)', 'green'));
                    $hasWildcard = true;
                } else {
                    CLI::write("  Group '{$group}': " . count($permissions) . ' permissions', 'white');
                    foreach ($permissions as $permission) {
                        $allPermissions[$permission] = true;
                    }
                }
            }
        }
        
        CLI::newLine();
        
        if ($hasWildcard) {
            CLI::write('✓ SuperStaff has FULL SYSTEM ACCESS', 'green');
        } else {
            CLI::write("✓ Total unique permissions: " . count($allPermissions), 'green');
            CLI::newLine();
            CLI::write('Permission Categories:', 'yellow');
            
            $categories = [
                'Repairs' => ['repairs.manage', 'repairs.view', 'repairs.update', 'repairs.delete'],
                'Tasks' => ['tasks.assign', 'tasks.view', 'tasks.manage', 'tasks.route'],
                'Staff' => ['staff.manage', 'staff.view', 'staff.create', 'staff.update', 'staff.delete'],
                'Reports' => ['reports.view', 'reports.export'],
                'Audit' => ['audit.view'],
                'Notifications' => ['notifications.view', 'notifications.manage'],
            ];
            
            foreach ($categories as $category => $perms) {
                $hasPerms = array_filter($perms, fn($p) => isset($allPermissions[$p]));
                if (! empty($hasPerms)) {
                    CLI::write("  {$category}: " . CLI::color(count($hasPerms) . '/' . count($perms), 'green'));
                }
            }
        }
        
        CLI::newLine();
        
        // Compare with Chief - Information Communication Technology or Chief - Management Information System
        CLI::write('Role Comparison:', 'yellow');
        
        $chiefIctPermissions = $authGroups->matrix['chief_ict'] ?? [];
        $chiefMisPermissions = $authGroups->matrix['chief_mis'] ?? [];
        $superstaffPerms = $authGroups->matrix['superstaff'] ?? [];
        
        CLI::write('  Chief - Information Communication Technology:  ' . count($chiefIctPermissions) . ' permissions');
        CLI::write('  Chief - Management Information System:  ' . count($chiefMisPermissions) . ' permissions');
        CLI::write('  SuperStaff:       ' . CLI::color(count($superstaffPerms) . ' permissions', 'green'));
        
        $extraPerms = array_diff($superstaffPerms, $chiefIctPermissions, $chiefMisPermissions);
        if (! empty($extraPerms)) {
            CLI::write('  Extra permissions: ' . CLI::color(implode(', ', $extraPerms), 'cyan'));
        }
        
        CLI::newLine();
        CLI::write('═══════════════════════════════════════════════', 'cyan');
        CLI::write('✓ Verification Complete', 'green');
        CLI::write('═══════════════════════════════════════════════', 'cyan');
        CLI::newLine();
        
        // Security reminder
        CLI::write('⚠️  Security Reminders:', 'yellow');
        CLI::write('  • Change default password immediately');
        CLI::write('  • Review audit logs regularly');
        CLI::write('  • Restrict access to authorized personnel only');
        CLI::newLine();
        
        return 0;
    }
}
