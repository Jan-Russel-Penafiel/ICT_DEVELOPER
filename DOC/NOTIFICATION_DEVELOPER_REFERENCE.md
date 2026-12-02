# Notification System - Developer Reference

## Quick Reference for Developers

### Creating Notifications Manually

```php
// Get the notification model
$notificationModel = new \App\Models\NotificationModel();

// Create an assignment notification
$notificationModel->createAssignmentNotification(
    $userId,              // User who will receive notification
    $requestId,           // ID of the request
    [                     // Notification data
        'request_no' => 'REQ-2024-001',
        'client_name' => 'John Doe',
        'office' => 'Main Campus',
        'assignment_notes' => 'Please handle urgently'
    ],
    'repair_request'      // Request type
);

// Create a status update notification
$notificationModel->createStatusUpdateNotification(
    $userId,              // User who will receive notification
    $requestId,           // ID of the request
    [                     // Notification data
        'request_no' => 'REQ-2024-001',
        'client_name' => 'John Doe',
        'office' => 'Main Campus',
        'staff_name' => 'staff_user',
        'from_status' => 'received',
        'to_status' => 'diagnosed'
    ],
    'repair_request'      // Request type
);

// Create a custom notification
$notificationModel->insert([
    'user_id' => $userId,
    'type' => 'custom_type',
    'request_id' => $requestId,
    'request_type' => 'repair_request',
    'message' => 'Custom notification message',
    'data' => json_encode(['key' => 'value']),
    'is_read' => 0
]);
```

### Automatic Notification Triggers

#### Notifications are AUTOMATICALLY created when:

1. **Task is assigned:**
```php
// Using TaskManagerService
$taskService = new \App\Services\TaskManagerService();
$result = $taskService->assignTask($requestId, $staffUserId, $supervisorId, $notes, $requestType);
// → Staff receives notification automatically
```

2. **Task is reassigned:**
```php
$result = $taskService->reassignTask($requestId, $newStaffUserId, $supervisorId, $notes, $requestType);
// → New staff receives notification automatically
```

3. **Status is updated:**
```php
// Using StatusTransitionService
$statusService = new \App\Services\StatusTransitionService(db_connect());
$statusService->transition($table, $id, $newStatus, $allowedStatuses, $entityType, $extra);
// → Supervisor receives notification automatically
```

4. **Task is routed:**
```php
// In MyTaskController::routeTask()
// → Receiving staff gets notification automatically
```

5. **A public request is submitted:**
```php
// In PublicPortalService
$notificationModel->notifyTriadsOfNewRequest($requestId, $requestType, $requestData);
// → Active Triads users receive an in-app notification
```

### Request Types Supported

```php
const REQUEST_TYPES = [
    'repair_request',  // Service repair requests
    'id_request',      // ID card requests
    'replacement',     // ID replacement requests
    'reset'            // Password reset requests
];
```

### Notification Types

```php
const NOTIFICATION_TYPES = [
    'assignment',      // Task assigned/reassigned
    'status_update',   // Task status changed
    'task_routed',     // Task passed to another staff
    'new_request',     // Public request submitted; sent to active Triads users
    'custom'           // Your custom type
];
```

### Reading Notifications

```php
// Get unread notifications for a user
$notifications = $notificationModel->getUnreadForUser($userId, $limit = 50);

// Get unread count
$count = $notificationModel->getUnreadCount($userId);

// Get all notifications with pagination
$notifications = $notificationModel->getNotificationsForUser($userId, $page = 1, $perPage = 25);

// Mark as read
$success = $notificationModel->markAsRead($notificationId);

// Mark all as read for a user
$success = $notificationModel->markAllAsRead($userId);
```

### AJAX Endpoints

```javascript
// Get unread count
fetch('/staff/notifications/unread-count')
    .then(res => res.json())
    .then(data => {
        console.log('Unread count:', data.count);
    });

// Get recent notifications
fetch('/staff/notifications/recent?limit=10')
    .then(res => res.json())
    .then(data => {
        console.log('Recent notifications:', data.notifications);
    });

// Mark as read
fetch('/staff/notifications/123/mark-read', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }
})
    .then(res => res.json())
    .then(data => {
        console.log('Marked as read:', data.success);
    });

// Mark all as read
fetch('/staff/notifications/mark-all-read', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
    }
})
    .then(res => res.json())
    .then(data => {
        console.log('All marked as read:', data.success);
    });
```

