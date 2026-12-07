<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Add SuperStaff Role Support
 * 
 * Adds the superstaff group to the auth_groups table if using database-stored groups.
 * This role combines the Chief - Information Communication Technology and Chief - Management Information System permissions.
 * 
 * Note: If using config-based groups (default), this migration is informational only.
 */
class AddSuperstaffRole extends Migration
{
    public function up(): void
    {
        // Check if auth_groups table exists (Shield can use config or database storage)
        if (! $this->db->tableExists('auth_groups')) {
            log_message('info', 'auth_groups table does not exist - using config-based groups (AuthGroups.php)');
            return;
        }
        
        // Check if superstaff group already exists
        $builder = $this->db->table('auth_groups');
        $existing = $builder->where('group', 'superstaff')->get()->getRow();
        
        if ($existing === null) {
            // Insert superstaff group
            $builder->insert([
                'group'       => 'superstaff',
                'title'       => 'Super Staff',
                'description' => 'Combined Chief - Information Communication Technology and Chief - Management Information System permissions.',
            ]);
            
            log_message('info', 'SuperStaff group added to auth_groups table');
        } else {
            log_message('info', 'SuperStaff group already exists in auth_groups table');
        }
        
        // Note: The superstaff group is defined in Config/AuthGroups.php
        // This migration is for systems that use database-stored groups
    }
    
    public function down(): void
    {
        // Check if auth_groups table exists
        if (! $this->db->tableExists('auth_groups')) {
            return;
        }
        
        // Remove superstaff group
        $builder = $this->db->table('auth_groups');
        $builder->where('group', 'superstaff')->delete();
        
        log_message('info', 'SuperStaff group removed from auth_groups table');
    }
}
