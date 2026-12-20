<?php

declare(strict_types=1);

use App\Services\EmailService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Email;

final class EmailServiceTest extends CIUnitTestCase
{
    public function testInvalidSettingsPreventConnectionAndIdentifyTheFailingCheck(): void
    {
        $config = new Email();
        $config->SMTPHost = 'smtp.example.invalid';
        $config->SMTPPort = 587;
        $config->SMTPUser = $config->fromEmail = 'sender@example.org';
        $config->SMTPPass = 'test-only';
        $service = new EmailService($config);
        $this->assertTrue($service->isConfigured());

        foreach ([
            ['SMTPPort', 0, 'smtp_port'],
            ['SMTPPort', 65536, 'smtp_port'],
            ['fromEmail', 'invalid', 'from_email'],
            ['SMTPHost', ' ', 'smtp_host'],
            ['SMTPUser', '', 'smtp_user'],
            ['SMTPPass', 'your-app-password-here', 'smtp_pass'],
        ] as [$field, $value, $check]) {
            $invalid = clone $config;
            $invalid->{$field} = $value;
            $service = new EmailService($invalid);
            $this->assertFalse($service->isConfigured());
            $this->assertFalse($service->getConfigurationStatus()['checks'][$check]);
            $this->assertFalse($service->checkSmtpConnection());
        }
    }
}
