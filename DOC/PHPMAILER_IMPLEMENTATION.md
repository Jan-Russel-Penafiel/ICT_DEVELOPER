# PHPMailer Implementation Guide

## Overview

The email notification system now uses **PHPMailer v7.2** instead of CodeIgniter's built-in Email library. PHPMailer is the world's most popular email sending library for PHP, used by millions of websites.

## Why PHPMailer?

### Advantages

1. **Better Error Handling**
   - More detailed error messages
   - Better debugging capabilities
   - Clearer SMTP diagnostics

2. **More Reliable**
   - Industry-standard library
   - Used by WordPress, Drupal, Joomla
   - Battle-tested by millions of sites

3. **Better SMTP Support**
   - More robust authentication
   - Better connection handling
   - OAuth2 support (for future enhancement)

4. **Better Documentation**
   - Extensive examples
   - Large community support
   - Regular updates and security patches

5. **More Features**
   - HTML and plain text emails
   - Attachments support
   - Embedded images
   - Multiple recipients and CC/BCC
   - Custom headers

## Installation

PHPMailer was installed via Composer:

```bash
composer require phpmailer/phpmailer
```

**Version installed:** 7.2.0

## Implementation Details

### EmailService.php Changes

#### Old (CodeIgniter Email Library)
```php
use CodeIgniter\Email\Email;

private Email $email;

public function __construct()
{
    $this->email = service('email');
}

private function sendEmail(string $to, string $subject, string $message): bool
{
    $this->email->setTo($to);
    $this->email->setSubject($subject);
    $this->email->setMessage($message);
    return $this->email->send();
}
```

#### New (PHPMailer)
```php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

private function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $this->config->SMTPHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $this->config->SMTPUser;
    $mail->Password   = $this->config->SMTPPass;
    $mail->SMTPSecure = $this->config->SMTPCrypto === 'ssl' ? 
                        PHPMailer::ENCRYPTION_SMTPS : 
                        PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $this->config->SMTPPort;
    $mail->setFrom($this->config->fromEmail, $this->config->fromName);
    $mail->isHTML(true);
    return $mail;
}

private function sendEmail(string $to, string $subject, string $message): bool
{
    $mail = $this->createMailer();
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->Body    = $message;
    $mail->AltBody = strip_tags($message); // Plain text version
    $mail->send();
    return true;
}
```

### Key Differences

| Feature | CodeIgniter Email | PHPMailer |
|---------|-------------------|-----------|
| Installation | Built-in | Composer package |
| Error Messages | Basic | Detailed |
| Debugging | Limited | Extensive (SMTP::DEBUG_*) |
| OAuth2 | No | Yes |
| Community | Small | Very Large |
| Documentation | Good | Excellent |
| Plain Text Alt | Manual | Automatic |
| Exception Handling | Generic | Specific |

## Configuration

Same `.env` configuration works for both:

