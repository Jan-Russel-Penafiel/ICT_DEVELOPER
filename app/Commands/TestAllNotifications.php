<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * TestAllNotifications
 * Comprehensive test of all notification types (assignment, status update, task routed)
 */
class TestAllNotifications extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:all-notifications';
    protected $description = 'Test all types of email notifications';

    public function run(array $params)
    {
        CLI::write("=================================================", 'yellow');
        CLI::write("   COMPREHENSIVE EMAIL NOTIFICATION TEST", 'yellow');
        CLI::write("=================================================\n", 'yellow');

        // Check email configuration
        CLI::write("1. CHECKING EMAIL CONFIGURATION", 'cyan');
        CLI::write("   " . str_repeat('-', 45));
        
        $emailService = new \App\Services\EmailService();
        $status = $emailService->getConfigurationStatus();
        $emailConfig = config('Email');
        
        if (!$status['configured']) {
            CLI::error("   ✖ Email is NOT configured");
            CLI::write("   Please update your .env file with SMTP credentials\n", 'red');
            return;
        }
        
        CLI::write("   ✔ Email Configuration: VALID", 'green');
        CLI::write("   • SMTP Host: " . $status['config']['smtp_host']);
        CLI::write("   • SMTP Port: " . $status['config']['smtp_port']);
        CLI::write("   • From Email: " . $status['config']['from_email']);
        
        $targetEmail = 'sksuictsystem@sksu.edu.ph';
        if (!empty($emailConfig->centralizedNotificationEmail)) {
            $targetEmail = $emailConfig->centralizedNotificationEmail;
            CLI::write("   • Centralized Email: " . $targetEmail, 'green');
            CLI::write("   ℹ  All notifications will be sent here\n", 'cyan');
        } else {
            CLI::write("   • Mode: Individual user emails\n", 'yellow');
        }

        CLI::newLine();

        // Test 1: Assignment Notification
        CLI::write("2. TESTING ASSIGNMENT NOTIFICATION EMAIL", 'cyan');
        CLI::write("   " . str_repeat('-', 45));
        
        try {
            $testData = [
                'request_no' => 'TEST-ASSIGN-' . time(),
                'client_name' => 'Maria Santos',
                'office' => 'Engineering Office',
                'assignment_notes' => 'Network connectivity issues. Please check the router and switches.',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("   Sending assignment notification...");
            $result = $emailService->sendAssignmentNotification($targetEmail, 'Juan Dela Cruz', $testData);
            
            if ($result) {
                CLI::write("   ✔ Assignment notification sent successfully", 'green');
            } else {
                CLI::error("   ✖ Failed to send assignment notification");
            }
        } catch (\Exception $e) {
            CLI::error("   ✖ Exception: " . $e->getMessage());
        }

        CLI::newLine();

        // Test 2: Status Update Notification
        CLI::write("3. TESTING STATUS UPDATE NOTIFICATION EMAIL", 'cyan');
        CLI::write("   " . str_repeat('-', 45));
        
        try {
            $testData = [
                'request_no' => 'TEST-STATUS-' . time(),
                'client_name' => 'Pedro Reyes',
                'office' => 'Business Office',
                'from_status' => 'pending',
                'to_status' => 'in_progress',
                'staff_name' => 'Jose Garcia',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("   Sending status update notification...");
            $result = $emailService->sendStatusUpdateNotification($targetEmail, 'Supervisor Name', $testData);
            
            if ($result) {
                CLI::write("   ✔ Status update notification sent successfully", 'green');
            } else {
                CLI::error("   ✖ Failed to send status update notification");
            }
        } catch (\Exception $e) {
            CLI::error("   ✖ Exception: " . $e->getMessage());
        }

        CLI::newLine();

        // Test 3: Task Routed Notification
        CLI::write("4. TESTING TASK ROUTED NOTIFICATION EMAIL", 'cyan');
        CLI::write("   " . str_repeat('-', 45));
        
        try {
            $testData = [
                'request_no' => 'TEST-ROUTED-' . time(),
                'from_user' => 'Carlos Martinez',
                'notes' => 'This task requires specialized knowledge. Please handle this urgently.',
                'request_type' => 'id_request'
            ];
            
            CLI::write("   Sending task routed notification...");
            $result = $emailService->sendTaskRoutedNotification($targetEmail, 'Ana Lopez', $testData);
            
            if ($result) {
                CLI::write("   ✔ Task routed notification sent successfully", 'green');
            } else {
                CLI::error("   ✖ Failed to send task routed notification");
            }
        } catch (\Exception $e) {
            CLI::error("   ✖ Exception: " . $e->getMessage());
        }

        CLI::newLine();
        CLI::write("=================================================", 'yellow');
        CLI::write("   TEST SUMMARY", 'yellow');
        CLI::write("=================================================", 'yellow');
        CLI::write("   Recipient: " . $targetEmail, 'cyan');
        CLI::write("   Total Test Emails: 3", 'cyan');
        CLI::write("   • Assignment Notification", 'white');
        CLI::write("   • Status Update Notification", 'white');
        CLI::write("   • Task Routed Notification", 'white');
        CLI::newLine();
        CLI::write("   ✔ Please check the email inbox at:", 'green');
        CLI::write("     " . $targetEmail, 'white');
        CLI::newLine();
        CLI::write("   ℹ  Logs are available at:", 'cyan');
        CLI::write("     writable/logs/", 'white');
        CLI::newLine();
        CLI::write("=================================================", 'yellow');
        CLI::write("   ALL TESTS COMPLETED!", 'green');
        CLI::write("=================================================\n", 'yellow');
    }
}
