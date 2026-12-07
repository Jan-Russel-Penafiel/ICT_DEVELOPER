# Email Notification System Guide

## Overview

The email notification system automatically sends email alerts to users when important events occur in the ICT Service Management System. This complements the in-app notification system by ensuring users are notified even when they're not actively using the application.

## Features

### Automatic Email Notifications

The system sends emails for the following events:

1. **Task Assignment** (Staff → Superuser or Superuser → Staff)
   - When a chairperson assigns a task to a staff member
   - When a staff member receives a routed task from another staff member

2. **Status Update** (Staff → Superuser)
   - When a staff member updates the status of an assigned task
   - Notifies the supervising chairperson about progress

3. **Task Routing** (Staff → Staff)
   - When a staff member routes/passes a task to another staff member

4. **Requester Status Update**
   - When the status of a submitted request changes and a valid requester email is available

### Notification Recipients

- **Staff Members**: Receive emails when assigned tasks or receive routed tasks
- **Chairpersons (Superusers)**: Receive emails when staff update task status
- **Requesters**: Receive email when their request status changes, if a valid email address is stored for the request

## Email Configuration

### Step 1: Configure SMTP Settings

Edit the `.env` file in the project root and add/update the following settings:

```env
#--------------------------------------------------------------------
# EMAIL CONFIGURATION
#--------------------------------------------------------------------
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password-here'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

### Step 2: Gmail Setup (Recommended)

If using Gmail as your SMTP provider:

1. **Enable 2-Factor Authentication**
   - Go to [Google Account Security](https://myaccount.google.com/security)
   - Enable 2-Step Verification

2. **Generate App Password**
   - Visit [App Passwords](https://myaccount.google.com/apppasswords)
   - Select "Mail" and "Other (Custom name)"
   - Name it "SKSU ICT System"
   - Copy the 16-character password
   - Use this password in `email.SMTPPass` (no spaces)

3. **Configure Settings**
   ```env
   email.SMTPHost = 'smtp.gmail.com'
   email.SMTPUser = 'your-gmail@gmail.com'
   email.SMTPPass = 'abcd efgh ijkl mnop'  # 16-char app password
   email.SMTPPort = 587
   email.SMTPCrypto = 'tls'
   ```

### Step 3: Alternative SMTP Providers

#### Microsoft 365 / Outlook
```env
email.SMTPHost = 'smtp.office365.com'
email.SMTPUser = 'your-email@outlook.com'
email.SMTPPass = 'your-password'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

#### Yahoo Mail
```env
email.SMTPHost = 'smtp.mail.yahoo.com'
email.SMTPUser = 'your-email@yahoo.com'
email.SMTPPass = 'your-app-password'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

#### SendGrid
```env
email.SMTPHost = 'smtp.sendgrid.net'
email.SMTPUser = 'apikey'
email.SMTPPass = 'your-sendgrid-api-key'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

#### Custom SMTP Server
```env
email.SMTPHost = 'mail.yourdomain.com'
email.SMTPUser = 'noreply@yourdomain.com'
email.SMTPPass = 'your-password'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

### Step 4: Test Email Configuration

1. Log in as a **superuser** (admin account)
2. Navigate to: **Staff Dashboard** → **Email Test** page
   - URL: `http://your-domain/staff/email-test`
3. Review the current configuration
4. Enter a test email address
5. Click "Send Test Email"
6. Check the inbox for the test email

## Email Templates

### 1. Task Assignment Email

**Sent to:** Staff member being assigned a task

**Contains:**
- Request number
- Client/requester name
- Office/campus
- Request type (Service/Repair, ID Request, etc.)
- Assignment notes (if any)
- Link to dashboard

**Example:**
```
Subject: New Task Assigned: REQ-2024-001

Hello John Doe,

You have been assigned a new Service/Repair Request. Please review the details below:

Request No: REQ-2024-001
Client/Requester: Jane Smith
Office/Campus: Main Campus
Type: Service/Repair Request
Notes: Urgent - needs immediate attention

[View Task Details Button]
```

### 2. Status Update Email

**Sent to:** Supervising chairperson

**Contains:**
- Request number
- Client/requester name
- Office/campus
- Request type
- Staff member who made the update
- Status change (from → to)
- Link to dashboard

**Example:**
```
Subject: Task Status Update: REQ-2024-001

Hello Dr. Santos,

A task you're supervising has been updated by John Doe.

Request No: REQ-2024-001
Client/Requester: Jane Smith
Office/Campus: Main Campus
Type: Service/Repair Request
Updated By: John Doe

Status Changed:
[received] → [diagnosed]

[View Task Details Button]
```

### 3. Requester Status Update Email

After a request status change is committed, the system emails the requester when it can resolve a valid address: Campus ID and replacement requests use the student's stored email; password-reset requests use an email entered in the contact field or the linked student's email; institutional-email repair requests use the listed institutional email. ICT service requests currently do not store a requester email, so those updates are skipped.

Missing/invalid addresses and SMTP delivery failures are logged and do not undo a status change.

### 4. Task Routed Email

**Sent to:** Staff member receiving the routed task

**Contains:**
- Request number
- Request type
- Staff member who routed the task
- Routing notes (if any)
- Link to dashboard

**Example:**
```
Subject: Task Routed to You: REQ-2024-001

Hello Maria Cruz,

A task has been routed to you by John Doe.

Request No: REQ-2024-001
Type: Service/Repair Request
Routed By: John Doe
Notes: Hardware specialist needed

[View Task Details Button]
```

## Technical Implementation

### Architecture

