# Notification System - Flow Diagram

## System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    NOTIFICATION SYSTEM                           │
└─────────────────────────────────────────────────────────────────┘

                    Frontend (Browser)
    ┌──────────────────────────────────────────────────┐
    │  Navigation Bar with Notification Bell 🔔        │
    │  - Shows badge with unread count                 │
    │  - Auto-refreshes every 30 seconds               │
    │  - Clicking opens notification center            │
    └──────────────────┬───────────────────────────────┘
                       │
                       │ AJAX Poll (every 30s)
                       ↓
    ┌──────────────────────────────────────────────────┐
    │    NotificationsController (API)                 │
    │  - getUnreadCount()                              │
    │  - getRecent()                                   │
    │  - markAsRead()                                  │
    │  - markAllAsRead()                               │
    └──────────────────┬───────────────────────────────┘
                       │
                       │ Fetch from DB
                       ↓
    ┌──────────────────────────────────────────────────┐
    │    NotificationModel                             │
    │  - getUnreadForUser()                            │
    │  - getUnreadCount()                              │
    │  - createAssignmentNotification()                │
    │  - createStatusUpdateNotification()              │
    └──────────────────────────────────────────────────┘
                       │
                       │ Store/Retrieve
                       ↓
    ┌──────────────────────────────────────────────────┐
    │    Database: notifications table                 │
    │  - user_id, type, request_id, request_type       │
    │  - message, data, is_read, read_at               │
    │  - created_at, updated_at, deleted_at            │
    └──────────────────────────────────────────────────┘
```

## Notification Creation Flow

### Flow 1: Task Assignment Notification

```
┌─────────────────┐
│ MIS/MIT Chair   │
│ (Supervisor)    │
└────────┬────────┘
         │
         │ 1. Assigns task to staff
         ↓
┌──────────────────────────────────┐
│ TaskAssignmentController         │
│ → assign()                       │
└────────┬─────────────────────────┘
         │
         │ 2. Calls service
         ↓
┌──────────────────────────────────┐
│ TaskManagerService               │
│ → assignTask()                   │
│ → reassignTask()                 │
└────────┬─────────────────────────┘
         │
         │ 3. Creates assignment
         │ 4. Creates notification
         ↓
┌──────────────────────────────────┐
│ NotificationModel                │
│ → createAssignmentNotification() │
└────────┬─────────────────────────┘
         │
         │ 5. Saves to database
         ↓
┌──────────────────────────────────┐
│ Database: notifications          │
│ Type: "assignment"               │
│ User: assigned_staff_id          │
└────────┬─────────────────────────┘
         │
         │ 6. Staff polls and sees badge
         ↓
┌──────────────────────────────────┐
│ Staff Member                     │
│ Receives notification 🔔         │
└──────────────────────────────────┘
```

### Flow 2: Status Update Notification

```
┌─────────────────┐
│ Staff Member    │
└────────┬────────┘
         │
         │ 1. Updates task status
         │    (e.g., Received → Diagnosed)
         ↓
┌──────────────────────────────────┐
│ RepairRequestService             │
│ → saveDiagnosis()                │
│ → saveAssessment()               │
│ → saveConforme()                 │
└────────┬─────────────────────────┘
         │
         │ 2. Calls transition
         ↓
┌──────────────────────────────────┐
│ StatusTransitionService          │
│ → transition()                   │
└────────┬─────────────────────────┘
         │
         │ 3. Updates status in DB
         │ 4. Logs to status_log
         │ 5. Calls notification
         ↓
┌──────────────────────────────────┐
│ StatusTransitionService          │
│ → notifySupervisorOnStatusUpdate│
└────────┬─────────────────────────┘
         │
         │ 6. Gets assignment details
         │ 7. Finds supervisor ID
         ↓
┌──────────────────────────────────┐
│ NotificationModel                │
│ → createStatusUpdateNotification│
└────────┬─────────────────────────┘
         │
         │ 8. Saves to database
         ↓
┌──────────────────────────────────┐
│ Database: notifications          │
│ Type: "status_update"            │
│ User: supervisor_id              │
└────────┬─────────────────────────┘
         │
         │ 9. Supervisor polls and sees
         ↓
┌──────────────────────────────────┐
│ MIS/MIT Chair (Supervisor)       │
│ Receives notification 🔔         │
└──────────────────────────────────┘
```

### Flow 3: Task Routing Notification

```
┌─────────────────┐
│ Staff Member A  │
└────────┬────────┘
         │
         │ 1. Routes task to Staff B
         ↓
┌──────────────────────────────────┐
│ MyTaskController                 │
│ → routeTask()                    │
└────────┬─────────────────────────┘
         │
         │ 2. Validates permissions
         │ 3. Soft deletes current assignment
         │ 4. Creates new assignment
         ↓
┌──────────────────────────────────┐
│ TaskAssignmentModel              │
│ → delete(old_assignment)         │
│ → insert(new_assignment)         │
└────────┬─────────────────────────┘
         │
         │ 5. Logs routing event
         │ 6. Creates notification
         ↓
┌──────────────────────────────────┐
│ NotificationModel                │
│ → insert([type: task_routed])    │
└────────┬─────────────────────────┘
         │
         │ 7. Saves to database
         ↓
┌──────────────────────────────────┐
│ Database: notifications          │
│ Type: "task_routed"              │
│ User: staff_B_id                 │
└────────┬─────────────────────────┘
         │
         │ 8. Staff B polls and sees
         ↓