### Database Queries

```sql
-- Get unread notifications for a user
SELECT * FROM notifications
WHERE user_id = ? AND is_read = 0
ORDER BY created_at DESC;

-- Get notification count by type
SELECT type, COUNT(*) as count
FROM notifications
GROUP BY type;

-- Get notifications for a specific request
SELECT * FROM notifications
WHERE request_id = ? AND request_type = ?;

-- Mark notification as read
UPDATE notifications
SET is_read = 1, read_at = NOW()
WHERE id = ?;

-- Delete old notifications (cleanup)
DELETE FROM notifications
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

### Adding Notifications to New Features

#### Example: Adding notification to a new service

```php
namespace App\Services;

use App\Models\NotificationModel;

class MyNewService
{
    private NotificationModel $notificationModel;
    
    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
    }
    
    public function performAction($userId, $requestId)
    {
        // Your business logic here
        $result = $this->doSomething();
        
        // Create notification
        try {
            $this->notificationModel->insert([
                'user_id' => $userId,
                'type' => 'my_custom_action',
                'request_id' => $requestId,
                'request_type' => 'repair_request',
                'message' => 'Action completed successfully',
                'data' => json_encode(['details' => 'something']),
                'is_read' => 0
            ]);
        } catch (\Exception $e) {
            // Log error but don't fail the main operation
            log_message('error', 'Failed to create notification: ' . $e->getMessage());
        }
        
        return $result;
    }
}
```

### Best Practices

#### DO:
✅ Use `try-catch` blocks around notification creation
✅ Log notification failures
✅ Let main operations complete even if notification fails
✅ Use descriptive messages
✅ Include relevant data in the `data` field (JSON)
✅ Use appropriate notification types

#### DON'T:
❌ Block main operations if notification fails
❌ Create duplicate notifications for same event
❌ Store sensitive data in notification message
❌ Create notifications for every minor action
❌ Forget to specify request_type

### Error Handling Pattern

```php
// Good pattern - non-blocking
try {
    // Main operation
    $result = $this->performMainOperation();
    
    // Try to create notification
    try {
        $this->notificationModel->createNotification(...);
    } catch (\Exception $e) {
        // Log error but continue
        log_message('error', 'Notification failed: ' . $e->getMessage());
    }
    
    return ['success' => true, 'data' => $result];
} catch (\Exception $e) {
    // Main operation failed
    return ['success' => false, 'error' => $e->getMessage()];
}
```

### Testing Notifications

```php
// PHPUnit test example
public function testNotificationIsCreatedOnAssignment()
{
    $staff = $this->createStaff();
    $supervisor = $this->createSupervisor();
    $request = $this->createRequest();
    
    // Perform action
    $taskService = new TaskManagerService();
    $result = $taskService->assignTask(
        $request->id,
        $staff->id,
        $supervisor->id,
        'Test notes',
        'repair_request'
    );
    
    // Assert notification exists
    $this->assertTrue($result['success']);
    $this->seeInDatabase('notifications', [
        'user_id' => $staff->id,
        'type' => 'assignment',
        'request_id' => $request->id,
        'request_type' => 'repair_request'
    ]);
}
```

### Debugging

#### Check if notification was created:
```php
// In your controller or service
log_message('debug', 'Creating notification for user ' . $userId);
$result = $notificationModel->insert([...]);
log_message('debug', 'Notification created: ' . ($result ? 'yes' : 'no'));
```

#### Enable database query logging:
```php
// In app/Config/Database.php
public $default = [
    // ...
    'DBDebug' => true,  // Enable for development
];
```

#### Check notification in database:
```sql
SELECT * FROM notifications 
WHERE user_id = [your_id]
ORDER BY created_at DESC
LIMIT 10;
```

### Performance Considerations

#### Indexing:
```sql
-- Already included in migration
CREATE INDEX idx_notifications_user_read 
ON notifications (user_id, is_read, created_at);
```

#### Pagination:
```php
// Always paginate for large result sets
$notifications = $notificationModel
    ->where('user_id', $userId)
    ->orderBy('created_at', 'DESC')
    ->paginate(25);
