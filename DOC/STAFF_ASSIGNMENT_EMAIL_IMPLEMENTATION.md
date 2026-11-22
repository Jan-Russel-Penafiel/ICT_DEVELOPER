# Staff Assignment Email Notification Implementation

## Overview

This document describes how email notifications are sent when **Superusers, MIS Chairperson, or MIT Chairperson** assign tasks to staff members.

---

## System Roles

### Users Who Can Assign Tasks
1. **Superadmin** - Complete system access
2. **Admin** - System configuration and all queues
3. **ICT Director** - Oversees all departments
4. **MIT Chairperson** - Manages MIT department staff
5. **MIS Chairperson** - Manages MIS department staff

### Users Who Receive Task Assignments
1. **Staff** - Department staff members
2. **ICT** - ICT staff members

---

## Email Notification Flow

### When Task is Assigned

```
Superuser/Chairperson → Assigns Task → Staff Member
                                         ↓
                                    Database Record Created
                                         ↓
                                    Notification Created
                                         ↓
                                    Email Sent to STAFF EMAIL
```

### Key Points

✅ **Assignment emails are ALWAYS sent to the staff member's actual email address**  
✅ Centralized email setting is **bypassed** for assignment notifications  
✅ Staff must have an email address in their user profile  
✅ Email contains full task details (request no, client, office, notes)

---

## Implementation Details

### 1. Task Assignment Controller

**File:** `app/Controllers/Staff/TaskAssignmentController.php`

```php
public function assign(): ResponseInterface
{
    // Validates request
    // Checks permissions (department match for chairpersons)
    // Calls TaskManagerService
}
```

**Endpoints:**
- `POST /staff/tasks/assign` - Assign new task
- Requires authentication
- Validates department permissions for chairpersons

### 2. Task Manager Service

**File:** `app/Services/TaskManagerService.php`

```php
public function assignTask(
    int $requestId,
    int $assignedToUserId,      // Staff member receiving task
    int $assignedByUserId,       // Superuser/Chairperson assigning
    ?string $notes = null,
    string $requestType = 'repair_request'
): array
```

**Process:**
1. Validates request exists
2. Creates task assignment record
3. Updates request status (for repair requests)
4. Records in assignment history
5. **Creates notification** (triggers email)

### 3. Notification Model

**File:** `app/Models/NotificationModel.php`

```php
public function createAssignmentNotification(
    int $userId,              // Staff member user ID
    int $requestId,
    array $data,
    string $requestType
): int|false
```

**Email Logic:**
```php
// For assignment notifications, ALWAYS use staff email
if ($type === 'assignment' && !empty($userEmail)) {
    $recipientEmail = $userEmail;        // Staff member's email
    $recipientName = $userName;           // Staff member's name
}
```

### 4. Email Service

**File:** `app/Services/EmailService.php`

```php
public function sendAssignmentNotification(
    string $recipientEmail,    // Staff email address
    string $recipientName,     // Staff username
    array $data
): bool
```

**Email Content:**
- Professional HTML template with blue header
- Request number
- Client/Requester name
- Office/Campus
- Task type
- Assignment notes from supervisor
- "View Task Details" button linking to dashboard

---

## Email Template

### Assignment Notification Email

**Subject:** `New Task Assigned: {REQUEST_NO}`

**Contains:**
- 🔔 Header: "New Task Assignment"
- Staff member's name
- Request details
- Client information
- Office/Campus
- Assignment notes from supervisor
- Link to dashboard
- Professional footer