┌──────────────────────────────────┐
│ Staff Member B                   │
│ Receives notification 🔔         │
└──────────────────────────────────┘
```

## Data Flow: Polling & Badge Update

```
Frontend (Browser)
         │
         │ Every 30 seconds
         ↓
   AJAX Request
   GET /staff/notifications/unread-count
         │
         ↓
NotificationsController::getUnreadCount()
         │
         │ Query database
         ↓
SELECT COUNT(*) FROM notifications 
WHERE user_id = ? AND is_read = 0
         │
         ↓
Return JSON: { "success": true, "count": 5 }
         │
         ↓
JavaScript updates badge
         │
         ↓
Badge shows "5" in red circle 🔴
```

## User Interaction Flow

### Reading Notifications

```
User clicks bell icon 🔔
         │
         ↓
Browser navigates to /staff/notifications
         │
         ↓
NotificationsController::index()
         │
         │ Get paginated notifications
         ↓
NotificationModel::getNotificationsForUser()
         │
         ↓
Render notifications view
         │
         ├─→ Unread notifications (blue border)
         └─→ Read notifications (faded)
         │
User clicks "Mark as Read" ✓
         │
         ↓
AJAX POST /staff/notifications/{id}/mark-read
         │
         ↓
NotificationModel::markAsRead()
         │
         │ UPDATE notifications 
         │ SET is_read = 1, read_at = NOW()
         ↓
Return success response
         │
         ↓
JavaScript updates UI
         │
         ├─→ Removes blue border
         ├─→ Removes "NEW" badge
         ├─→ Shows checkmark ✓
         └─→ Decrements badge counter
```

## Request Type Support

```
┌──────────────────────────────────────────────┐
│           Supported Request Types             │
├──────────────────────────────────────────────┤
│ 1. repair_request    → Service repairs        │
│ 2. id_request        → ID card requests       │
│ 3. replacement       → ID replacements        │
│ 4. reset             → Password resets        │
└──────────────────────────────────────────────┘
                    │
                    │ All use same notification system
                    ↓
        ┌───────────────────────────┐
        │  Unified Notification     │
        │  - One table              │
        │  - One controller         │
        │  - One badge              │
        │  - One interface          │
        └───────────────────────────┘
```

## Database Schema Flow

```
┌──────────────────────────────────────────────┐
│          notifications table                  │
├──────────────────────────────────────────────┤
│ id              BIGINT (PK, AUTO)            │
│ user_id         INT (FK → users.id)          │
│ type            VARCHAR(50)                   │
│                 • assignment                  │
│                 • status_update               │
│                 • task_routed                 │
│ request_id      INT (nullable)                │
│ request_type    VARCHAR(50)                   │
│                 • repair_request              │
│                 • id_request                  │
│                 • replacement                 │
│                 • reset                       │
│ message         VARCHAR(500)                  │
│ data            TEXT (JSON)                   │
│ is_read         TINYINT(1) DEFAULT 0         │
│ read_at         DATETIME (nullable)           │
│ created_at      DATETIME                      │
│ updated_at      DATETIME                      │
│ deleted_at      DATETIME (soft delete)        │
└──────────────────────────────────────────────┘
         │
         │ Indexed on:
         ├─→ user_id
         ├─→ is_read
         └─→ created_at
```

## Error Handling Flow

```
Operation starts (e.g., assign task)
         │
         ↓
try {
    Create assignment ✓
         │
         ↓
    try {
        Create notification
         │
         ↓
        Save to database ✓
    }
    catch (NotificationError) {
         │
         ↓
        Log error ⚠
         │
         └─→ Continue (don't fail main operation)
    }
}
catch (AssignmentError) {
         │
         ↓
    Rollback transaction ✗
         │
         ↓
    Return error to user
}
         │
         ↓
Main operation completes successfully ✓
(even if notification failed)
```

## Security Flow

```
User makes request
         │
         ↓
Authentication middleware checks session
         │
         ├─→ Not logged in → Redirect to login
         │
         ↓
Authorization filter checks permissions
         │
         ├─→ Wrong role → 403 Forbidden
         │
         ↓
Controller validates ownership
         │
         ├─→ Not user's notification → 404 Not Found
         │
         ↓
CSRF token validated
         │
         ├─→ Invalid token → 400 Bad Request
         │
         ↓
Process request safely ✓
```

## Performance Optimization

```
Frontend Polling (every 30s)
         │
         │ Lightweight query
         ↓
SELECT COUNT(*) FROM notifications
WHERE user_id = ? AND is_read = 0
         │
         │ Fast: uses index on (user_id, is_read)
         │ Result: <10ms
         ↓
Return only count, not full data
         │
         │ Minimal bandwidth
         ↓
Update badge in browser
         │
         │ No full page reload
         ↓
User experience: seamless ✓
```

## Integration Points

```
┌─────────────────────────────────────────────┐
│  Existing System Components                  │
└─────────────────────────────────────────────┘
         │
         ├──→ TaskAssignmentController
         │    → Auto-creates notifications ✓
         │
         ├──→ StatusTransitionService
         │    → Auto-notifies supervisors ✓
         │
         ├──→ MyTaskController
         │    → Notifies on routing ✓
         │
         └──→ RepairRequestService
              → Uses StatusTransitionService ✓
         
         No changes needed to existing workflows!
```

## Summary

```
┌────────────────────────────────────────────┐
│  Notification System at a Glance           │
├────────────────────────────────────────────┤
│  • Automatic notification creation         │
│  • Real-time badge updates (30s poll)      │
│  • Bi-directional communication            │
│  • Support for all request types           │
│  • Secure and performant                   │
│  • Non-blocking architecture               │
│  • Complete audit trail                    │
└────────────────────────────────────────────┘
```