```env
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password-here'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

## Error Handling

### PHPMailer Exception Handling

```php
try {
    $mail = $this->createMailer();
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->Body    = $message;
    $mail->send();
    return true;
} catch (Exception $e) {
    // PHPMailer-specific exception
    log_message('error', "PHPMailer Error: {$mail->ErrorInfo}");
    return false;
} catch (\Exception $e) {
    // General exception
    log_message('error', 'Email sending exception: ' . $e->getMessage());
    return false;
}
```

### Error Messages

PHPMailer provides detailed error messages:

**Authentication Failed:**
```
SMTP Error: Could not authenticate.
SMTP Code: 535
Error: Authentication credentials invalid
```

**Connection Failed:**
```
SMTP Error: Could not connect to SMTP host.
Connection refused or unable to connect
```

**Invalid Email:**
```
Invalid address: user@invalid
```

## Debugging

### Enable Debug Mode

For detailed SMTP transaction logs, modify `createMailer()`:

```php
// In development environment
if (ENVIRONMENT === 'development') {
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Detailed output
    // $mail->SMTPDebug = SMTP::DEBUG_CONNECTION; // Connection only
    // $mail->SMTPDebug = SMTP::DEBUG_CLIENT; // Client messages
}
```

### Debug Levels

- `SMTP::DEBUG_OFF` (0) - No debug output
- `SMTP::DEBUG_CLIENT` (1) - Client messages
- `SMTP::DEBUG_SERVER` (2) - Client and server messages
- `SMTP::DEBUG_CONNECTION` (3) - Connection info
- `SMTP::DEBUG_LOWLEVEL` (4) - Low-level data

### Debug Output

When enabled, you'll see:

```
SMTP -> FROM SERVER: 220 smtp.gmail.com ESMTP
SMTP -> FROM SERVER: 250-smtp.gmail.com at your service
SMTP -> FROM SERVER: 334 [base64_challenge]
SMTP -> FROM SERVER: 235 2.7.0 Accepted
SMTP -> FROM SERVER: 250 2.1.0 OK
SMTP -> FROM SERVER: 250 2.1.5 OK
SMTP -> FROM SERVER: 354 Go ahead
SMTP -> FROM SERVER: 250 2.0.0 OK
```

## Testing

### Test Email Configuration

The test page now shows PHPMailer version:

```
Test sent at: 2024-01-20 14:30:00
SMTP Host: smtp.gmail.com
SMTP Port: 587
Encryption: tls
PHPMailer Version: 7.2.0
```

### Manual Testing Script

Create `test_phpmailer.php` in project root:

```php
<?php

require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Enable debug
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;
    
    // Server settings
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'your-email@gmail.com';
    $mail->Password   = 'your-app-password';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Recipients
    $mail->setFrom('noreply@sksu.edu.ph', 'SKSU ICT');
    $mail->addAddress('test@example.com', 'Test User');

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'PHPMailer Test';
    $mail->Body    = '<b>This is a test email using PHPMailer</b>';
    $mail->AltBody = 'This is a test email using PHPMailer';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
```

Run: `php test_phpmailer.php`

## Gmail-Specific Settings

### Gmail with App Password

```php
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;
$mail->Username   = 'your-email@gmail.com';
$mail->Password   = 'abcd efgh ijkl mnop'; // 16-char app password
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;
```

### Gmail with OAuth2 (Future Enhancement)

PHPMailer supports OAuth2 for Gmail:

```php
$mail->setOAuth(
    new OAuth(
        [
            'provider' => new Google(
                [
                    'clientId' => 'CLIENT_ID',
                    'clientSecret' => 'CLIENT_SECRET',
                ]
            ),
            'clientId' => 'CLIENT_ID',
            'clientSecret' => 'CLIENT_SECRET',
            'refreshToken' => 'REFRESH_TOKEN',
            'userName' => 'email@gmail.com',
        ]
    )
);
```

## Advanced Features

### Multiple Recipients

```php
$mail->addAddress('user1@example.com', 'User 1');
$mail->addAddress('user2@example.com', 'User 2');
$mail->addCC('cc@example.com');
$mail->addBCC('bcc@example.com');
```

### Attachments

```php
$mail->addAttachment('/path/to/file.pdf');
$mail->addAttachment('/path/to/image.jpg', 'custom-name.jpg');
```

### Embedded Images

```php
$mail->addEmbeddedImage('logo.png', 'logo_cid');
$mail->Body = '<img src="cid:logo_cid">';
```

### Custom Headers

```php
$mail->addCustomHeader('X-Custom-Header', 'Custom Value');
$mail->Priority = 1; // High priority
```

### Reply-To

```php
$mail->addReplyTo('support@sksu.edu.ph', 'SKSU Support');
```

## Performance Optimization

### Keep-Alive Connection

For sending multiple emails:

```php
$mail->SMTPKeepAlive = true;

// Send multiple emails
foreach ($recipients as $recipient) {
    $mail->addAddress($recipient);
    $mail->send();
    $mail->clearAddresses();
}

