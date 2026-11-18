<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Add Superadmin Role Support
 * Adds the superadmin group to the auth_groups table if using database-stored groups
 * Note: If using config-based groups (default), this migration is informational only
 */
class AddSuperadminRole extends Migration
{
    public function up(): void
    {
        // Check if auth_groups table exists (Shield can use config or database storage)
        if (!$this->db->tableExists('auth_groups')) {
            log_message('info', 'auth_groups table does not exist - using config-based groups (AuthGroups.php)');
            return;
        }

        // Check if superadmin group already exists
        $builder = $this->db->table('auth_groups');
        $existing = $builder->where('group', 'superadmin')->get()->getRow();

        if ($existing === null) {
            // Insert superadmin group
            $builder->insert([
                'group' => 'superadmin',
                'title' => 'Super Administrator',
                'description' => 'Complete system access with all permissions.',
            ]);
            
            log_message('info', 'Superadmin group added to auth_groups table');
        } else {
            log_message('info', 'Superadmin group already exists in auth_groups table');
        }

        // Note: The superadmin group is defined in Config/AuthGroups.php
        // This migration is for systems that use database-stored groups
    }

    public function down(): void
    {
        // Check if auth_groups table exists
        if (!$this->db->tableExists('auth_groups')) {
            return;
        }

        // Remove superadmin group
        $builder = $this->db->table('auth_groups');
        $builder->where('group', 'superadmin')->delete();
        
        log_message('info', 'Superadmin group removed from auth_groups table');
    }
}
