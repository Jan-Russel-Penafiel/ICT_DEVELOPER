# Email Notification System - Testing Checklist

## Pre-Testing Setup

### 1. Configure Email Credentials ⚙️
- [ ] Open `.env` file in project root
- [ ] Update `email.SMTPUser` with real Gmail address
- [ ] Update `email.SMTPPass` with App Password from https://myaccount.google.com/apppasswords
- [ ] Save the file
- [ ] Restart XAMPP (if needed)

**Example:**
```env
email.SMTPUser = 'ictservices@sksu.edu.ph'
email.SMTPPass = 'abcd efgh ijkl mnop'
```

---

## Phase 1: Configuration Validation ✅

### Test 1.1: CLI Configuration Test
**Command:**
```bash
cd C:\xampp\htdocs\ict
php test_email_config.php
```

**Expected Results:**
- [ ] Shows configuration status table
- [ ] All settings show green checkmarks (✓)
- [ ] No red X marks (✗)
- [ ] Shows "✅ EMAIL CONFIGURATION OK"
- [ ] Shows "✅ SMTP CONNECTION SUCCESSFUL"

**If Failed:**
- Check .env file has correct values
- Verify no typos in email or password
- Make sure 2FA is enabled on Google Account

---

### Test 1.2: Web Configuration Check
**URL:** `http://localhost/ict/public/staff/email-test`

**Expected Results:**
- [ ] Green badge: "Email notifications are enabled"
- [ ] Configuration table shows all values
- [ ] Password shows as "••••••••"
- [ ] "Send Test Email" button is enabled (not greyed out)

**If Failed:**
- Refresh the page after updating .env
- Check browser console for errors
- Verify you're logged in as superuser

---

### Test 1.3: Diagnostics Dashboard Check
**URL:** `http://localhost/ict/public/staff/email-diagnostics`

**Expected Results:**
- [ ] "Email Configuration" card shows green border and "Configured" badge
- [ ] "SMTP Connection" card shows green border and "Connected" badge
- [ ] All configuration rows show green checkmarks (✓)
- [ ] PHPMailer shows as "Installed"
- [ ] OpenSSL shows as "Loaded"
- [ ] Test form is enabled

**If Failed:**
- Check all previous tests passed
- Verify SMTP credentials are correct
- Check firewall allows port 587

---

## Phase 2: Email Sending Tests 📧

### Test 2.1: Simple Test Email
**URL:** `http://localhost/ict/public/staff/email-test`

**Steps:**
1. Enter your email address
2. Click "Send Test Email"
3. Check your inbox (and spam folder)

**Expected Results:**
- [ ] Success message: "Test email sent successfully!"
- [ ] Received email with subject: "Test Email - SKSU ICT Notification System"
- [ ] Email shows correct configuration details
- [ ] Email is formatted properly (HTML)

**If Failed:**
- Check spam/junk folder
- Verify email address is correct
- Check server logs: `writable/logs/log-[today's date].log`
- Look for "Email sent successfully" in logs

---

### Test 2.2: All Notification Types Test
**URL:** `http://localhost/ict/public/staff/email-diagnostics`

**Steps:**
1. Scroll to "Test All Notification Types" section
2. Enter your email address
3. Click "Send All Test Emails (3)"
4. Check your inbox

**Expected Results:**
- [ ] Success message: "All 3 test emails sent successfully"
- [ ] Received 3 emails:
  - [ ] "New Task Assigned: TEST-ASSIGN-001"
  - [ ] "Task Status Updated: TEST-STATUS-001"
  - [ ] "Task Routed to You: TEST-ROUTED-001"
- [ ] All emails have proper formatting
- [ ] All emails have clickable buttons

**If Failed:**
- Check if you received some but not all (partial success)
- Check spam folder
- Review logs for specific errors
- Try sending them individually from simple test

---

## Phase 3: Integration Testing 🔗

### Test 3.1: Assignment Notification
**Steps:**
1. Log in as a user with permission to assign tasks
2. Go to a repair request or other task
3. Assign the task to another staff member
4. Ask the staff member to check their email

**Expected Results:**
- [ ] Assignment completes successfully
- [ ] Assigned staff receives email notification
- [ ] Email subject: "New Task Assignment: [REQUEST-NO]"
- [ ] Email contains correct task details
- [ ] "View Task Details" button works
- [ ] In-app notification also created

**If Failed:**
- Check assigned staff has email in their account
- Verify staff user record in database has email
- Check logs for errors during assignment
- Verify notification was created in database

---

### Test 3.2: Status Update Notification
**Steps:**
1. Have a staff member assigned to a task
2. Update the task status (e.g., pending → in_progress)
3. Check supervisor's email

**Expected Results:**
- [ ] Status update saves successfully
- [ ] Supervisor receives email notification
- [ ] Email subject: "Task Status Update: [REQUEST-NO]"
- [ ] Email shows status change (from → to)
- [ ] Email shows who made the change
- [ ] In-app notification also created

**If Failed:**
- Verify supervisor is set for the task
- Check supervisor has email address
- Review logs for notification creation
- Verify status actually changed

