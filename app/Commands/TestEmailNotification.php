<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestEmailNotification extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:email-notification';
    protected $description = 'Test real-time email notification system';

    public function run(array $params)
    {
        CLI::write("Testing Real-Time Email Notification System", 'yellow');
        CLI::write("==========================================\n");

        // Test 1: Check if users have email addresses
        CLI::write("1. Checking user email addresses...", 'yellow');
        $userModel = auth()->getProvider();
        $user = $userModel->findById(1); // Get user ID 1

        if ($user === null) {
            CLI::error("   User ID 1 not found");
            return;
        }

        $userEmail = $user->getEmail();
        $userName = $user->username ?? 'Unknown';

        CLI::write("   User ID 1: {$userName}");
        CLI::write("   Email: " . ($userEmail ? $userEmail : "NO EMAIL") . "\n");

        if (!$userEmail) {
            CLI::error("   User has no email address!");
            return;
        }

        // Test 2: Check email configuration
        CLI::write("2. Checking email configuration...", 'yellow');
        $emailService = new \App\Services\EmailService();
        $status = $emailService->getConfigurationStatus();

        CLI::write("   Configured: " . ($status['configured'] ? 'Yes' : 'No'));
        CLI::write("   SMTP Host: " . $status['config']['smtp_host']);
        CLI::write("   SMTP Port: " . $status['config']['smtp_port']);
        CLI::write("   From Email: " . $status['config']['from_email']);
        
        // Check centralized email
        $emailConfig = config('Email');
        if (!empty($emailConfig->centralizedNotificationEmail)) {
            CLI::write("   📧 Centralized Email: " . $emailConfig->centralizedNotificationEmail, 'green');
            CLI::write("   ℹ️  All notifications will be sent to this address", 'cyan');
        } else {
            CLI::write("   Individual user emails will be used", 'yellow');
        }
        CLI::newLine();

        if (!$status['configured']) {
            CLI::error("   Email is not configured. Please update your .env file.");
            return;
        }

        // Test 3: Try sending a test email directly
        CLI::write("3. Testing direct email sending to sksuictsystem@sksu.edu.ph...", 'yellow');

        try {
            $testEmail = 'sksuictsystem@sksu.edu.ph';
            
            $testData = [
                'request_no' => 'TEST-' . time(),
                'client_name' => 'Test Client',
                'office' => 'Test Office',
                'assignment_notes' => 'This is a test notification to verify real-time email sending.',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("   Sending test assignment notification email...");
            $result = $emailService->sendAssignmentNotification($testEmail, 'Test User', $testData);
            
            if ($result) {
                CLI::write("   ✅ Email sent successfully to: {$testEmail}", 'green');
                CLI::write("   Check your email inbox at {$testEmail}", 'cyan');
                CLI::write("   Also check the logs at writable/logs/", 'cyan');
            } else {
                CLI::error("   ❌ Failed to send email");
                CLI::write("   Check the logs at writable/logs/ for details", 'yellow');
            }
        } catch (\Exception $e) {
            CLI::error("   Exception: " . $e->getMessage());
        }

        CLI::newLine();
        CLI::write("Test complete!", 'green');
    }
}
