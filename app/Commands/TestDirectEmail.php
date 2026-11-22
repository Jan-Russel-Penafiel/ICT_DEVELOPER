<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestDirectEmail extends BaseCommand
{
    protected $group       = 'Test';
    protected $name        = 'test:direct-email';
    protected $description = 'Send direct test email to verify delivery';

    public function run(array $params)
    {
        CLI::write("Testing Direct Email Delivery", 'yellow');
        CLI::write("==============================\n", 'yellow');

        $testEmail = 'sksuictsystem@sksu.edu.ph';
        
        CLI::write("Sending test email to: {$testEmail}", 'cyan');
        CLI::newLine();
        
        $emailService = new \App\Services\EmailService();
        
        // Check if configured
        if (!$emailService->isConfigured()) {
            CLI::error("Email not configured!");
            return;
        }
        
        CLI::write("Email Configuration: OK", 'green');
        
        // Send very simple test
        $result = $emailService->testEmailConfiguration($testEmail);
        
        if ($result['success']) {
            CLI::write("\n✔ Email sent successfully!", 'green');
            CLI::write("Message: " . $result['message'], 'white');
            CLI::newLine();
            CLI::write("IMPORTANT: Check these locations:", 'yellow');
            CLI::write("1. Inbox: sksuictsystem@sksu.edu.ph", 'white');
            CLI::write("2. Spam/Junk folder", 'white');
            CLI::write("3. All Mail folder", 'white');
            CLI::write("4. Promotions/Social tabs (if using Gmail tabs)", 'white');
            CLI::newLine();
            CLI::write("Subject line to look for:", 'cyan');
            CLI::write("'Test Email - SKSU ICT Notification System'", 'white');
            CLI::newLine();
            CLI::write("From address:", 'cyan');
            CLI::write("SKSU ICT Service Management <noreply@sksu.edu.ph>", 'white');
        } else {
            CLI::error("\n✖ Email sending failed!");
            CLI::write("Error: " . $result['message'], 'red');
            if ($result['debugger']) {
                CLI::write("Debug: " . $result['debugger'], 'red');
            }
        }
        
        CLI::newLine();
        CLI::write("Check logs: writable/logs/log-" . date('Y-m-d') . ".log", 'cyan');
    }
}
