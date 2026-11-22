# Email Notification System - Quick Reference

## ✅ System Status: **FULLY FUNCTIONAL**

---

## Quick Test Commands

### Test Email Configuration
```bash
php spark test:email-notification
```
Checks configuration and sends a test assignment email.

### Test Database Integration
```bash
php spark test:real-notification
```
Creates a notification in database AND sends email.

### Test All Notification Types
```bash
php spark test:all-notifications
```
Sends all three notification types: assignment, status update, task routed.

---

## Web Interface

**URL:** http://localhost/ict/public/staff/email-test

**Features:**
- View configuration status
- Send test emails to any address
- Accessible to all authenticated staff

---

## Notification Types

### 1. Assignment Notification 🔔
**Triggered When:** A task is assigned to a staff member  
**Contains:** Request number, client name, office, notes, task type  
**Color:** Blue (#0056b3)

### 2. Status Update Notification 📊
**Triggered When:** Task status changes  
**Contains:** Request number, status change (from → to), staff who updated  
**Color:** Green (#28a745)

### 3. Task Routed Notification 🔄
**Triggered When:** A task is transferred to another staff member  
**Contains:** Request number, routing source, routing notes  
**Color:** Cyan (#17a2b8)

---

## Current Configuration

**Email Destination:** sksuictsystem@sksu.edu.ph (Centralized)  
**SMTP Server:** smtp.gmail.com:587 (TLS)  
**From Address:** noreply@sksu.edu.ph  
**From Name:** SKSU ICT Service Management

---

## Configuration File

**Location:** `.env` (in project root)

```ini
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'penafielliezl1122@gmail.com'
email.SMTPPass = 'nrya lrlj ccal fvpd'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'
email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

---

## Switching Email Modes

### Centralized Mode (Current) ✅
**All notifications → One email address**

Keep this line in `.env`:
```ini
email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

### Individual Mode
**Each user → Their own email**

Comment out or remove:
```ini
# email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

---

## Logs Location

**Path:** `writable/logs/log-YYYY-MM-DD.log`

**Search for email events:**
```bash
# Windows PowerShell
Get-Content "writable/logs/log-2026-11-24.log" | Select-String "email"

# Linux/Mac
grep -i "email" writable/logs/log-2026-11-24.log
```

---

## Troubleshooting

### Problem: Emails not sending
1. Run: `php spark test:email-notification`
2. Check logs: `writable/logs/`
3. Verify .env file has correct SMTP settings
4. Confirm Gmail App Password is valid

### Problem: "Email not configured" error
- Update `.env` with valid SMTP credentials
- Ensure SMTPUser and SMTPPass are set

### Problem: Authentication failed
- Verify Gmail App Password is correct
- Ensure 2FA is enabled on Gmail account
- Regenerate App Password if needed

---

## System Integration

Email notifications are automatically sent by:
- ✅ Task assignment (TaskManagerService)
- ✅ Task reassignment (TaskManagerService)
- ✅ Status changes (StatusTransitionService)
- ✅ Task routing (MyTaskController)
- ✅ ID request assignment (IdManagementService)
- ✅ Password reset ticket assignment (ResetTicketService)

---

## Performance

**Average Email Send Time:** 6-7 seconds per email

**Components:**
- Connection: ~1 second
- Authentication: ~1 second  
- Message transmission: ~4-5 seconds

---

## Security Notes

⚠️ **Never commit .env file to version control**  
⚠️ **Use Gmail App Password, not regular password**  
⚠️ **Keep SMTP credentials secure**  
✅ **TLS encryption enabled by default**

---

## Contact Information

**System:** SKSU ICT Service Management System  
**Email Destination:** sksuictsystem@sksu.edu.ph  
**Technical Support:** ICT Department

---

**Last Updated:** November 24, 2026  
**System Version:** CodeIgniter v4.7.5  
**PHPMailer Version:** v7.2.0
