<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Entities\User;

/**
 * Reset SuperStaff Password
 * 
 * Resets the SuperStaff account password to a specified value.
 * Use with caution - for development/testing purposes.
 */
class ResetSuperstaffPassword extends BaseCommand
{
    protected $group       = 'Database';
    protected $name        = 'superstaff:reset-password';
    protected $description = 'Reset SuperStaff account password';
    protected $usage       = 'superstaff:reset-password [password]';
    
    protected $arguments = [
        'password' => 'New password for SuperStaff account',
    ];

    public function run(array $params): int
    {
        $newPassword = $params[0] ?? '12345678';
        
        CLI::write('Resetting SuperStaff password...', 'yellow');
        CLI::newLine();
        
        $users = model(setting('Auth.userProvider'));
        $user = $users->where('username', 'superstaff')->where('deleted_at', null)->first();
        
        if ($user === null) {
            CLI::error('SuperStaff user not found!');
            return 1;
        }
        
        CLI::write("Found SuperStaff user (ID: {$user->id})", 'green');
        
        try {
            // Update password
            $user->password = $newPassword;
            $users->save($user);
            
            CLI::newLine();
            CLI::write('═══════════════════════════════════════════════', 'green');
            CLI::write('✓ Password Reset Successful', 'green');
            CLI::write('═══════════════════════════════════════════════', 'green');
            CLI::newLine();
            CLI::write('New Credentials:', 'yellow');
            CLI::write("  Username: superstaff", 'white');
            CLI::write("  Password: {$newPassword}", 'white');
            CLI::newLine();
            
            if ($newPassword === '12345678') {
                CLI::write('⚠️  WARNING: This is a weak password!', 'red');
                CLI::write('   Recommended for development/testing only.', 'yellow');
                CLI::write('   Change to a strong password in production.', 'yellow');
            }
            
            CLI::newLine();
            CLI::write('You can now login with these credentials.', 'green');
            CLI::newLine();
            
            return 0;
            
        } catch (\Throwable $e) {
            CLI::error('Failed to reset password: ' . $e->getMessage());
            return 1;
        }
    }
}
