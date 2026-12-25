<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Config\Email as EmailConfig;

/**
 * EmailService
 * Handles sending email notifications to users using PHPMailer
 */
final class EmailService
{
    private EmailConfig $config;

    public function __construct(?EmailConfig $config = null)
    {
        $this->config = $config ?? config('Email');
    }

    /**
     * Create and configure PHPMailer instance
     */
    private function createMailer(): PHPMailer
    {
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = $this->config->SMTPHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config->SMTPUser;
            $mail->Password   = $this->config->SMTPPass;
            $mail->SMTPSecure = $this->config->SMTPCrypto === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $this->config->SMTPPort;
            $mail->Timeout    = $this->config->SMTPTimeout;

            // Sender
            $mail->setFrom($this->config->fromEmail, $this->config->fromName);
            
            // Content type
            $mail->isHTML($this->config->mailType === 'html');
            $mail->CharSet = $this->config->charset;

            return $mail;
        } catch (Exception $e) {
            log_message('error', 'Failed to configure PHPMailer: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send assignment notification email
     */
    public function sendAssignmentNotification(string $recipientEmail, string $recipientName, array $data): bool
    {
        try {
            log_message('info', "sendAssignmentNotification called for {$recipientEmail}");
            
            $requestNo = $data['request_no'] ?? 'Unknown';
            $clientName = $data['client_name'] ?? $data['student_name'] ?? 'Client';
            $office = $data['office'] ?? $data['campus'] ?? 'Office';
            $notes = $data['assignment_notes'] ?? '';
            $requestType = $data['request_type'] ?? 'task';
            $assignmentStage = $data['assignment_stage'] ?? 'staff';
            $isSupervisorRoute = $assignmentStage === 'supervisor';

            $subject = $isSupervisorRoute
                ? "Request Routed for Supervision: {$requestNo}"
                : "New Task Assigned: {$requestNo}";
            
            $message = $this->buildAssignmentEmailBody(
                $recipientName,
                $requestNo,
                $clientName,
                $office,
                $notes,
                $requestType,
                $assignmentStage
            );

            $result = $this->sendEmail($recipientEmail, $subject, $message);
            
            log_message('info', "sendAssignmentNotification result for {$recipientEmail}: " . ($result ? 'success' : 'failed'));
            
            return $result;
        } catch (\Exception $e) {
            log_message('error', 'Failed to send assignment email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send status update notification email
     */
    public function sendStatusUpdateNotification(string $recipientEmail, string $recipientName, array $data): bool
    {
        try {
            $requestNo = $data['request_no'] ?? 'Unknown';
            $clientName = $data['client_name'] ?? 'Client';
            $office = $data['office'] ?? 'Office';
            $fromStatus = $data['from_status'] ?? 'unknown';
            $toStatus = $data['to_status'] ?? 'unknown';
            $staffName = $data['staff_name'] ?? 'Staff member';
            $requestType = $data['request_type'] ?? 'task';

            $subject = "Task Status Update: {$requestNo}";
            
            $message = $this->buildStatusUpdateEmailBody($recipientName, $requestNo, $clientName, $office, $fromStatus, $toStatus, $staffName, $requestType);

            return $this->sendEmail($recipientEmail, $subject, $message);
        } catch (\Exception $e) {
            log_message('error', 'Failed to send status update email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send a request status update directly to the requester.
     */
    public function sendRequesterStatusUpdateNotification(string $recipientEmail, string $recipientName, array $data): bool
    {
        $requestNumber = (string) ($data['request_no'] ?? 'Unknown');
        $requestNo = htmlspecialchars($requestNumber, ENT_QUOTES, 'UTF-8');
        $requestType = htmlspecialchars($this->formatRequestType((string) ($data['request_type'] ?? 'task')), ENT_QUOTES, 'UTF-8');
        $fromStatus = htmlspecialchars($this->formatStatus((string) ($data['from_status'] ?? 'unknown')), ENT_QUOTES, 'UTF-8');
        $toStatus = htmlspecialchars($this->formatStatus((string) ($data['to_status'] ?? 'unknown')), ENT_QUOTES, 'UTF-8');
        $safeRecipientName = htmlspecialchars($recipientName !== '' ? $recipientName : 'Requester', ENT_QUOTES, 'UTF-8');

        $subject = "Request Status Update: {$requestNumber}";
        $message = <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <h2 style="color: #087b43;">Your request status has been updated</h2>
        <p>Hello <strong>{$safeRecipientName}</strong>,</p>
        <p>The status of your {$requestType} has changed.</p>
        <p><strong>Request number:</strong> {$requestNo}</p>
        <p><strong>Status:</strong> {$fromStatus} &rarr; <strong>{$toStatus}</strong></p>
        <p>This is an automated notification from SKSU ICT Service Management System. Do not reply to this email.</p>
    </div>
</body>
</html>
HTML;

        return $this->sendEmail($recipientEmail, $subject, $message);
    }

    public function sendWrongInputNotification(string $recipientEmail): bool
    {
        $subject = 'Action needed: Student ID information';
        $message = <<<'HTML'
<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <p>Hello,</p>
        <p>We found an issue with the student number in your ID record (it may be missing, invalid, or duplicated). Please contact your campus ID office to verify and correct your information. If you believe this notice is in error, please contact the ID office.</p>
        <p>SKSU ICT</p>
    </div>
</body>
</html>
HTML;

        return $this->sendEmail($recipientEmail, $subject, $message);
    }

    /**
     * Send task routed notification email
     */
    public function sendTaskRoutedNotification(string $recipientEmail, string $recipientName, array $data): bool
    {
        try {
            $requestNo = $data['request_no'] ?? 'Unknown';
            $fromUser = $data['from_user'] ?? 'A staff member';
            $notes = $data['notes'] ?? 'No additional notes provided.';
            $requestType = $data['request_type'] ?? 'task';

            $subject = "Task Routed to You: {$requestNo}";
            
            $message = $this->buildTaskRoutedEmailBody($recipientName, $requestNo, $fromUser, $notes, $requestType);

            return $this->sendEmail($recipientEmail, $subject, $message);
        } catch (\Exception $e) {
            log_message('error', 'Failed to send task routed email: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Core email sending method using PHPMailer
     */
    private function sendEmail(string $to, string $subject, string $message): bool
    {
        // Check if email is configured
        if (!$this->isConfigured()) {
            log_message('warning', 'Email not sent to ' . $to . ': Email service is not properly configured. Please update your .env file with valid SMTP credentials.');
            return false;
        }

        try {
            $subject = trim((string) preg_replace('/[\r\n]+/', ' ', $subject));
            log_message('info', "Attempting to send email to {$to} with subject: {$subject}");
            
            $mail = $this->createMailer();
            
            // Recipient
            $mail->addAddress($to);
            
            // Content
            $mail->Subject = $subject;
            $mail->Body    = $message;
            
            // Alternative plain text body for non-HTML mail clients
            if ($this->config->mailType === 'html') {
                $mail->AltBody = strip_tags($message);
            }

            // Send email
            $mail->send();
            
            log_message('info', "Email sent successfully to {$to}");
            return true;
            
        } catch (Exception $e) {
            $mailErrorInfo = isset($mail) ? $mail->ErrorInfo : 'mailer not initialized';
            log_message('error', "PHPMailer Error: {$mailErrorInfo}");
            log_message('error', 'Email sending exception: ' . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            log_message('error', 'Email sending exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Build assignment email body (HTML)
     */
    private function buildAssignmentEmailBody(
        string $recipientName,
        string $requestNo,
        string $clientName,
        string $office,
        string $notes,
        string $requestType,
        string $assignmentStage
    ): string
    {
        $requestTypeLabel = htmlspecialchars($this->formatRequestType($requestType), ENT_QUOTES, 'UTF-8');
        $safeRecipientName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeRequestNo = htmlspecialchars($requestNo, ENT_QUOTES, 'UTF-8');
        $safeClientName = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
        $safeOffice = htmlspecialchars($office, ENT_QUOTES, 'UTF-8');
        $staffPortalUrl = htmlspecialchars(base_url('staff'), ENT_QUOTES, 'UTF-8');
        $isSupervisorRoute = $assignmentStage === 'supervisor';
        $heading = $isSupervisorRoute ? 'Request Routed for Supervision' : 'New Task Assignment';
        $description = $isSupervisorRoute
            ? 'This request has been routed to you for supervision. Please review the details and assign the work to an appropriate staff member.'
            : "You have been assigned a new {$requestTypeLabel}. Please review the details below:";
        $buttonLabel = $isSupervisorRoute ? 'Review Request' : 'View Task Details';
        $followUp = $isSupervisorRoute
            ? 'Please log in to review the request and assign it to staff under your supervision.'
            : 'Please log in to the staff portal to start working on this task.';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #0056b3; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .details { background-color: white; padding: 15px; margin: 15px 0; border-left: 4px solid #0056b3; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #0056b3; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
        .label { font-weight: bold; color: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>{$heading}</h2>
        </div>
        <div class="content">
            <p>Hello <strong>{$safeRecipientName}</strong>,</p>
            <p>{$description}</p>
            
            <div class="details">
                <p><span class="label">Request No:</span> {$safeRequestNo}</p>
                <p><span class="label">Client/Requester:</span> {$safeClientName}</p>
                <p><span class="label">Office/Campus:</span> {$safeOffice}</p>
                <p><span class="label">Type:</span> {$requestTypeLabel}</p>
                {$this->renderNotes($notes)}
            </div>
            
            <p style="text-align: center;">
                <a href="{$staffPortalUrl}" class="button">{$buttonLabel}</a>
            </p>
            
            <p>{$followUp}</p>
        </div>
        <div class="footer">
            <p>This is an automated notification from SKSU ICT Service Management System.</p>
            <p>Do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Build status update email body (HTML)
     */
    private function buildStatusUpdateEmailBody(string $recipientName, string $requestNo, string $clientName, string $office, string $fromStatus, string $toStatus, string $staffName, string $requestType): string
    {
        $requestTypeLabel = htmlspecialchars($this->formatRequestType($requestType), ENT_QUOTES, 'UTF-8');
        $staffPortalUrl = htmlspecialchars(base_url('staff'), ENT_QUOTES, 'UTF-8');
        $fromStatusLabel = htmlspecialchars($this->formatStatus($fromStatus), ENT_QUOTES, 'UTF-8');
        $toStatusLabel = htmlspecialchars($this->formatStatus($toStatus), ENT_QUOTES, 'UTF-8');
        $safeRecipientName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeRequestNo = htmlspecialchars($requestNo, ENT_QUOTES, 'UTF-8');
        $safeClientName = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
        $safeOffice = htmlspecialchars($office, ENT_QUOTES, 'UTF-8');
        $safeStaffName = htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #28a745; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .details { background-color: white; padding: 15px; margin: 15px 0; border-left: 4px solid #28a745; }
        .status-change { background-color: #fff3cd; padding: 10px; border-radius: 5px; margin: 10px 0; text-align: center; }
        .status { display: inline-block; padding: 5px 15px; border-radius: 3px; font-weight: bold; }
        .status-from { background-color: #ffc107; color: #333; }
        .status-to { background-color: #28a745; color: white; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
        .label { font-weight: bold; color: #28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>📊 Task Status Updated</h2>
        </div>
        <div class="content">
            <p>Hello <strong>{$safeRecipientName}</strong>,</p>
            <p>A task you're supervising has been updated by <strong>{$safeStaffName}</strong>.</p>
            
            <div class="details">
                <p><span class="label">Request No:</span> {$safeRequestNo}</p>
                <p><span class="label">Client/Requester:</span> {$safeClientName}</p>
                <p><span class="label">Office/Campus:</span> {$safeOffice}</p>
                <p><span class="label">Type:</span> {$requestTypeLabel}</p>
                <p><span class="label">Updated By:</span> {$safeStaffName}</p>
            </div>
            
            <div class="status-change">
                <p><strong>Status Changed:</strong></p>
                <span class="status status-from">{$fromStatusLabel}</span>
                <span style="font-size: 20px; margin: 0 10px;">→</span>
                <span class="status status-to">{$toStatusLabel}</span>
            </div>
            
            <p style="text-align: center;">
                <a href="{$staffPortalUrl}" class="button">View Task Details</a>
            </p>
            
            <p>Log in to the staff portal to see the full details and any notes added.</p>
        </div>
        <div class="footer">
            <p>This is an automated notification from SKSU ICT Service Management System.</p>
            <p>Do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Build task routed email body (HTML)
     */
    private function buildTaskRoutedEmailBody(string $recipientName, string $requestNo, string $fromUser, string $notes, string $requestType): string
    {
        $requestTypeLabel = htmlspecialchars($this->formatRequestType($requestType), ENT_QUOTES, 'UTF-8');
        $staffPortalUrl = htmlspecialchars(base_url('staff'), ENT_QUOTES, 'UTF-8');
        $safeRecipientName = htmlspecialchars($recipientName, ENT_QUOTES, 'UTF-8');
        $safeRequestNo = htmlspecialchars($requestNo, ENT_QUOTES, 'UTF-8');
        $safeFromUser = htmlspecialchars($fromUser, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #17a2b8; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .details { background-color: white; padding: 15px; margin: 15px 0; border-left: 4px solid #17a2b8; }
        .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #17a2b8; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0; }
        .label { font-weight: bold; color: #17a2b8; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🔄 Task Routed to You</h2>
        </div>
        <div class="content">
            <p>Hello <strong>{$safeRecipientName}</strong>,</p>
            <p>A task has been routed to you by <strong>{$safeFromUser}</strong>.</p>
            
            <div class="details">
                <p><span class="label">Request No:</span> {$safeRequestNo}</p>
                <p><span class="label">Type:</span> {$requestTypeLabel}</p>
                <p><span class="label">Routed By:</span> {$safeFromUser}</p>
                {$this->renderNotes($notes)}
            </div>
            
            <p style="text-align: center;">
                <a href="{$staffPortalUrl}" class="button">View Task Details</a>
            </p>
            
            <p>Please log in to the staff portal to review and work on this task.</p>
        </div>
        <div class="footer">
            <p>This is an automated notification from SKSU ICT Service Management System.</p>
            <p>Do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Helper: Render notes section
     */
    private function renderNotes(string $notes): string
    {
        if (empty($notes)) {
            return '';
        }
        
        $escapedNotes = htmlspecialchars($notes, ENT_QUOTES, 'UTF-8');
        return '<p><span class="label">Notes:</span><br>' . nl2br($escapedNotes) . '</p>';
    }

    /**
     * Helper: Format request type for display
     */
    private function formatRequestType(string $type): string
    {
        $types = [
            'repair_request' => 'Service/Repair Request',
            'institutional_email_request' => 'Institutional Email Repair',
            'id_request' => 'ID Card Request',
            'replacement' => 'ID Card Replacement',
            'reset' => 'Password Reset Request',
        ];

        return $types[$type] ?? ucwords(str_replace('_', ' ', $type));
    }

    /**
     * Helper: Format status for display
     */
    private function formatStatus(string $status): string
    {
        return ucwords(str_replace('_', ' ', $status));
    }

    /**
     * Test email configuration
     */
    public function testEmailConfiguration(string $testEmail): array
    {
        try {
            $mail = $this->createMailer();
            $mail->addAddress($testEmail);
            
            $subject = 'Test Email - SKSU ICT Notification System';
            $phpMailerVersion = defined('PHPMailer\PHPMailer\PHPMailer::VERSION') ? \PHPMailer\PHPMailer\PHPMailer::VERSION : 'unknown';
            $message = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #0056b3; color: white; padding: 20px; text-align: center; }
        .content { background-color: #f9f9f9; padding: 20px; border: 1px solid #ddd; }
        .info { background-color: #e7f3ff; padding: 10px; border-left: 4px solid #0056b3; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>✅ Email Configuration Test</h2>
        </div>
        <div class="content">
            <p>This is a test email from SKSU ICT Service Management System using <strong>PHPMailer</strong>.</p>
            <p>If you receive this email, your email configuration is working correctly.</p>
            <div class="info">
                <p><strong>Test sent at:</strong> {$this->getFormattedDateTime()}</p>
                <p><strong>SMTP Host:</strong> {$this->config->SMTPHost}</p>
                <p><strong>SMTP Port:</strong> {$this->config->SMTPPort}</p>
                <p><strong>Encryption:</strong> {$this->config->SMTPCrypto}</p>
                <p><strong>PHPMailer Version:</strong> {$phpMailerVersion}</p>
            </div>
        </div>
    </div>
</body>
</html>
HTML;

            $mail->Subject = $subject;
            $mail->Body    = $message;
            $mail->AltBody = strip_tags($message);

            $mail->send();

            return [
                'success' => true,
                'message' => 'Test email sent successfully using PHPMailer v' . PHPMailer::VERSION,
                'debugger' => null,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'PHPMailer Error: ' . $mail->ErrorInfo ?? $e->getMessage(),
                'debugger' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage(),
                'debugger' => null,
            ];
        }
    }

    /**
     * Get formatted date time
     */
    private function getFormattedDateTime(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Check if email service is properly configured
     */
    public function isConfigured(): bool
    {
        return $this->getConfigurationStatus()['configured'];
    }

    public function checkSmtpConnection(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $mail = $this->createMailer();

            return $mail->smtpConnect();
        } catch (Exception) {
            return false;
        } finally {
            if (isset($mail)) {
                $mail->smtpClose();
            }
        }
    }

    public function getConfigurationStatus(): array
    {
        $checks = [
            'smtp_host' => trim($this->config->SMTPHost) !== '',
            'smtp_port' => $this->config->SMTPPort > 0 && $this->config->SMTPPort <= 65535,
            'smtp_user' => ! in_array(trim($this->config->SMTPUser), ['', 'your-email@gmail.com'], true),
            'smtp_pass' => ! in_array(trim($this->config->SMTPPass), ['', 'your-app-password-here'], true),
            'from_email' => filter_var($this->config->fromEmail, FILTER_VALIDATE_EMAIL) !== false,
        ];

        return [
            'configured' => ! in_array(false, $checks, true),
            'checks' => $checks + ['from_name' => trim($this->config->fromName) !== ''],
            'config' => [
                'smtp_host' => $this->config->SMTPHost,
                'smtp_port' => $this->config->SMTPPort,
                'smtp_crypto' => $this->config->SMTPCrypto,
                'smtp_user' => $this->config->SMTPUser,
                'from_email' => $this->config->fromEmail,
                'from_name' => $this->config->fromName,
            ]
        ];
    }
}