---

### Test 3.3: Task Routing Notification
**Steps:**
1. Have a task assigned to you
2. Route/transfer the task to another staff member
3. Check target staff member's email

**Expected Results:**
- [ ] Task routing completes successfully
- [ ] Target staff receives email notification
- [ ] Email subject: "Task Routed to You: [REQUEST-NO]"
- [ ] Email shows who routed it
- [ ] Email includes routing notes
- [ ] In-app notification also created

**If Failed:**
- Check routing functionality works in app
- Verify target user has email address
- Review logs for routing operation
- Check if notification record was created

---

## Phase 4: Error Handling Tests ⚠️

### Test 4.1: Invalid Email Address
**Steps:**
1. Go to email test page
2. Enter invalid email: "not-an-email"
3. Try to send

**Expected Results:**
- [ ] Shows error: "Invalid email address"
- [ ] No email is sent
- [ ] No errors in logs

---

### Test 4.2: Missing Configuration (Rollback Test)
**Steps:**
1. Temporarily change .env: `email.SMTPUser = 'your-email@gmail.com'`
2. Try to send test email

**Expected Results:**
- [ ] Configuration status shows red X
- [ ] Test button is disabled
- [ ] Warning: "Email service is not properly configured"
- [ ] No SMTP errors in logs (just warnings)

**After Test:**
- [ ] Restore correct .env values
- [ ] Verify tests still pass

---

## Phase 5: Logs & Monitoring 📊

### Test 5.1: Log Messages
**Location:** `writable/logs/log-[YYYY-MM-DD].log`

**Check for:**
- [ ] "Email sent successfully to [email]" (after successful sends)
- [ ] "Email not sent: Email service is not properly configured" (when not configured)
- [ ] No repeated SMTP authentication errors
- [ ] No PHP errors or exceptions

---

### Test 5.2: Database Records
**Check `notifications` table:**

```sql
SELECT * FROM notifications 
WHERE created_at >= CURRENT_DATE 
ORDER BY created_at DESC 
LIMIT 10;
```

**Expected:**
- [ ] Notification records created for each action
- [ ] `type` field is correct (assignment, status_update, etc.)
- [ ] `data` field contains JSON with task info
- [ ] `user_id` matches target recipient
- [ ] `is_read` starts as 0

---

## Phase 6: Performance & Reliability 🚀

### Test 6.1: Multiple Rapid Assignments
**Steps:**
1. Assign 5 tasks quickly (within 1 minute)
2. Check all emails are received

**Expected Results:**
- [ ] All 5 emails received
- [ ] No errors or timeouts
- [ ] Emails arrive in order
- [ ] No duplicate emails

---

### Test 6.2: Concurrent Users
**Steps:**
1. Have 2-3 users assign tasks simultaneously
2. Check all emails are received

**Expected Results:**
- [ ] All emails sent successfully
- [ ] No conflicts or errors
- [ ] Each user receives correct email

---

## Final Verification ✅

### Production Readiness Checklist
- [ ] All Phase 1 tests passed (Configuration)
- [ ] All Phase 2 tests passed (Email Sending)
- [ ] All Phase 3 tests passed (Integration)
- [ ] All Phase 4 tests passed (Error Handling)
- [ ] All Phase 5 checks passed (Logs & DB)
- [ ] All Phase 6 tests passed (Performance)
- [ ] Documentation is complete
- [ ] Team trained on email system
- [ ] .env file has production credentials
- [ ] Backup configuration documented

---

## Troubleshooting Quick Reference

### Issue: No emails received
1. Check spam folder
2. Verify recipient email address
3. Check logs for "Email sent successfully"
4. Run CLI test: `php test_email_config.php`

### Issue: SMTP authentication error
1. Regenerate App Password
2. Verify 2FA is enabled
3. Check for typos in .env
4. Try different Gmail account

### Issue: Configuration shows as not configured
1. Check .env file saved
2. Verify no placeholder values
3. Restart Apache/PHP
4. Clear any caches

### Issue: Test email works but real emails don't
1. Check user has email address in database
2. Verify notification model is called
3. Check logs for specific errors
3. Verify EmailService is being used correctly

---

## Test Results Summary

**Date:** _______________  
**Tester:** _______________

| Phase | Tests Passed | Tests Failed | Notes |
|-------|--------------|--------------|-------|
| Phase 1: Configuration | __ / 3 | | |
| Phase 2: Email Sending | __ / 2 | | |
| Phase 3: Integration | __ / 3 | | |
| Phase 4: Error Handling | __ / 2 | | |
| Phase 5: Logs & Monitoring | __ / 2 | | |
| Phase 6: Performance | __ / 2 | | |
| **TOTAL** | **__ / 14** | | |

**Overall Status:** 
- [ ] ✅ PASS - Ready for production
- [ ] ⚠️ PARTIAL - Some issues need fixing
- [ ] ❌ FAIL - Major issues found

**Signature:** _______________

---

**Document Version:** 1.0  
**Last Updated:** January 2024
