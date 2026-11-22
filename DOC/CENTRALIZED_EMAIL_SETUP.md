# Centralized Email Notification Setup

## Quick Setup Guide

### Current Configuration
All email notifications are now sent to: **sksuictsystem@sksu.edu.ph**

This means:
- ✅ Task assignment emails → sksuictsystem@sksu.edu.ph
- ✅ Status update emails → sksuictsystem@sksu.edu.ph  
- ✅ Task routing emails → sksuictsystem@sksu.edu.ph

### Configuration Location
File: `.env`

```env
# Centralized notification email
# If set, all email notifications will be sent to this address
# instead of individual user emails
email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

## How to Change the Centralized Email Address

Edit the `.env` file and change the email address:

```env
email.centralizedNotificationEmail = 'newemail@sksu.edu.ph'
```

No code changes needed - just update the `.env` file and restart your web server.

## How to Disable Centralized Email

If you want emails to go to individual users instead:

### Option 1: Comment out the line
```env
# email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

### Option 2: Set to empty string
```env
email.centralizedNotificationEmail = ''
```

After disabling, emails will be sent to each user's individual email address from their account.

## Testing

### Quick Test
Send a test email to verify configuration:

```bash
php spark test:email-notification
```

Expected output:
```
✅ Email configured
📧 Centralized Email: sksuictsystem@sksu.edu.ph
✅ Email sent successfully to: sksuictsystem@sksu.edu.ph
```

### Full Flow Test
Test the complete notification flow (creates notification in database + sends email):

```bash
php spark test:real-notification
```

Expected output:
```
✅ Email configured
📧 Centralized Email: sksuictsystem@sksu.edu.ph
✅ Notification created in database with ID: XX
📧 Email sent to centralized address: sksuictsystem@sksu.edu.ph
```

## Checking Logs

View recent email activity:

```bash
# Windows PowerShell
$logFile = Get-ChildItem -Path "writable\logs" -Filter "log-*.log" | Sort-Object LastWriteTime -Descending | Select-Object -First 1; Get-Content $logFile.FullName | Select-String -Pattern "Email sent successfully" | Select-Object -Last 10
```

You should see entries like:
```
INFO - YYYY-MM-DD HH:MM:SS --> Email sent successfully to sksuictsystem@sksu.edu.ph
```

## Troubleshooting

### Emails not arriving?

1. **Check configuration**
   ```bash
   php spark test:email-notification
   ```
   Should show: `✅ Email configured`

2. **Check SMTP settings** (in `.env`)
   - `email.SMTPUser` should have valid Gmail address
   - `email.SMTPPass` should have valid App Password (not regular password)
   - Generate App Password: https://myaccount.google.com/apppasswords

3. **Check logs** (`writable/logs/log-YYYY-MM-DD.log`)
   - Look for "Email sent successfully"
   - Look for any ERROR or WARNING messages

4. **Check Gmail security**
   - Gmail might block sign-in attempts from new servers
   - Check for security alerts in Gmail account

5. **Check spam folder**
   - Emails might be marked as spam
   - Add noreply@sksu.edu.ph to contacts

### Test emails work but real notifications don't?

Check that tasks are actually being assigned:
- Look in the `notifications` table in database
- Check `task_assignments` table
- Verify user IDs exist and have email addresses

## Technical Details

### What gets sent to centralized email?
- Task assignment notifications (when staff is assigned to a task)
- Status update notifications (when task status changes)
- Task routing notifications (when task is routed to another staff)

### What information is included?
Each email contains:
- Request number
- Client/requester name
- Office/campus
- Assignment notes or status change details
- Link to dashboard

### Does this affect in-app notifications?
No. In-app notifications still work normally:
- Individual users still see notifications in their dashboard
- Notification count badge still works
- Only the email recipient is centralized

## Configuration Reference

### Complete Email Settings in .env

```env
# SMTP Configuration
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'

# Centralized Email (optional)
email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

### Files Involved
- `.env` - Configuration
- `app/Config/Email.php` - Email config class
- `app/Models/NotificationModel.php` - Checks for centralized email
- `app/Services/EmailService.php` - Sends emails via PHPMailer

## Summary

✅ **Centralized email is active**  
✅ **All notifications go to sksuictsystem@sksu.edu.ph**  
✅ **Easy to change via .env file**  
✅ **Easy to disable if needed**  
✅ **Fully tested and working**

For questions or issues, check the logs at `writable/logs/` or run the test commands.
