# Notification System Implementation

## Overview

A comprehensive notification system has been implemented to keep MIS/MIT chairpersons (supervisors) and staff members informed about task assignments and status updates in real-time.

## Features

### 1. **Task Assignment Notifications**
When a chairperson (MIS/MIT) assigns or reassigns a task to a staff member:
- The assigned staff receives an instant notification
- Notification includes request details, client name, and assignment notes
- Badge counter updates automatically

### 2. **Status Update Notifications**
When a staff member updates the status of a task (e.g., received → diagnosed → assessed → completed):
- The supervising chairperson receives a notification
- Notification shows the status change (from → to) and who made the update
- Includes any notes or comments added during the status update

### 3. **Task Routing Notifications**
When a staff member routes/passes a task to another staff member:
- The receiving staff member gets a notification
- Notification includes the original requester and routing notes

## System Components

### Database

#### Notifications Table
```sql
CREATE TABLE notifications (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL,
    request_id INT UNSIGNED NULL,
    request_type VARCHAR(50) NULL DEFAULT 'repair_request',
    message VARCHAR(500) NOT NULL,
    data TEXT NULL COMMENT 'JSON data for notification details',
    is_read TINYINT(1) DEFAULT 0,
    read_at DATETIME NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL
);
```

**Supported Request Types:**
- `repair_request` - Service repair requests
- `id_request` - ID card requests
- `replacement` - ID card replacement requests
- `reset` - Password reset requests

**Notification Types:**
- `assignment` - New task assigned
- `status_update` - Task status changed
- `task_routed` - Task passed to another staff

### Backend Components

#### 1. NotificationModel (`app/Models/NotificationModel.php`)
Handles all database operations for notifications:
- `getUnreadForUser()` - Get unread notifications
- `getUnreadCount()` - Get count of unread notifications
- `markAsRead()` - Mark single notification as read
- `markAllAsRead()` - Mark all user notifications as read
- `createAssignmentNotification()` - Create assignment notification
- `createStatusUpdateNotification()` - Create status update notification

#### 2. NotificationsController (`app/Controllers/Staff/NotificationsController.php`)
AJAX endpoints for notifications:
- `GET /staff/notifications` - View all notifications (paginated)
- `GET /staff/notifications/unread-count` - Get unread count
- `GET /staff/notifications/recent` - Get recent notifications
- `POST /staff/notifications/{id}/mark-read` - Mark as read
- `POST /staff/notifications/mark-all-read` - Mark all as read

#### 3. StatusTransitionService (`app/Services/StatusTransitionService.php`)
**Enhanced to create supervisor notifications automatically** when staff updates task status:
- Detects status changes in repair requests, ID requests, etc.
- Gets the assignment details to find the supervisor
- Creates notification with status change details
- Non-blocking: notifications failures don't break status updates

#### 4. TaskManagerService (`app/Services/TaskManagerService.php`)
**Already includes notification creation** for:
- New task assignments
- Task reassignments
- Handles all request types (repair, ID, replacement, reset)

### Frontend Components

#### 1. Notification Bell (in `app/Views/layouts/base.php`)
- Bell icon in the main navigation bar
- Red badge showing unread count
- Auto-updates every 30 seconds via AJAX polling
- Clicking opens the notifications page

#### 2. Notifications Page (`app/Views/staff/notifications.php`)
Full-featured notification center:
- Lists all notifications (unread first)
- Visual distinction between read/unread
- Shows notification type with icons
- Displays full message and metadata
- Individual "mark as read" buttons
- "Mark all as read" button
- Pagination support

## User Flow

### For Chairpersons (MIS/MIT)

#### Assigning a Task:
1. Chairperson goes to queue page (IDs, Repairs, etc.)
2. Clicks "Assign" on a request
3. Selects a staff member from their department
4. Adds assignment notes
5. Clicks "Assign Task"
6. **System automatically notifies the assigned staff**

#### Receiving Status Updates:
1. Staff member updates task status
2. **Chairperson receives notification automatically**
3. Bell badge increments
4. Chairperson clicks bell to view details
5. Can see what changed and who updated it

### For Staff Members

#### Receiving Assignments:
1. **Notification appears automatically when assigned**
2. Bell badge shows unread count
3. Staff clicks bell icon
4. Views assignment details and notes
5. Can mark as read or view the task

#### Notifying Supervisors:
1. Staff updates task status (e.g., marks as "Diagnosed")
2. **System automatically notifies their supervisor**
3. No manual action required

## API Endpoints

### Get Unread Count (Polled by Frontend)
```
GET /staff/notifications/unread-count

Response:
{
    "success": true,
    "count": 5
}
```

### Get Recent Notifications
```
GET /staff/notifications/recent?limit=10

Response:
{
    "success": true,
    "notifications": [...]
}
```

### Mark as Read
```
POST /staff/notifications/{id}/mark-read

Response:
{
    "success": true,
    "message": "Notification marked as read"
}
```

### Mark All as Read
```
POST /staff/notifications/mark-all-read

Response:
{
    "success": true,
    "message": "All notifications marked as read"
}
```

## Notification Data Structure

