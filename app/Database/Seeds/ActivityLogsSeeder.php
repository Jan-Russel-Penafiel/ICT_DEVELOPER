<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

final class ActivityLogsSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        
        // Get some user IDs
        $users = $db->table('users')->select('id')->limit(5)->get()->getResultArray();
        
        if (empty($users)) {
            echo "No users found. Please create users first.\n";
            return;
        }
        
        $userIds = array_column($users, 'id');
        
        $modules = ['accounts', 'id_requests', 'resets', 'repairs', 'users', 'settings'];
        $actions = ['created', 'updated', 'deleted', 'viewed', 'exported', 'approved', 'rejected', 'assigned'];
        
        $logs = [];
        
        for ($i = 0; $i < 50; $i++) {
            $module = $modules[array_rand($modules)];
            $action = $actions[array_rand($actions)];
            $userId = $userIds[array_rand($userIds)];
            
            $descriptions = [
                'accounts' => [
                    'created' => 'Created new institutional account batch',
                    'updated' => 'Updated account batch details',
                    'deleted' => 'Archived account batch',
                    'exported' => 'Exported account batch to CSV',
                    'viewed' => 'Viewed account batch details',
                ],
                'id_requests' => [
                    'created' => 'Created new ID request',
                    'updated' => 'Updated ID request status',
                    'approved' => 'Approved ID request for printing',
                    'rejected' => 'Rejected ID request',
                    'viewed' => 'Viewed ID request details',
                ],
                'resets' => [
                    'created' => 'Created password reset ticket',
                    'updated' => 'Updated reset ticket information',
                    'deleted' => 'Archived reset ticket',
                    'assigned' => 'Assigned reset ticket to staff',
                ],
                'repairs' => [
                    'created' => 'Created repair request',
                    'updated' => 'Updated repair status',
                    'assigned' => 'Assigned repair task to technician',
                    'viewed' => 'Viewed repair request details',
                ],
                'users' => [
                    'created' => 'Created new staff account',
                    'updated' => 'Updated staff account information',
                    'deleted' => 'Deleted staff account',
                ],
                'settings' => [
                    'updated' => 'Updated system settings',
                    'viewed' => 'Viewed system settings',
                ],
            ];
            
            $description = $descriptions[$module][$action] ?? ucfirst($action) . ' ' . $module;
            
            $logs[] = [
                'user_id' => $userId,
                'action' => $action,
                'module' => $module,
                'record_id' => rand(1, 100),
                'description' => $description,
                'ip_address' => '192.168.' . rand(1, 255) . '.' . rand(1, 255),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . rand(0, 30) . ' days -' . rand(0, 23) . ' hours')),
            ];
        }
        
        $db->table('activity_logs')->insertBatch($logs);
        
        echo "Inserted " . count($logs) . " activity log records.\n";
    }
}