**Colors:** Blue theme (#0056b3)

---

## Configuration

### Environment Variables (.env)

```ini
# Email Settings
email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'

# Centralized email (NOT used for assignment notifications)
email.centralizedNotificationEmail = 'sksuictsystem@sksu.edu.ph'
```

### Important Note

**The centralized email setting does NOT affect assignment notifications.**

- ✅ Assignment emails → Staff member's email
- ⚠️ Other notifications → Centralized email (if configured)

---

## Staff Email Requirement

### How Staff Get Email Addresses

Staff email addresses come from the **users** table through Shield authentication:

```sql
SELECT users.id, users.username, auth_identities.secret as email
FROM users
JOIN auth_identities ON auth_identities.user_id = users.id 
WHERE auth_identities.type = 'email_password'
```

### Adding Email to Staff Account

1. **During Registration:** Staff registers with email
2. **Admin Panel:** Update user email through user management
3. **Database Direct:** Insert into `auth_identities` table

**Schema:**
```sql
INSERT INTO auth_identities (user_id, type, secret)
VALUES (staff_user_id, 'email_password', 'staff@sksu.edu.ph');
```

---

## Testing

### Test Command

```bash
php spark test:staff-assignment-email
```

**What it tests:**
1. ✓ Email configuration validation
2. ✓ Lists all staff users with email addresses
3. ✓ Creates test assignment notification
4. ✓ Sends email to staff member's actual email
5. ✓ Verifies email delivery

### Manual Testing Steps

1. **Login as Superuser/Chairperson**
2. **Navigate to task queue** (e.g., Repair Requests Queue)
3. **Click "Assign" on a pending request**
4. **Select a staff member from dropdown**
5. **Add assignment notes**
6. **Click "Assign Task"**
7. **Check staff member's email inbox**

Expected Result:
- ✅ Email received at staff member's email address
- ✅ Email contains task details
- ✅ Email has professional formatting
- ✅ "View Task Details" button works

---

## Request Types Supported

### 1. Repair Requests (repair_request)
- Hardware/software repair tasks
- Status: pending → received when assigned
- Contains: client name, office, issue description

### 2. ID Requests (id_request)
- Student ID card production
- Contains: student name, campus, student number

### 3. ID Replacement (replacement)
- Lost/damaged ID replacement
- Contains: student name, campus, reason

### 4. Password Reset (reset)
- Account password reset requests
- Contains: student number, requester name

---

## Integration Points

### Where Assignment Happens

1. **Repair Requests Queue**
   - Path: `/staff/repair-requests`
   - Superusers/Chairpersons assign repair tasks

2. **ID Requests Queue**
   - Path: `/staff/id-requests`
   - ICT/Chairpersons assign ID production tasks

3. **Password Reset Queue**
   - Path: `/staff/reset-requests`
   - Chairpersons assign reset tasks

4. **Task Monitoring Dashboard**
   - Path: `/staff/tasks-monitoring`
   - Chairpersons can reassign tasks

---

## Database Schema

### Relevant Tables

**task_assignments**
```sql
id, request_id, request_type, assigned_to_user_id, 
assigned_by_user_id, assignment_notes, assigned_at, deleted_at
```

**notifications**
```sql
id, user_id, type, request_id, request_type, message, 
data, is_read, read_at, created_at, deleted_at
```

**assignment_history**
```sql
id, request_id, request_type, event_type, from_user_id, 
to_user_id, notes, metadata, created_at
```

---

## Logging

### Log Entries to Look For

**Successful Assignment:**
```
INFO - Sending assignment email notification to staff user {ID} ({username}) at {email}
INFO - sendAssignmentNotification called for {email}
INFO - Attempting to send email to {email} with subject: New Task Assigned: {request_no}
INFO - Email sent successfully to {email}
```

**Failed Assignment:**
```
WARNING - Cannot send email notification: User {ID} (username: {username}) has no email address
ERROR - Failed to send email notification: {error_message}
```

**Log Location:** `writable/logs/log-YYYY-MM-DD.log`

---

## Troubleshooting

### Email Not Received by Staff

**Problem:** Staff member doesn't receive assignment email

**Solutions:**

1. **Check staff has email address**
   ```bash
   php spark test:staff-assignment-email
   ```
   
2. **Verify SMTP configuration**
   ```bash
   php spark test:email-notification
   ```

3. **Check spam folder**
   - Email might be filtered as spam
   - Add sender to safe list

4. **Review logs**
   ```bash
   # Windows
   Get-Content writable/logs/log-YYYY-MM-DD.log | Select-String "email"
   
   # Linux/Mac
   grep -i "email" writable/logs/log-YYYY-MM-DD.log
   ```

5. **Verify user profile**
   ```sql
   SELECT u.id, u.username, ai.secret as email
   FROM users u
   LEFT JOIN auth_identities ai ON ai.user_id = u.id AND ai.type = 'email_password'
   WHERE u.id = {staff_user_id};
   ```

### Common Issues

**Issue:** "User has no email address"
- **Cause:** Staff user account has no email in auth_identities
- **Fix:** Add email to user profile through admin panel

**Issue:** "Email configuration not valid"
- **Cause:** SMTP credentials in .env are incorrect
- **Fix:** Update .env with valid Gmail App Password

**Issue:** "Authentication failed"
- **Cause:** Gmail App Password is wrong or expired
- **Fix:** Regenerate App Password in Google Account settings

---

## Security Considerations

### Permission Checks

The system validates that:
1. ✅ Only authorized users can assign tasks
2. ✅ Chairpersons can only assign to their department staff
3. ✅ ICT Director can assign to any department
4. ✅ Staff member exists and is active

### Email Security

- ✅ TLS encryption for SMTP connection
- ✅ Gmail App Password (not regular password)
- ✅ No sensitive data in email subject
- ✅ Credentials stored in .env (not version controlled)

---

## Performance

### Email Send Times

- **Connection:** ~1 second
- **Authentication:** ~1 second
- **Message transmission:** ~4-5 seconds
- **Total:** ~6-7 seconds per email

### Async Processing

Currently emails are sent synchronously during task assignment. For high-volume systems, consider:
- Queue-based email sending (Redis/Database queue)
- Background job processing
- Batch email sending

---

## Future Enhancements

### Potential Improvements

1. **Email Templates**
   - Customizable email templates per department
   - Branded templates with school logo

2. **Notification Preferences**
   - Allow staff to opt-in/opt-out of email notifications
   - Choose notification frequency (instant, daily digest)

3. **Multiple Email Addresses**
   - Support multiple email addresses per staff
   - CC/BCC options for supervisors

4. **SMS Notifications**
   - Add SMS notifications alongside email
   - Critical task assignments via SMS

5. **Push Notifications**
   - Browser push notifications
   - Mobile app notifications

---

## API Documentation

### Assign Task Endpoint

**POST** `/staff/tasks/assign`

**Request Body:**
```json
{
  "request_id": 123,
  "assigned_to_user_id": 5,
  "assignment_notes": "Please handle this urgently",
  "request_type": "repair_request"
}
```

**Response (Success):**
```json
{
  "success": true,
  "assignment_id": 456,
  "message": "Task assigned successfully"
}
```

**Response (Error):**
```json
{
  "success": false,
  "message": "Staff member does not belong to your department"
}
```

---

## Conclusion

The staff assignment email notification system is **fully implemented and functional**. When Superusers, MIS Chairperson, or MIT Chairperson assign tasks to staff members, email notifications are automatically sent to the staff member's registered email address.

### Key Features

✅ **Automatic email notifications** when tasks are assigned  
✅ **Professional HTML email templates** with task details  
✅ **Proper permission checks** for department-based assignments  
✅ **Comprehensive logging** for troubleshooting  
✅ **Database tracking** of all assignments and notifications  
✅ **Direct to staff email** (bypasses centralized email for assignments)

---

**Document Version:** 1.0  
**Last Updated:** November 24, 2026  
**System Version:** CodeIgniter v4.7.5  
**PHPMailer Version:** v7.2.0