```
User Action (Assign/Update/Route)
    ↓
NotificationModel::createXXXNotification()
    ↓
Database Insert (notifications table)
    ↓
NotificationModel::sendEmailNotification()
    ↓
EmailService::sendXXXNotification()
    ↓
CodeIgniter Email Library
    ↓
SMTP Server (Gmail, etc.)
    ↓
Recipient's Email Inbox
```

### Key Components

1. **EmailService** (`app/Services/EmailService.php`)
   - Handles all email sending logic
   - Builds HTML email templates
   - Manages SMTP connection
   - Provides test email functionality

2. **NotificationModel** (`app/Models/NotificationModel.php`)
   - Creates in-app notifications
   - Triggers email notifications
   - Retrieves user email addresses from Shield

3. **Email Config** (`app/Config/Email.php`)
   - Loads SMTP settings from `.env`
   - Configures email parameters
   - Sets defaults

### Database Integration

- Uses existing `notifications` table
- No additional database changes required
- Email sending is non-blocking (failures don't break core operations)

### Error Handling

- Email failures are logged but don't affect in-app notifications
- Continues operation even if SMTP is misconfigured
- Debug information available in test mode
- All errors logged to `writable/logs/log-YYYY-MM-DD.log`

## User Email Management

### How User Emails are Retrieved

The system uses **CodeIgniter Shield** for user authentication, which stores user emails in the `auth_identities` table:

```php
$user = auth()->getProvider()->findById($userId);
$email = $user->getEmail(); // Returns email from auth_identities
```

### Ensuring Users Have Email Addresses

1. **During Account Creation**
   - Staff accounts created via Google Workspace sync automatically have emails
   - Manual accounts should include email during setup

2. **Checking User Email**
   - Users without emails will not receive email notifications
   - In-app notifications still work normally
   - Failures logged for admin review

3. **Updating User Email**
   - Use Shield's user management
   - Email updates automatically apply to notifications

## Troubleshooting

### Email Not Sending

**Check 1: Configuration**
```bash
# Verify .env settings are correct
# Check writable/logs/log-YYYY-MM-DD.log for errors
```

**Check 2: SMTP Credentials**
- Ensure username and password are correct
- For Gmail, use App Password, not regular password
- Check if 2FA is enabled (required for Gmail App Passwords)

**Check 3: Firewall/Network**
- Ensure port 587 (TLS) or 465 (SSL) is not blocked
- Check server firewall rules
- Test SMTP connection manually using telnet

**Check 4: PHP Configuration**
- Ensure `openssl` extension is enabled
- Check `php.ini` for email-related settings

### Common Error Messages

#### "SMTP connect() failed"
- **Cause**: Cannot connect to SMTP server
- **Solution**: Check SMTPHost, SMTPPort, and firewall settings

#### "SMTP authentication failed"
- **Cause**: Invalid username or password
- **Solution**: Verify credentials, use App Password for Gmail

#### "SSL operation failed"
- **Cause**: SSL/TLS configuration issue
- **Solution**: Check SMTPCrypto setting (use 'tls' for port 587, '' for port 465)

#### "User has no email address"
- **Cause**: User account doesn't have an email in Shield
- **Solution**: Update user profile to include email address

### Debug Mode

Enable debug output in test mode:

1. Go to Email Test page
2. Send test email
3. Check error message and debugger output
4. Review logs in `writable/logs/`

### Manual Testing

Use the Email Test page (`/staff/email-test`) to:
- View current SMTP configuration
- Send test emails
- Verify settings before production use
- Debug connection issues

## Best Practices

### Security

1. **Never commit `.env` file** with real credentials
2. **Use App Passwords** for Gmail (not main password)
3. **Restrict test page** to superusers only
4. **Use TLS encryption** (port 587) for security
5. **Monitor logs** for failed email attempts

### Performance

1. **Email sending is non-blocking** - doesn't slow down operations
2. **Failed emails are logged** but don't break the workflow
3. **Users still get in-app notifications** even if email fails
4. **Consider email queue** for high-volume environments (future enhancement)

### Maintenance

1. **Regularly check logs** for email failures
2. **Test email configuration** after any SMTP changes
3. **Keep App Passwords secure** and rotate periodically
4. **Monitor bounce rates** if using custom domain
5. **Update user emails** to ensure deliverability

## Support

### Verification Checklist

Before deploying to production:

- [ ] SMTP credentials configured in `.env`
- [ ] Test email sent successfully
- [ ] Staff assignment email received
- [ ] Status update email received
- [ ] Task routing email received
- [ ] All user accounts have valid emails
- [ ] Email logs show no errors
- [ ] Users confirmed receipt of notifications

### Getting Help

If you encounter issues:

1. Check this guide thoroughly
2. Review application logs in `writable/logs/`
3. Test with Email Test page
4. Verify SMTP provider documentation
5. Check CodeIgniter Email documentation
6. Contact system administrator

## Future Enhancements

Potential improvements (not yet implemented):

1. **Email Queue System** - Background job processing for emails
2. **Email Templates Management** - Admin UI to customize email templates
3. **Notification Preferences** - Allow users to opt-in/out of email notifications
4. **Email Digests** - Daily/weekly summary emails instead of real-time
5. **Multi-language Support** - Send emails in user's preferred language
6. **Bounce Handling** - Track and handle bounced emails
7. **Email Analytics** - Track open rates and click-throughs

## Conclusion

The email notification system ensures users stay informed about important events even when they're not actively using the system. Combined with in-app notifications, this provides comprehensive coverage for all notification needs.

For additional support or feature requests, contact the development team.
