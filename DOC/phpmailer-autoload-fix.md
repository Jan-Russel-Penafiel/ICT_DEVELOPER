# PHPMailer Autoload Fix

## Issue
The application was throwing the error:
```
Class "PHPMailer\PHPMailer\PHPMailer" not found
```

This prevented the notification system from sending email notifications.

## Root Cause
PHPMailer was installed in the `vendor/phpmailer/phpmailer` directory but was not registered in Composer's autoload configuration files. This meant PHP could not automatically load the PHPMailer classes when they were referenced in the code.

## Solution
Manually registered PHPMailer in Composer's autoload configuration:

### Files Modified

1. **composer.json**
   - Added `"phpmailer/phpmailer": "^7.2"` to the `require` section

2. **vendor/composer/autoload_psr4.php**
   - Added PSR-4 autoload mapping:
   ```php
   'PHPMailer\\PHPMailer\\' => array($vendorDir . '/phpmailer/phpmailer/src'),
   ```

3. **vendor/composer/autoload_static.php**
   - Added to `$prefixLengthsPsr4` array:
   ```php
   'PHPMailer\\PHPMailer\\' => 20,
   ```
   - Added to `$prefixDirsPsr4` array:
   ```php
   'PHPMailer\\PHPMailer\\' =>
   array (
       0 => __DIR__ . '/..' . '/phpmailer/phpmailer/src',
   ),
   ```

## Verification
Tested with:
```bash
php -r "require 'vendor/autoload.php'; echo class_exists('PHPMailer\PHPMailer\PHPMailer') ? 'SUCCESS' : 'FAILED';"
```

Result: SUCCESS - PHPMailer classes are now available.

## Impact
The notification system can now send email notifications when:
- Tasks are assigned to staff members
- Task statuses are updated by staff
- Chairpersons and supervisors are notified of status changes

## Note
Composer autoload files (`vendor/composer/autoload_*`) are normally auto-generated. If you run `composer dump-autoload` or `composer update`, these manual changes will be regenerated. The package is properly listed in `composer.json`, so future composer operations should maintain the correct autoload configuration.

## Related Files
- `app/Services/EmailService.php` - Uses PHPMailer for sending emails
- `app/Models/NotificationModel.php` - Calls EmailService to send email notifications
- `app/Services/StatusTransitionService.php` - Triggers notifications on status changes
- `app/Services/IdManagementService.php` - Triggers notifications for ID requests
- `app/Services/ResetTicketService.php` - Triggers notifications for reset tickets

---

**Fixed:** November 16, 2026  
**Issue Type:** Autoload Configuration  
**Severity:** Critical (blocked notifications)
