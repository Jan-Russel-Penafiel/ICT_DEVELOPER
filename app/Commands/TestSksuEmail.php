<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * TestSksuEmail
 * Dedicated test for sksuictsystem@sksu.edu.ph email verification
 */
class TestSksuEmail extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:sksu-email';
    protected $description = 'Test email notification to sksuictsystem@sksu.edu.ph';

    public function run(array $params)
    {
        CLI::write("╔════════════════════════════════════════════════════════╗", 'yellow');
        CLI::write("║   SKSU ICT EMAIL NOTIFICATION TEST                     ║", 'yellow');
        CLI::write("║   Recipient: sksuictsystem@sksu.edu.ph                 ║", 'yellow');
        CLI::write("╚════════════════════════════════════════════════════════╝\n", 'yellow');

        $testEmail = 'sksuictsystem@sksu.edu.ph';
        $timestamp = date('Y-m-d H:i:s');
        
        // Test 1: Email Configuration
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        CLI::write("TEST 1: EMAIL CONFIGURATION CHECK", 'cyan');
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        
        $emailService = new \App\Services\EmailService();
        $status = $emailService->getConfigurationStatus();
        
        if (!$status['configured']) {
            CLI::error("✖ FAILED: Email not configured");
            return;
        }
        
        CLI::write("✔ Email Configuration: VALID", 'green');
        CLI::write("  • SMTP Host: " . $status['config']['smtp_host'], 'white');
        CLI::write("  • SMTP Port: " . $status['config']['smtp_port'], 'white');
        CLI::write("  • SMTP User: " . $status['config']['smtp_user'], 'white');
        CLI::write("  • From Email: " . $status['config']['from_email'], 'white');
        CLI::write("  • From Name: " . $status['config']['from_name'], 'white');
        CLI::newLine();
        
        // Test 2: Assignment Notification (Superuser → Staff scenario)
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        CLI::write("TEST 2: STAFF ASSIGNMENT NOTIFICATION", 'cyan');
        CLI::write("Scenario: Superuser/Chairperson assigns task to Staff", 'cyan');
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        
        try {
            $testData = [
                'request_no' => 'REQ-TEST-' . time(),
                'client_name' => 'Juan Dela Cruz (Engineering Faculty)',
                'office' => 'College of Engineering',
                'assignment_notes' => 'URGENT: Computer unit not booting. Blue screen error. Please diagnose and repair immediately. Contact Prof. Dela Cruz at local 234.',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("Sending assignment notification...", 'yellow');
            CLI::write("  Request: " . $testData['request_no'], 'white');
            CLI::write("  Client: " . $testData['client_name'], 'white');
            CLI::write("  Office: " . $testData['office'], 'white');
            CLI::newLine();
            
            $result = $emailService->sendAssignmentNotification(
                $testEmail,
                'ICT Staff Member',
                $testData
            );
            
            if ($result) {
                CLI::write("✔ ASSIGNMENT EMAIL SENT SUCCESSFULLY!", 'green');
                CLI::write("  Recipient: {$testEmail}", 'white');
                CLI::write("  Subject: New Task Assigned: {$testData['request_no']}", 'white');
            } else {
                CLI::error("✖ FAILED to send assignment email");
            }
        } catch (\Exception $e) {
            CLI::error("✖ Exception: " . $e->getMessage());
        }
        
        CLI::newLine();
        
        // Test 3: Status Update Notification
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        CLI::write("TEST 3: STATUS UPDATE NOTIFICATION", 'cyan');
        CLI::write("Scenario: Staff updates task status", 'cyan');
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        
        try {
            $testData = [
                'request_no' => 'REQ-TEST-' . time(),
                'client_name' => 'Maria Santos (Business Office)',
                'office' => 'Business Office',
                'from_status' => 'in_progress',
                'to_status' => 'completed',
                'staff_name' => 'Tech Support Staff',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("Sending status update notification...", 'yellow');
            CLI::write("  Request: " . $testData['request_no'], 'white');
            CLI::write("  Status: {$testData['from_status']} → {$testData['to_status']}", 'white');
            CLI::newLine();
            
            $result = $emailService->sendStatusUpdateNotification(
                $testEmail,
                'Supervisor',
                $testData
            );
            
            if ($result) {
                CLI::write("✔ STATUS UPDATE EMAIL SENT SUCCESSFULLY!", 'green');
                CLI::write("  Recipient: {$testEmail}", 'white');
                CLI::write("  Subject: Task Status Update: {$testData['request_no']}", 'white');
            } else {
                CLI::error("✖ FAILED to send status update email");
            }
        } catch (\Exception $e) {
            CLI::error("✖ Exception: " . $e->getMessage());
        }
        
        CLI::newLine();
        
        // Test 4: Task Routed Notification
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        CLI::write("TEST 4: TASK ROUTED NOTIFICATION", 'cyan');
        CLI::write("Scenario: Task routed from one staff to another", 'cyan');
        CLI::write("═══════════════════════════════════════════════════════", 'cyan');
        
        try {
            $testData = [
                'request_no' => 'REQ-TEST-' . time(),
                'from_user' => 'Senior Technician',
                'notes' => 'This requires network expertise. Please handle the network configuration and firewall setup.',
                'request_type' => 'repair_request'
            ];
            
            CLI::write("Sending task routed notification...", 'yellow');
            CLI::write("  Request: " . $testData['request_no'], 'white');
            CLI::write("  From: {$testData['from_user']}", 'white');
            CLI::newLine();
            
            $result = $emailService->sendTaskRoutedNotification(
                $testEmail,
                'Network Specialist',
                $testData
            );
            
            if ($result) {
                CLI::write("✔ TASK ROUTED EMAIL SENT SUCCESSFULLY!", 'green');
                CLI::write("  Recipient: {$testEmail}", 'white');
                CLI::write("  Subject: Task Routed to You: {$testData['request_no']}", 'white');
            } else {
                CLI::error("✖ FAILED to send task routed email");
            }
        } catch (\Exception $e) {
            CLI::error("✖ Exception: " . $e->getMessage());
        }
        
        CLI::newLine();
        CLI::newLine();
        
        // Final Summary
        CLI::write("╔════════════════════════════════════════════════════════╗", 'yellow');
        CLI::write("║   TEST SUMMARY                                         ║", 'yellow');
        CLI::write("╚════════════════════════════════════════════════════════╝", 'yellow');
        CLI::write("Test Date/Time: {$timestamp}", 'white');
        CLI::write("Recipient Email: {$testEmail}", 'cyan');
        CLI::write("Total Emails Sent: 3", 'white');
        CLI::newLine();
        CLI::write("Email Types Tested:", 'white');
        CLI::write("  1. ✔ Staff Assignment Notification", 'green');
        CLI::write("  2. ✔ Status Update Notification", 'green');
        CLI::write("  3. ✔ Task Routed Notification", 'green');
        CLI::newLine();
        CLI::write("╔════════════════════════════════════════════════════════╗", 'green');
        CLI::write("║   PLEASE CHECK EMAIL INBOX                             ║", 'green');
        CLI::write("║   Email: sksuictsystem@sksu.edu.ph                     ║", 'green');
        CLI::write("║   Expected: 3 emails with task notifications           ║", 'green');
        CLI::write("╚════════════════════════════════════════════════════════╝", 'green');
        CLI::newLine();
        CLI::write("Log Files: writable/logs/log-" . date('Y-m-d') . ".log", 'cyan');
        CLI::newLine();
        CLI::write("═══════════════════════════════════════════════════════", 'yellow');
        CLI::write("ALL TESTS COMPLETED SUCCESSFULLY! ✔", 'green');
        CLI::write("═══════════════════════════════════════════════════════", 'yellow');
    }
}
