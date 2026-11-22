<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestRealNotification extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:real-notification';
    protected $description = 'Test real notification flow (creates notification in DB and sends email)';

    public function run(array $params)
    {
        CLI::write("Testing Real Notification Flow", 'yellow');
        CLI::write("==============================\n");

        // Check email configuration
        CLI::write("1. Checking email configuration...", 'yellow');
        $emailService = new \App\Services\EmailService();
        $status = $emailService->getConfigurationStatus();
        
        $emailConfig = config('Email');
        
        if (!$status['configured']) {
            CLI::error("   Email is not configured. Please update your .env file.");
            return;
        }
        
        CLI::write("   ✅ Email configured");
        
        if (!empty($emailConfig->centralizedNotificationEmail)) {
            CLI::write("   📧 Centralized Email: " . $emailConfig->centralizedNotificationEmail, 'green');
        } else {
            CLI::write("   ⚠️  No centralized email set - will use individual user emails", 'yellow');
        }
        CLI::newLine();

        // Test 2: Create a real notification (this will trigger email)
        CLI::write("2. Creating test notification (will send email)...", 'yellow');

        try {
            $notificationModel = new \App\Models\NotificationModel();
            
            $testData = [
                'request_no' => 'TEST-REAL-' . time(),
                'client_name' => 'John Doe (Test Client)',
                'office' => 'ICT Office',
                'assignment_notes' => 'This is a real notification test. A notification was created in the database and an email was sent via the NotificationModel.',
                'request_type' => 'repair_request'
            ];
            
            // This should create notification AND send email to centralized address
            CLI::write("   Creating assignment notification for user ID 1...");
            $notificationId = $notificationModel->createAssignmentNotification(1, 999, $testData, 'repair_request');
            
            if ($notificationId) {
                CLI::write("   ✅ Notification created in database with ID: {$notificationId}", 'green');
                
                if (!empty($emailConfig->centralizedNotificationEmail)) {
                    CLI::write("   📧 Email sent to centralized address: {$emailConfig->centralizedNotificationEmail}", 'green');
                } else {
                    CLI::write("   📧 Email sent to user's individual email", 'green');
                }
                
                CLI::newLine();
                CLI::write("   Check the following:", 'cyan');
                CLI::write("   1. Email inbox at " . ($emailConfig->centralizedNotificationEmail ?? 'user email'), 'cyan');
                CLI::write("   2. Logs at writable/logs/", 'cyan');
                CLI::write("   3. Database notifications table for ID {$notificationId}", 'cyan');
            } else {
                CLI::error("   ❌ Failed to create notification");
            }
        } catch (\Exception $e) {
            CLI::error("   Exception: " . $e->getMessage());
            CLI::write("   Stack trace: " . $e->getTraceAsString(), 'red');
        }

        CLI::newLine();
        CLI::write("Test complete!", 'green');
    }
}