### Assignment Notification
```json
{
    "request_no": "REQ-2024-001",
    "client_name": "John Doe",
    "office": "Main Campus",
    "assignment_notes": "Urgent - needs immediate attention"
}
```

### Status Update Notification
```json
{
    "request_no": "REQ-2024-001",
    "request_type": "repair_request",
    "client_name": "John Doe",
    "office": "Main Campus",
    "staff_name": "staff_user",
    "from_status": "received",
    "to_status": "diagnosed"
}
```

### Task Routed Notification
```json
{
    "request_no": "REQ-2024-001",
    "request_type": "repair_request",
    "from_user": "staff1",
    "notes": "Routing to hardware specialist"
}
```

## Technical Details

### Polling Mechanism
- Frontend polls every 30 seconds for unread count
- Lightweight AJAX request
- Updates badge counter automatically
- No page refresh required

### Performance Considerations
- Indexed on `user_id`, `is_read`, and `created_at`
- Soft deletes used for data retention
- Pagination for large notification lists
- Cleanup command for old notifications

### Cleanup Command
```bash
GET /staff/notifications/cleanup?days=90
```
Soft-deletes notifications older than 90 days (admin only).

## Integration Points

### When Creating/Updating Status:
Any code that changes a request status should use `StatusTransitionService::transition()`, which automatically:
1. Updates the status
2. Logs to status_log
3. **Creates supervisor notification**

### When Assigning Tasks:
Use `TaskManagerService::assignTask()` or `reassignTask()`, which automatically:
1. Creates/updates assignment
2. Updates request status (for repairs)
3. Logs to assignment_history
4. **Creates staff notification**

### When Routing Tasks:
Use `MyTaskController::routeTask()`, which automatically:
1. Removes current assignment
2. Creates new assignment
3. Logs routing event
4. **Creates notification for new staff**

## Notification Types and Triggers

| Trigger | Recipient | Notification Type | Created By |
|---------|-----------|------------------|------------|
| Chairperson assigns task | Assigned staff | `assignment` | TaskManagerService |
| Chairperson reassigns task | New assigned staff | `assignment` | TaskManagerService |
| Staff updates status | Supervising chairperson | `status_update` | StatusTransitionService |
| Staff routes task | Receiving staff | `task_routed` | MyTaskController |

## Error Handling

- Notification creation failures are logged but don't block operations
- If notification service fails, the core operation (assignment, status update) still completes
- All notification operations are wrapped in try-catch blocks
- Database transactions ensure data consistency

## Security

- Users can only see their own notifications
- Mark as read requires ownership verification
- All endpoints require authentication
- CSRF protection on all POST requests

## Future Enhancements (Optional)

1. **Email notifications** - Send email digest for unread notifications
2. **Push notifications** - Browser push notifications for instant alerts
3. **Notification preferences** - Allow users to configure what they want to be notified about
4. **Notification sounds** - Audio alert for new notifications
5. **Real-time updates** - WebSocket integration for instant delivery
6. **Mobile app notifications** - If mobile app is developed

## Testing

### Manual Testing Checklist

#### As Chairperson:
- [ ] Assign a task - verify staff receives notification
- [ ] Reassign a task - verify new staff receives notification
- [ ] Receive status update notification when staff updates
- [ ] Mark notification as read
- [ ] Mark all notifications as read

#### As Staff:
- [ ] Receive assignment notification
- [ ] Update task status - verify supervisor receives notification
- [ ] Route task - verify receiving staff gets notification
- [ ] View notification list
- [ ] Badge count updates correctly

#### General:
- [ ] Badge appears with correct count
- [ ] Badge updates automatically (wait 30 seconds)
- [ ] Clicking bell opens notifications page
- [ ] Pagination works for many notifications
- [ ] Old notifications can be marked read
- [ ] No duplicate notifications created

## Troubleshooting

### Badge Not Showing
1. Check if user is logged in
2. Verify notifications exist in database
3. Check browser console for JavaScript errors
4. Verify AJAX endpoint returns correct response

### Notifications Not Created
1. Check if migration ran successfully
2. Verify StatusTransitionService is being used
3. Check application logs for errors
4. Verify database permissions

### Polling Not Working
1. Check browser console for AJAX errors
2. Verify endpoint URL is correct
3. Check if CSRF token is present
4. Verify user authentication

## Files Modified/Created

### New Files:
- `app/Controllers/Staff/NotificationsController.php`
- `app/Views/staff/notifications.php`
- `app/Database/Migrations/2027-01-22-000001_AddRequestTypeToNotifications.php`
- `NOTIFICATION_SYSTEM_IMPLEMENTATION.md` (this file)

### Modified Files:
- `app/Services/StatusTransitionService.php` - Added supervisor notifications
- `app/Models/NotificationModel.php` - Added request_type support
- `app/Services/TaskManagerService.php` - Updated notification calls
- `app/Config/Routes.php` - Added notification routes
- `app/Views/layouts/base.php` - Added notification bell and polling script

## Conclusion

The notification system provides real-time awareness for both supervisors and staff members, ensuring:
- Supervisors know when tasks are assigned and updated
- Staff members are immediately aware of new assignments
- No need for manual checking of task queues
- Improved communication and workflow efficiency
- Complete audit trail of all notifications
