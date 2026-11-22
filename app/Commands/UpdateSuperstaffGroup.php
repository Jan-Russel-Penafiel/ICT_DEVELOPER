<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Update SuperStaff Account Group
 * 
 * Updates the existing SuperStaff account from dual groups (mit_chairperson, mis_chairperson)
 * to the new unified superstaff group.
 */
class UpdateSuperstaffGroup extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'superstaff:update-group';
    protected $description = 'Update SuperStaff account to use the new superstaff group';
    protected $usage       = 'superstaff:update-group';

    public function run(array $params): int
    {
        CLI::write('Updating SuperStaff account groups...', 'yellow');
        
        $db = db_connect();
        
        // Find the superstaff user
        $user = $db->table('users')
            ->where('username', 'superstaff')
            ->where('deleted_at', null)
            ->get()
            ->getRow();
        
        if ($user === null) {
            CLI::error('SuperStaff user not found!');
            return 1;
        }
        
        CLI::write("Found SuperStaff user (ID: {$user->id})", 'green');
        
        // Get current groups
        $currentGroups = $db->table('auth_groups_users')
            ->where('user_id', $user->id)
            ->get()
            ->getResultArray();
        
        CLI::write('Current groups: ' . implode(', ', array_column($currentGroups, 'group')));
        
        // Begin transaction
        $db->transBegin();
        
        try {
            // Remove old groups
            $db->table('auth_groups_users')->where('user_id', $user->id)->delete();
            CLI::write('Removed old group assignments', 'yellow');
            
            // Add superstaff group
            $db->table('auth_groups_users')->insert([
                'user_id'    => $user->id,
                'group'      => 'superstaff',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            
            $db->transCommit();
            CLI::write('Added superstaff group', 'green');
            
        } catch (\Throwable $e) {
            $db->transRollback();
            CLI::error('Failed to update groups: ' . $e->getMessage());
            return 1;
        }
        
        // Verify the update
        $newGroups = $db->query("
            SELECT GROUP_CONCAT(gu.group SEPARATOR ', ') as groups
            FROM auth_groups_users gu
            WHERE gu.user_id = ?
            GROUP BY gu.user_id
        ", [$user->id])->getRow();
        
        CLI::newLine();
        CLI::write('══════════════════════════════════════', 'green');
        CLI::write('Updated groups: ' . ($newGroups ? $newGroups->groups : 'None'), 'green');
        CLI::write('══════════════════════════════════════', 'green');
        CLI::write('Update complete!', 'green');
        
        return 0;
    }
}