```

#### Cleanup:
```php
// Soft delete old notifications
$notificationModel->softDeleteOldNotifications($days = 90);

// Hard delete old notifications
$notificationModel->deleteOldNotifications($days = 90);
```

### Frontend Integration

#### Update badge count:
```javascript
function updateNotificationBadge() {
    fetch('/staff/notifications/unread-count')
        .then(res => res.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            if (data.count > 0) {
                badge.textContent = data.count > 99 ? '99+' : data.count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        });
}

// Poll every 30 seconds
setInterval(updateNotificationBadge, 30000);
```

#### Show notification toast:
```javascript
fetch('/staff/notifications/recent?limit=1')
    .then(res => res.json())
    .then(data => {
        if (data.notifications.length > 0) {
            const notification = data.notifications[0];
            showToast(notification.message);
        }
    });
```

### Configuration

#### Adjust polling interval:
```javascript
// In layouts/base.php
// Change from 30000 (30 seconds) to your desired value
setInterval(updateNotificationCount, 60000); // 60 seconds
```

#### Adjust pagination size:
```php
// In NotificationsController::index()
$perPage = 50; // Change from 25 to 50
```

#### Adjust cleanup period:
```php
// In NotificationsController::cleanup()
$days = (int) ($this->request->getGet('days') ?? 180); // Change from 90 to 180
```

### Security Checklist

- [x] Authentication required for all endpoints
- [x] Users can only access their own notifications
- [x] CSRF protection on POST requests
- [x] Input validation on all parameters
- [x] SQL injection prevention (query builder)
- [x] XSS prevention (output escaping in views)
- [x] Authorization checks before operations

### Common Issues & Solutions

#### Issue: Notifications not appearing
**Solution:** Check database, verify user_id matches logged-in user

#### Issue: Badge not updating
**Solution:** Check JavaScript console for errors, verify polling is running

#### Issue: Duplicate notifications
**Solution:** Ensure notification creation is not called multiple times

#### Issue: Performance slow with many notifications
**Solution:** Verify indexes exist, use pagination, implement cleanup

### API Response Format

```json
{
    "success": true,
    "count": 5,
    "notifications": [
        {
            "id": 123,
            "user_id": 45,
            "type": "assignment",
            "request_id": 789,
            "request_type": "repair_request",
            "message": "New task assigned: REQ-2024-001",
            "data": "{\"request_no\":\"REQ-2024-001\",\"client_name\":\"John Doe\"}",
            "is_read": 0,
            "read_at": null,
            "created_at": "2024-01-15 10:30:00",
            "updated_at": "2024-01-15 10:30:00",
            "deleted_at": null
        }
    ],
    "message": "Success"
}
```

### Extending the System

#### Add new notification type:
1. Create notification in service/controller
2. Use descriptive type string (e.g., 'equipment_returned')
3. Include relevant data in data field
4. Update frontend to handle new type (optional icon/styling)

#### Add email notifications:
```php
// After creating notification
$this->notificationModel->insert([...]);

// Send email
$email = \Config\Services::email();
$email->setTo($user->email);
$email->setSubject('New Notification');
$email->setMessage($notificationMessage);
$email->send();
```

#### Add push notifications:
```php
// Use a library like web-push
$pushService = new PushNotificationService();
$pushService->send($userId, $notificationMessage);
```

### Quick Commands

```bash
# Run migrations
php spark migrate

# Check migration status
php spark migrate:status

# Rollback last migration
php spark migrate:rollback

# Check routes
php spark routes | grep notification

# Clear cache
php spark cache:clear
```

### Summary

The notification system is designed to be:
- **Automatic** - minimal code needed
- **Non-blocking** - failures don't break operations
- **Flexible** - supports custom notification types
- **Performant** - indexed queries and pagination
- **Secure** - proper authentication and authorization
- **Extensible** - easy to add new features

For questions or issues, refer to:
- `NOTIFICATION_SYSTEM_IMPLEMENTATION.md` - Full technical docs
- `NOTIFICATION_USER_GUIDE.md` - User guide
- `test_notifications.md` - Testing guide
- This file - Developer reference
