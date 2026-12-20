<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\EmailService;

/**
 * EmailDiagnosticsController
 * Comprehensive email diagnostics and testing
 */
final class EmailDiagnosticsController extends BaseController
{
    /**
     * Run comprehensive email diagnostics
     */
    public function index(): string
    {
        // No permission restriction - accessible to all authenticated staff
        if (!auth()->loggedIn()) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        $emailService = new EmailService();
        $diagnostics = $this->runDiagnostics($emailService);

        return view('staff/email_diagnostics', [
            'diagnostics' => $diagnostics
        ]);
    }

    /**
     * Run all diagnostic checks
     */
    private function runDiagnostics(EmailService $emailService): array
    {
        $results = [
            'config_status' => $emailService->getConfigurationStatus(),
            'phpmailer_installed' => class_exists('\PHPMailer\PHPMailer\PHPMailer'),
            'phpmailer_version' => class_exists('\PHPMailer\PHPMailer\PHPMailer') ? \PHPMailer\PHPMailer\PHPMailer::VERSION : 'Not installed',
            'smtp_functions' => [
                'fsockopen' => function_exists('fsockopen'),
                'stream_socket_client' => function_exists('stream_socket_client'),
                'openssl' => extension_loaded('openssl'),
            ],
            'php_version' => PHP_VERSION,
            'environment' => ENVIRONMENT,
            'writable_logs' => is_writable(WRITEPATH . 'logs'),
        ];

        // Test SMTP connection if configured
        if ($results['config_status']['configured']) {
            $results['smtp_connection'] = $this->testSmtpConnection($results['config_status']['config']);
        } else {
            $results['smtp_connection'] = [
                'success' => false,
                'message' => 'Email not configured'
            ];
        }

        return $results;
    }

    /**
     * Test SMTP connection without sending email
     */
    private function testSmtpConnection(array $config): array
    {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['smtp_user'];
            $mail->Password = env('email.SMTPPass', '');
            $mail->SMTPSecure = $config['smtp_crypto'] === 'ssl' ? 
                \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : 
                \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $config['smtp_port'];
            $mail->Timeout = 10;

            // Try to connect
            if ($mail->smtpConnect()) {
                $mail->smtpClose();
                return [
                    'success' => true,
                    'message' => 'Successfully connected to SMTP server'
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to connect to SMTP server'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send test notification emails (all types)
     */
    public function testAllNotifications(): \CodeIgniter\HTTP\RedirectResponse
    {
        // No permission restriction - accessible to all authenticated staff
        if (!auth()->loggedIn()) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        $testEmail = $this->request->getPost('email');

        if (empty($testEmail) || strlen($testEmail) > 254 || ! filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Invalid email address.');
        }

        $emailService = new EmailService();

        if (!$emailService->isConfigured()) {
            return redirect()->back()->with('error', 'Email service is not configured.');
        }

        $results = [];
        
        // Test 1: Assignment Notification
        $assignmentData = [
            'request_no' => 'TEST-ASSIGN-001',
            'client_name' => 'Test Client',
            'office' => 'Test Office',
            'assignment_notes' => 'This is a test assignment notification.',
            'request_type' => 'repair_request'
        ];
        $results['assignment'] = $emailService->sendAssignmentNotification($testEmail, 'Test User', $assignmentData);

        // Test 2: Status Update Notification
        $statusData = [
            'request_no' => 'TEST-STATUS-001',
            'client_name' => 'Test Client',
            'office' => 'Test Office',
            'from_status' => 'pending',
            'to_status' => 'in_progress',
            'staff_name' => 'Test Staff Member',
            'request_type' => 'repair_request'
        ];
        $results['status_update'] = $emailService->sendStatusUpdateNotification($testEmail, 'Test User', $statusData);

        // Test 3: Task Routed Notification
        $routedData = [
            'request_no' => 'TEST-ROUTED-001',
            'from_user' => 'Test Sender',
            'notes' => 'This task has been routed to you for review.',
            'request_type' => 'repair_request'
        ];
        $results['task_routed'] = $emailService->sendTaskRoutedNotification($testEmail, 'Test User', $routedData);

        $successCount = array_sum($results);
        $totalTests = count($results);

        if ($successCount === $totalTests) {
            return redirect()->back()->with('success', "All {$totalTests} test emails sent successfully to {$testEmail}! Check your inbox.");
        } elseif ($successCount > 0) {
            return redirect()->back()->with('warning', "Sent {$successCount} out of {$totalTests} test emails. Some failed - check logs for details.");
        } else {
            return redirect()->back()->with('error', "All test emails failed to send. Check your email configuration and logs.");
        }
    }
}
