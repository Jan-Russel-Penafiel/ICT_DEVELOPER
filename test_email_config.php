<?php
/**
 * Email Configuration Test Script
 * Run this from command line to quickly test email configuration
 * 
 * Usage: php test_email_config.php
 */

// Change to project root
chdir(__DIR__);

// Load autoloader
require_once 'vendor/autoload.php';

// Load .env file manually
if (file_exists('.env')) {
    $envContent = file_get_contents('.env');
    $lines = explode("\n", $envContent);
    
    $config = [
        'SMTPHost' => 'smtp.gmail.com',
        'SMTPUser' => '',
        'SMTPPass' => '',
        'SMTPPort' => 587,
        'SMTPCrypto' => 'tls',
        'fromEmail' => '',
        'fromName' => '',
    ];
    
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) continue;
        
        if (preg_match('/^email\.(\w+)\s*=\s*[\'"]?([^\'"]+)[\'"]?/', $line, $matches)) {
            $key = $matches[1];
            $value = trim($matches[2]);
            if (isset($config[$key])) {
                $config[$key] = $value;
            }
        }
    }
} else {
    die("Error: .env file not found\n");
}

echo "\n";
echo "========================================\n";
echo "  EMAIL CONFIGURATION TEST\n";
echo "========================================\n";
echo "\n";

// Check configuration
$configured = !empty($config['SMTPHost']) 
    && !empty($config['SMTPUser']) 
    && !empty($config['SMTPPass'])
    && $config['SMTPUser'] !== 'your-email@gmail.com'
    && $config['SMTPPass'] !== 'your-app-password-here';

echo "Configuration Status:\n";
echo "--------------------\n";
printf("SMTP Host:      %s [%s]\n", 
    $config['SMTPHost'] ?: 'Not set', 
    !empty($config['SMTPHost']) ? '✓' : '✗');
printf("SMTP User:      %s [%s]\n", 
    $config['SMTPUser'] ?: 'Not set', 
    (!empty($config['SMTPUser']) && $config['SMTPUser'] !== 'your-email@gmail.com') ? '✓' : '✗');
printf("SMTP Pass:      %s [%s]\n", 
    !empty($config['SMTPPass']) && $config['SMTPPass'] !== 'your-app-password-here' ? '••••••••' : 'Not set',
    (!empty($config['SMTPPass']) && $config['SMTPPass'] !== 'your-app-password-here') ? '✓' : '✗');
printf("SMTP Port:      %d [✓]\n", $config['SMTPPort']);
printf("SMTP Crypto:    %s [✓]\n", strtoupper($config['SMTPCrypto']));
printf("From Email:     %s [%s]\n", 
    $config['fromEmail'] ?: 'Not set',
    !empty($config['fromEmail']) ? '✓' : '✗');
printf("From Name:      %s [%s]\n", 
    $config['fromName'] ?: 'Not set',
    !empty($config['fromName']) ? '✓' : '✗');

echo "\n";

if (!$configured) {
    echo "❌ EMAIL NOT CONFIGURED\n";
    echo "\n";
    echo "Action Required:\n";
    echo "---------------\n";
    echo "1. Edit .env file in project root\n";
    echo "2. Update these values:\n";
    echo "   email.SMTPUser = 'your-actual-email@gmail.com'\n";
    echo "   email.SMTPPass = 'your-16-char-app-password'\n";
    echo "3. Save the file and run this test again\n";
    echo "\n";
    echo "Get App Password: https://myaccount.google.com/apppasswords\n";
    echo "\n";
    exit(1);
}

echo "✅ EMAIL CONFIGURATION OK\n";
echo "\n";

// Test PHPMailer
echo "System Requirements:\n";
echo "-------------------\n";
printf("PHPMailer:      %s [%s]\n", 
    class_exists('\PHPMailer\PHPMailer\PHPMailer') ? 'Installed' : 'Not installed',
    class_exists('\PHPMailer\PHPMailer\PHPMailer') ? '✓' : '✗');
printf("PHP Version:    %s [✓]\n", PHP_VERSION);
printf("OpenSSL:        %s [%s]\n", 
    extension_loaded('openssl') ? 'Loaded' : 'Not loaded',
    extension_loaded('openssl') ? '✓' : '✗');
printf("fsockopen:      %s [%s]\n", 
    function_exists('fsockopen') ? 'Available' : 'Not available',
    function_exists('fsockopen') ? '✓' : '✗');

echo "\n";

// Test SMTP connection
echo "Testing SMTP Connection...\n";
echo "-------------------------\n";

try {
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $config['SMTPHost'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['SMTPUser'];
    $mail->Password = $config['SMTPPass'];
    $mail->SMTPSecure = $config['SMTPCrypto'] === 'ssl' ? 
        \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : 
        \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)$config['SMTPPort'];
    $mail->Timeout = 10;

    if ($mail->smtpConnect()) {
        echo "✅ SMTP CONNECTION SUCCESSFUL\n";
        $mail->smtpClose();
        echo "\n";
        echo "Email notifications are working!\n";
        echo "\n";
        echo "Next Steps:\n";
        echo "----------\n";
        echo "1. Test sending actual emails:\n";
        echo "   http://localhost/ict/public/staff/email-diagnostics\n";
        echo "\n";
        echo "2. Assign a task to test live notifications\n";
        echo "\n";
        exit(0);
    } else {
        echo "❌ SMTP CONNECTION FAILED\n";
        echo "\n";
        echo "Check your credentials and try again.\n";
        exit(1);
    }
} catch (\Exception $e) {
    echo "❌ SMTP CONNECTION ERROR\n";
    echo "\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\n";
    echo "Troubleshooting:\n";
    echo "---------------\n";
    echo "1. Verify your App Password is correct\n";
    echo "2. Check if 2FA is enabled on your Google Account\n";
    echo "3. Try regenerating the App Password\n";
    echo "4. Make sure your firewall allows port {$config['SMTPPort']}\n";
    echo "\n";
    exit(1);
}
