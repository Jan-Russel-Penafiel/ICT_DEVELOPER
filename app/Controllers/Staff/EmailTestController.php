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
        // Only superusers can access this
        if (!auth()->user()->inGroup('superuser')) {
            return redirect()->to('/staff/dashboard')->with('error', 'Unauthorized access.');
        }

        return view('staff/email_test');
    }

    /**
     * Send test email
     */
    public function sendTest(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Only superusers can access this
        if (!auth()->user()->inGroup('superuser')) {
            return redirect()->to('/staff/dashboard')->with('error', 'Unauthorized access.');
        }

        $testEmail = $this->request->getPost('email');

        if (empty($testEmail)) {
            return redirect()->back()->with('error', 'Please provide an email address.');
        }

        if (!filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Invalid email address.');
        }

        $emailService = new EmailService();
        $result = $emailService->testEmailConfiguration($testEmail);

        if ($result['success']) {
            return redirect()->back()->with('success', 'Test email sent successfully! Check your inbox.');
        }

        $errorMessage = $result['message'];
        if ($result['debugger']) {
            $errorMessage .= "\n\nDebugger:\n" . $result['debugger'];
        }

        return redirect()->back()->with('error', $errorMessage);
    }
}
