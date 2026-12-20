<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\EmailService;

/**
 * EmailTestController
 * Test email configuration and send test emails
 */
final class EmailTestController extends BaseController
{
    /**
     * Show email test page
     */
    public function index(): string
    {
        // Accessible to all authenticated staff
        if (!auth()->loggedIn()) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        $emailService = new EmailService();
        $configStatus = $emailService->getConfigurationStatus();

        return view('staff/email_test', [
            'configStatus' => $configStatus
        ]);
    }

    /**
     * Send test email
     */
    public function sendTest(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Accessible to all authenticated staff
        if (!auth()->loggedIn()) {
            return redirect()->to('/login')->with('error', 'Please log in to access this page.');
        }

        $testEmail = $this->request->getPost('email');

        if (empty($testEmail)) {
            return redirect()->back()->with('error', 'Please provide an email address.');
        }

        if (strlen($testEmail) > 254 || ! filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Invalid email address.');
        }

        $emailService = new EmailService();
        
        // Check if configured before sending
        if (!$emailService->isConfigured()) {
            return redirect()->back()->with('error', 'Email service is not properly configured. Please update your .env file with valid SMTP credentials (SMTPUser and SMTPPass).');
        }

        $result = $emailService->testEmailConfiguration($testEmail);

        if ($result['success']) {
            return redirect()->back()->with('success', 'Test email sent successfully! Check your inbox at ' . $testEmail);
        }

        if (! empty($result['debugger'])) {
            log_message('error', 'Email test debugger output: {debug}', ['debug' => $result['debugger']]);
        }

        return redirect()->back()->with('error', 'Failed to send test email. Check server logs for SMTP diagnostic details.');
    }
}
