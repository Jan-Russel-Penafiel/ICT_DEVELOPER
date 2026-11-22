<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * TestStaffAssignmentEmail
 * Test email notification when Superuser/Chairperson assigns task to staff
 */
class TestStaffAssignmentEmail extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:staff-assignment-email';
    protected $description = 'Test email notification when Superuser/Chairperson assigns task to staff';

    public function run(array $params)
    {
        CLI::write("=======================================================", 'yellow');
        CLI::write("   STAFF ASSIGNMENT EMAIL NOTIFICATION TEST", 'yellow');
        CLI::write("   Testing: Superuser/Chairperson → Staff Email", 'yellow');
        CLI::write("=======================================================\n", 'yellow');

        // Step 1: Check email configuration
        CLI::write("1. CHECKING EMAIL CONFIGURATION", 'cyan');
        CLI::write("   " . str_repeat('-', 50));
        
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
        
        if (!empty($emailConfig->centralizedNotificationEmail)) {
            CLI::write("   • Centralized Email: " . $emailConfig->centralizedNotificationEmail, 'yellow');
            CLI::write("   ℹ  NOTE: Assignment emails will go to STAFF email, not centralized", 'cyan');
        }
        
        CLI::newLine();

        // Step 2: Get staff users with email addresses
        CLI::write("2. CHECKING STAFF USERS WITH EMAIL ADDRESSES", 'cyan');
        CLI::write("   " . str_repeat('-', 50));
        
        // Get active staff users through Shield auth
        $userProvider = auth()->getProvider();
        $allUsers = $userProvider->findAll();
        
        $staffUsers = [];
        foreach ($allUsers as $user) {
            // Check if user is in staff or ict group
            if ($user->inGroup('staff') || $user->inGroup('ict')) {
                $email = $user->getEmail();
                if (!empty($email)) {
                    $staffUsers[] = [
                        'id' => $user->id,
                        'username' => $user->username,
                        'email' => $email
                    ];
                }
            }
        }
        
        if (empty($staffUsers)) {
            CLI::error("   ✖ No staff users found with email addresses");
            CLI::write("   Staff/ICT users need email addresses to receive notifications.", 'yellow');
            return;
        }
        
        CLI::write("   Found " . count($staffUsers) . " staff user(s) with emails:", 'green');
        
        foreach ($staffUsers as $staff) {
            CLI::write("   ✔ User ID {$staff['id']}: {$staff['username']} ({$staff['email']})", 'green');
        }
        
        CLI::newLine();

        // Step 3: Test assignment notification
        CLI::write("3. TESTING ASSIGNMENT NOTIFICATION", 'cyan');
        CLI::write("   " . str_repeat('-', 50));
        
        // Use the first staff with email
        $testStaff = $staffUsers[0];
        
        CLI::write("   Simulating task assignment to:");
        CLI::write("   • Staff: {$testStaff['username']}", 'white');
        CLI::write("   • Email: {$testStaff['email']}", 'white');
        CLI::newLine();
        
        try {
            $emailService = new \App\Services\EmailService();
            
            $testData = [
                'request_no' => 'TEST-ASSIGN-' . time(),
                'client_name' => 'John Doe (Test Client)',
                'office' => 'Engineering Department',
                'assignment_notes' => 'This is a test assignment from Superuser/Chairperson to Staff. Please verify that you received this email at your staff email address.',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("   Sending assignment email directly...");
            $result = $emailService->sendAssignmentNotification(
                $testStaff['email'],
                $testStaff['username'],
                $testData
            );
            
            if ($result) {
                CLI::write("   ✔ Email sent successfully to: {$testStaff['email']}", 'green');
                CLI::newLine();
                CLI::write("   📧 PLEASE CHECK THE STAFF EMAIL INBOX:", 'yellow');
                CLI::write("      {$testStaff['email']}", 'white');
                
                // Also create notification in database
                CLI::newLine();
                CLI::write("   Creating notification in database...");
                $notificationModel = new \App\Models\NotificationModel();
                $notificationId = $notificationModel->createAssignmentNotification(
                    (int)$testStaff['id'],
                    999, // Test request ID
                    $testData,
                    'repair_request'
                );
                
                if ($notificationId) {
                    CLI::write("   ✔ Notification created in database (ID: {$notificationId})", 'green');
                } else {
                    CLI::write("   ⚠ Notification creation failed (but email was sent)", 'yellow');
                }
            } else {
                CLI::error("   ✖ Failed to send email");
            }
        } catch (\Exception $e) {
            CLI::error("   ✖ Exception: " . $e->getMessage());
            CLI::write("   Stack trace: " . $e->getTraceAsString(), 'red');
        }

        CLI::newLine();

        // Step 4: Check logs
        CLI::write("4. LOG FILE CHECK", 'cyan');
        CLI::write("   " . str_repeat('-', 50));
        CLI::write("   Check logs for email sending details:");
        CLI::write("   writable/logs/log-" . date('Y-m-d') . ".log", 'white');
        CLI::newLine();

        // Summary
        CLI::write("=======================================================", 'yellow');
        CLI::write("   TEST SUMMARY", 'yellow');
        CLI::write("=======================================================", 'yellow');
        CLI::write("   Scenario: Superuser/Chairperson assigns task to Staff", 'white');
        CLI::write("   Expected: Email sent to STAFF member's email address", 'white');
        CLI::write("   Staff Email: {$testStaff['email']}", 'cyan');
        CLI::write("   Test Request: {$testData['request_no']}", 'cyan');
        CLI::newLine();
        CLI::write("   ✔ Verify email was received at staff email address", 'green');
        CLI::write("   ✔ Check that email contains task assignment details", 'green');
        CLI::write("   ✔ Confirm sender is: " . $status['config']['from_email'], 'green');
        CLI::newLine();
        CLI::write("=======================================================", 'yellow');
        CLI::write("   TEST COMPLETED!", 'green');
        CLI::write("=======================================================\n", 'yellow');
    }
}
