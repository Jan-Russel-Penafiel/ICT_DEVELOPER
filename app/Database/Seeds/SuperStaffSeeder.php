<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Entities\User;

/**
 * SuperStaff Account Seeder
 * 
 * Creates a SuperStaff account with equivalent permissions to:
 * - Superuser MIT (Chief - Information Communication Technology role)
 * - Chief - Management Information System role
 * 
 * This account has full departmental management capabilities including:
 * - Repairs management
 * - Task assignment and management
 * - Staff account management
 * - Audit logs and reporting access
 * - Notifications management
 */
class SuperStaffSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        
        // Default credentials
        $username = 'superstaff';
        $email = 'superstaff@sksu.edu.ph';
        $password = '12345678'; // Simple password for development/testing
        
        // Check if the superstaff user already exists
        $existingUser = db_connect()->table('users')
            ->where('username', $username)
            ->where('deleted_at', null)
            ->get()
            ->getRow();
        
        if ($existingUser !== null) {
            log_message('info', 'SuperStaff account already exists (user_id: {id})', ['id' => $existingUser->id]);
            echo "SuperStaff account already exists (ID: {$existingUser->id})\n";
            return;
        }
        
        // Create the SuperStaff user
        $userProvider = model(setting('Auth.userProvider'));
        
        $user = new User([
            'username' => $username,
            'email'    => $email,
            'password' => $password,
            'active'   => true,
        ]);
        
        try {
            $db = db_connect();
            $db->transBegin();
            
            // Save the user
            $userProvider->save($user);
            $userId = $userProvider->getInsertID();
            
            if ($userId === null) {
                throw new \RuntimeException('Failed to create SuperStaff user.');
            }
            
            // Reload the user to get the full entity
            $user = $userProvider->findById($userId);
            
            if ($user === null) {
                throw new \RuntimeException('Failed to load created SuperStaff user.');
            }
            
            // Add SuperStaff group (combined Chief - Information Communication Technology or Chief - Management Information System permissions)
            $user->addGroup('superstaff');
            
            // Create staff profile entry (no specific campus or supervisor assignment)
            db_connect()->table('staff_profiles')->insert([
                'user_id'            => $userId,
                'campus_id'          => null, // SuperStaff oversees all campuses
                'supervisor_user_id' => null, // SuperStaff reports to no one
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            
            $db->transCommit();
            
            log_message('info', 'SuperStaff account created successfully (user_id: {id})', ['id' => $userId]);
            
            echo "========================================\n";
            echo "SuperStaff Account Created Successfully\n";
            echo "========================================\n";
            echo "User ID:  {$userId}\n";
            echo "Username: {$username}\n";
            echo "Email:    {$email}\n";
            echo "Password: {$password}\n";
            echo "Groups:   superstaff\n";
            echo "\n";
            echo "⚠️  SECURITY NOTICE:\n";
            echo "   Password: 12345678 (simple for development)\n";
            echo "   This account has elevated departmental permissions.\n";
            echo "   Use a strong password in production environments.\n";
            echo "========================================\n";
            
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'SuperStaff account creation failed: {message}', ['message' => $exception->getMessage()]);
            throw new \RuntimeException('SuperStaff account could not be created: ' . $exception->getMessage());
        }
    }
}
