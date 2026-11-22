# Email Notification - Quick Fix Guide

## Problem
Email notifications are not working. Error in logs:
```
SMTP Error: Could not authenticate
```

## Root Cause
The `.env` file has placeholder values for email credentials.

## Quick Fix (5 minutes)

### Step 1: Get Gmail App Password (2 minutes)

1. Go to: https://myaccount.google.com/apppasswords
   - If link doesn't work, enable 2-Factor Authentication first at https://myaccount.google.com/security

2. Sign in to your Google Account

3. Click "Select app" → Choose "Mail"

4. Click "Select device" → Choose "Windows Computer"

5. Click "Generate"

6. **Copy the 16-character password** (example: `abcd efgh ijkl mnop`)

### Step 2: Update .env File (1 minute)

1. Open the `.env` file in the project root folder

2. Find these lines:
```env
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password-here'
```

3. Replace with your actual values:
```env
email.SMTPUser = 'yourname@gmail.com'           # ← Your Gmail address
email.SMTPPass = 'abcd efgh ijkl mnop'          # ← Your App Password (from Step 1)
```

4. **Save the file**

### Step 3: Test It (2 minutes)

1. **Open your browser** and go to:
   ```
   http://localhost/ict/public/staff/email-diagnostics
   ```

2. **Check Status:**
   - ✅ Green badges = Configuration OK
   - ❌ Red badges = Something still missing

3. **Send Test Email:**
   - Enter your email address
   - Click "Send All Test Emails (3)"
   - Check your inbox

4. **Done!** If you received the 3 test emails, email notifications are working!

## Verification

Test in the actual system:
1. Go to Dashboard
2. Assign a task to a staff member
3. They should receive an email notification
4. ✅ Success!

## Troubleshooting

### "Still showing red badges"
- Make sure you saved the `.env` file
- Restart Apache/PHP: `Stop XAMPP → Start XAMPP`
- Refresh the diagnostics page

### "Test emails not received"
- Check spam/junk folder
- Verify you entered the App Password correctly (16 characters)
- Make sure 2FA is enabled on your Google Account

### "Still getting authentication errors"
- Regenerate the App Password
- Try a different Gmail account
- Check if your Gmail account has any security restrictions

## That's It!

You're done! Email notifications should now work properly.

**Need more help?** Check the full documentation: `DOC/EMAIL_NOTIFICATION_FIXES_2024.md`

---

**Quick Links:**
- Email Diagnostics: http://localhost/ict/public/staff/email-diagnostics
- Simple Email Test: http://localhost/ict/public/staff/email-test
- App Passwords: https://myaccount.google.com/apppasswords