// Close connection
$mail->smtpClose();
```

### Connection Timeout

```php
$mail->Timeout = 10; // seconds
```

## Security Best Practices

### 1. Secure SMTP Credentials

```php
// Always use environment variables
$mail->Username = env('email.SMTPUser');
$mail->Password = env('email.SMTPPass');
```

### 2. Use TLS/SSL

```php
// TLS (recommended)
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;

// SSL
$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
$mail->Port = 465;
```

### 3. Validate Email Addresses

```php
if (PHPMailer::validateAddress($email)) {
    $mail->addAddress($email);
}
```

### 4. Sanitize User Input

```php
$mail->Body = htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');
```

### 5. Rate Limiting

Implement rate limiting to prevent abuse:

```php
// Example: Max 10 emails per minute per user
if ($emailsSentThisMinute > 10) {
    throw new Exception('Rate limit exceeded');
}
```

## Troubleshooting

### Issue: "SMTP connect() failed"

**Solution:**
```php
// Enable debugging
$mail->SMTPDebug = SMTP::DEBUG_SERVER;

// Check firewall settings
// Check port is open (587 or 465)
// Verify SMTP host is correct
```

### Issue: "Authentication failed"

**Solution:**
```php
// For Gmail:
// 1. Enable 2FA
// 2. Generate App Password
// 3. Use App Password (not regular password)

$mail->Username = 'your-email@gmail.com';
$mail->Password = 'abcd efgh ijkl mnop'; // App password
```

### Issue: "Could not instantiate mail function"

**Solution:**
```php
// Use SMTP instead of mail()
$mail->isSMTP(); // Not $mail->isMail()
```

### Issue: SSL certificate problem

**Solution:**
```php
// For development only (NOT for production)
$mail->SMTPOptions = [
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    ]
];
```

## Logging

### Success Logging

```php
log_message('info', "Email sent successfully to {$to} via PHPMailer");
```

### Error Logging

```php
log_message('error', "PHPMailer Error: {$mail->ErrorInfo}");
log_message('error', "Exception: {$e->getMessage()}");
```

### SMTP Transaction Log

Enable debug mode and capture output:

```php
ob_start();
$mail->SMTPDebug = SMTP::DEBUG_SERVER;
$mail->send();
$debug = ob_get_clean();
log_message('debug', $debug);
```

## Migration Notes

### From CodeIgniter Email to PHPMailer

**No configuration changes needed** - same `.env` settings work

**Code changes:**
- ✅ Automatic (already done in EmailService.php)
- ✅ All notification emails use PHPMailer
- ✅ Test page updated
- ✅ Error handling improved

**Benefits:**
- ✓ Better error messages
- ✓ More reliable delivery
- ✓ Better debugging tools
- ✓ Industry standard
- ✓ Future OAuth2 support

## Resources

### Documentation
- **Official Docs:** https://github.com/PHPMailer/PHPMailer
- **Wiki:** https://github.com/PHPMailer/PHPMailer/wiki
- **Examples:** https://github.com/PHPMailer/PHPMailer/tree/master/examples

### Community
- **GitHub Issues:** https://github.com/PHPMailer/PHPMailer/issues
- **Stack Overflow:** Tagged `phpmailer`

### Security
- **Security Advisories:** https://github.com/PHPMailer/PHPMailer/security
- **Version Check:** Check `composer.json` for latest version

## Version Information

- **PHPMailer Version:** 7.2.0
- **PHP Requirement:** >= 7.2
- **Installed via:** Composer
- **Dependencies:** None (standalone)

## Future Enhancements

1. **OAuth2 for Gmail** - No password needed
2. **Email Queue System** - Background processing
3. **Email Templates** - Separate HTML files
4. **Bounce Handling** - Track undeliverable emails
5. **Email Analytics** - Track opens and clicks
6. **DKIM Signing** - Improve deliverability
7. **SPF/DMARC** - Email authentication

## Conclusion

PHPMailer provides a more robust, reliable, and feature-rich email sending solution compared to CodeIgniter's built-in library. The implementation is complete and ready for production use.

All existing functionality works exactly the same from the user's perspective, but with improved error handling, debugging capabilities, and future extensibility.
