# Email Notifications - Quick Start Guide

## 🚀 5-Minute Setup (Using PHPMailer)

### Step 1: Get Gmail App Password (2 minutes)

1. Go to https://myaccount.google.com/apppasswords
2. Select **Mail** and **Other (Custom name)**
3. Enter: "SKSU ICT System"
4. Click **Generate**
5. Copy the 16-character password (e.g., `abcd efgh ijkl mnop`)

### Step 2: Update .env File (1 minute)

Open `.env` file and add these lines at the bottom:

```env
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-gmail@gmail.com'
email.SMTPPass = 'abcd efgh ijkl mnop'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
```

**Replace:**
- `your-gmail@gmail.com` → Your Gmail address
- `abcd efgh ijkl mnop` → The app password from Step 1

### Step 3: Test (2 minutes)

1. Login as **superuser** (admin)
2. Visit: `http://your-domain/staff/email-test`
3. Enter your email address
4. Click **Send Test Email**
5. Check your inbox ✅

## ✨ Done!

Email notifications are now active using **PHPMailer v7.2** (industry-standard email library). The system will automatically send emails when:

- ✅ Chairperson assigns task → Staff receives email
- ✅ Staff updates status → Chairperson receives email  
- ✅ Staff routes task → Receiving staff receives email

### Why PHPMailer?
- ✓ More reliable than built-in email libraries
- ✓ Better error messages and debugging
- ✓ Used by WordPress, Drupal, Joomla
- ✓ Trusted by millions of websites
- ✓ Future OAuth2 support for Gmail

## 📧 What Emails Look Like

### Task Assignment Email
```
Subject: New Task Assigned: REQ-2024-001

Hello John,

You have been assigned a new Service/Repair Request.

Request No: REQ-2024-001
Client: Jane Smith
Office: Main Campus

[View Task Details] (button linking to dashboard)
```

### Status Update Email
```
Subject: Task Status Update: REQ-2024-001

Hello Dr. Santos,

A task you're supervising has been updated by John Doe.

Status Changed:
[received] → [diagnosed]

[View Task Details]
```

## 🔧 Troubleshooting

### "SMTP authentication failed"
- Use **App Password**, not regular Gmail password
- Enable 2-Factor Authentication first
- Remove spaces from the 16-char password

### "Email not received"
- Check spam/junk folder
- Verify email address in `.env` is correct
- Check logs: `writable/logs/log-YYYY-MM-DD.log`

### "Cannot send email: User has no email"
- User account doesn't have email in system
- Google Workspace accounts have emails automatically
- Manual accounts need email during setup

## 📝 Important Notes

- **DO NOT** commit `.env` file to Git (contains password)
- App Password is **NOT** your regular Gmail password
- 2-Factor Auth **required** for Gmail App Passwords
- Email failures **won't break** the system (in-app notifications still work)

## 🔒 Security Checklist

- [x] Using SMTP with TLS encryption (port 587)
- [x] Using App Password (not main password)
- [x] `.env` file in `.gitignore`
- [x] Test page restricted to superusers only

## 📚 Full Documentation

For detailed information, see:
- `EMAIL_NOTIFICATION_GUIDE.md` - Complete setup guide
- `EMAIL_NOTIFICATION_SUMMARY.md` - Implementation details
- `PHPMAILER_IMPLEMENTATION.md` - PHPMailer-specific guide
- `/staff/email-test` - Test page with live configuration

## 💡 Alternative SMTP Providers

### Outlook/Office 365
```env
email.SMTPHost = 'smtp.office365.com'
email.SMTPUser = 'your-email@outlook.com'
email.SMTPPass = 'your-password'
```

### Yahoo Mail
```env
email.SMTPHost = 'smtp.mail.yahoo.com'
email.SMTPUser = 'your-email@yahoo.com'
email.SMTPPass = 'your-app-password'
```

### Custom Domain
```env
email.SMTPHost = 'mail.yourdomain.com'
email.SMTPUser = 'noreply@yourdomain.com'
email.SMTPPass = 'your-password'
```

## ✅ Verification

After setup, test these scenarios:

1. **Assign a task** → Staff receives email
2. **Update task status** → Chairperson receives email
3. **Route a task** → Receiving staff receives email

All working? You're all set! 🎉

## 🆘 Need Help?

1. Check the test page: `/staff/email-test`
2. Review logs: `writable/logs/`
3. Read full guide: `EMAIL_NOTIFICATION_GUIDE.md`
4. Contact system administrator

---

**Setup Time:** 5 minutes  
**Difficulty:** Easy  
**Impact:** High (better communication, faster response times)
