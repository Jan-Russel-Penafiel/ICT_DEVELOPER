# Notification System - Testing Guide

## Quick Test Checklist

### Pre-Testing Setup
- [ ] Database migrations are run: `php spark migrate`
- [ ] Server is running (XAMPP Apache and MySQL)
- [ ] You have two accounts:
  - One MIS/MIT chairperson account
  - One staff account in the same department

## Test 1: Assignment Notification (Staff Receives)

### Steps:
1. **Login as MIS/MIT Chairperson**
2. **Navigate to any queue page** (e.g., Repairs: `/staff/repairs`)
3. **Find a request** that is not yet assigned
4. **Click "Assign"** button on that request
5. **Select a staff member** from your department
6. **Add some notes** (e.g., "Please prioritize this request")
7. **Click "Assign Task"**

### Expected Result:
- ✅ Success message appears
- ✅ Request shows as "Assigned" in the queue

### Verify (Login as Staff):
1. **Login as the staff member** you just assigned to
2. **Look at the navigation bar**
3. **Check the bell icon** 🔔

**Expected:**
- ✅ **Red badge appears** with number "1"
- ✅ **Click the bell icon**
- ✅ **See notification** titled "New task assigned: [Request Number]"
- ✅ **Notification shows** client name, office, and your notes

---

## Test 2: Status Update Notification (Supervisor Receives)

### Steps:
1. **Login as the staff member** (from Test 1)
2. **Navigate to "My Tasks"** (`/staff/my-task`)
3. **Find the assigned task**
4. **Update the status** (e.g., click "Receive" or "Diagnosis")
5. **Add notes** about what you did
6. **Submit the update**

### Expected Result:
- ✅ Success message appears
- ✅ Task status changes

### Verify (Login as Chairperson):
1. **Login as the chairperson** who assigned the task
2. **Look at the navigation bar**
3. **Check the bell icon** 🔔

**Expected:**
- ✅ **Red badge appears** with number "1"
- ✅ **Click the bell icon**
- ✅ **See notification** titled "Task status updated: [Request Number] changed from [old] to [new] by [staff name]"
- ✅ **Notification shows** the status change details

---

## Test 3: Badge Auto-Update

### Steps:
1. **Login as any user** (chairperson or staff)
2. **Open browser console** (F12 → Console tab)
3. **Wait 30 seconds** (or refresh page)
4. **Watch the console** for AJAX requests

**Expected:**
- ✅ See request to `/staff/notifications/unread-count` every 30 seconds
- ✅ Badge count updates automatically
- ✅ No errors in console

---

## Test 4: Mark as Read

### Steps:
1. **Click bell icon** 🔔 (should have notifications from previous tests)
2. **View notification list**
3. **Click checkmark button** on an unread notification

**Expected:**
- ✅ Notification loses blue border
- ✅ "NEW" badge disappears
- ✅ Checkmark icon appears
- ✅ Badge counter decrements by 1
- ✅ Page updates without refresh

---

## Test 5: Mark All as Read

### Steps:
1. **Have multiple unread notifications** (repeat Tests 1-2 if needed)
2. **Click bell icon** 🔔
3. **Click "Mark All as Read"** button at top
4. **Confirm the action**

**Expected:**
- ✅ Page refreshes
- ✅ All notifications show as read
- ✅ Badge disappears from navigation
- ✅ All blue borders removed

---

## Test 6: Task Routing Notification

### Steps:
1. **Login as staff member A** (has an assigned task)
2. **Navigate to "My Tasks"**
3. **Click "Route Task"** on a task
4. **Select staff member B** from dropdown
5. **Add routing notes** (e.g., "You're better at this type of issue")
6. **Submit**

### Expected Result:
- ✅ Task disappears from staff A's list
- ✅ Success message appears

### Verify (Login as Staff B):
1. **Login as staff member B**
2. **Check bell icon** 🔔

**Expected:**
- ✅ Badge shows "1"
- ✅ Notification says "Task [Number] has been routed to you by [Staff A]"
- ✅ Task appears in staff B's "My Tasks"

---

## Test 7: Pagination (Optional)

### Steps:
1. **Create 30+ notifications** (repeat assignment tests)
2. **Login as the user receiving notifications**
3. **Click bell icon** 🔔
4. **Scroll to bottom of list**

**Expected:**
- ✅ Pagination controls appear
- ✅ Can navigate between pages
- ✅ 25 notifications per page

---

## Test 8: Different Request Types

### Steps:
1. **Test with ID Request:**
   - Navigate to `/staff/ids`
   - Assign an ID request to staff
   - Verify notification appears

2. **Test with Replacement Request:**
   - Navigate to `/staff/replacements`
   - Assign a replacement request to staff
   - Verify notification appears

3. **Test with Reset Request:**
   - Navigate to `/staff/resets`
   - Assign a reset request to staff
   - Verify notification appears

**Expected:**
- ✅ All request types create notifications
- ✅ Notifications show correct request type
- ✅ Client/student information appears correctly

---

## Troubleshooting Tests

### If Badge Doesn't Appear:
1. **Check Browser Console** (F12 → Console)
   - Look for JavaScript errors
   - Look for failed AJAX requests

2. **Check Database:**
```sql
SELECT * FROM notifications 
WHERE user_id = [your_user_id] 
AND is_read = 0;
```
   - Should show unread notifications

3. **Check Server Logs:**
   - Look in `writable/logs/log-YYYY-MM-DD.log`
   - Search for "notification" or "error"

### If Notifications Not Created:
1. **Verify Migration Ran:**
```bash
php spark migrate:status
```
   - Should show AddRequestTypeToNotifications as "Ran"

2. **Check Database Table:**
```sql
DESCRIBE notifications;
```
   - Should have `request_type` column

3. **Test AJAX Endpoint:**
   - Go to: `http://localhost/ict/staff/notifications/unread-count`
   - Should return JSON: `{"success":true,"count":N}`

---

## Performance Tests

### Test 9: Polling Performance
1. **Open browser Network tab** (F12 → Network)
2. **Filter by "unread-count"**
3. **Watch for 3 minutes**

**Expected:**
- ✅ Request every 30 seconds
- ✅ Response time < 100ms
- ✅ No errors (200 OK status)
- ✅ Small response size (< 1KB)

---

## Security Tests

### Test 10: Access Control
1. **Login as User A**
2. **Note a notification ID** from database
3. **Try to access notification of User B:**
   - POST to `/staff/notifications/[UserB_notification_id]/mark-read`

**Expected:**
- ✅ 404 Not Found or 403 Forbidden
- ✅ Cannot mark other user's notifications as read

---

## Load Test (Optional)

### Test 11: Many Notifications
1. **Create 100 notifications** (via repeated assignments)
2. **Login as user**
3. **Click bell icon**

**Expected:**
- ✅ Page loads quickly (< 2 seconds)
- ✅ Pagination works smoothly
- ✅ Badge shows "99+" (not actual count over 99)
- ✅ No performance degradation

---

## Browser Compatibility Tests

### Test 12: Cross-Browser
Test in:
- [ ] Google Chrome
- [ ] Mozilla Firefox
- [ ] Microsoft Edge
- [ ] Safari (if available)

**Expected:**
- ✅ Bell icon displays correctly
- ✅ Badge appears in all browsers
- ✅ Notifications page works
- ✅ No console errors

---

## Mobile Tests

### Test 13: Mobile Responsiveness
1. **Open site on mobile device** or use browser dev tools
2. **Set viewport to mobile** (e.g., iPhone 12)
3. **Login and check notifications**

**Expected:**
- ✅ Bell icon visible on mobile nav
- ✅ Badge displays correctly
- ✅ Notification page is responsive
- ✅ Can mark as read on mobile

---

## Final Verification

### Complete System Test
- [ ] Chairperson assigns task → Staff receives notification
- [ ] Staff updates status → Chairperson receives notification
- [ ] Staff routes task → Other staff receives notification
- [ ] Badge auto-updates every 30 seconds
- [ ] Mark as read works
- [ ] Mark all as read works
- [ ] Pagination works (if 25+ notifications)
- [ ] All request types supported
- [ ] No console errors
- [ ] No PHP errors in logs
- [ ] Database queries are fast
- [ ] Mobile responsive

---

## Success Criteria

✅ **System is working correctly if:**
1. Notifications are created automatically
2. Badge appears and updates
3. Users can view notifications
4. Mark as read functionality works
5. No errors in console or logs
6. Performance is acceptable (< 100ms for count)
7. All request types supported
8. Mobile responsive

---

## Report Issues

If any tests fail, please report:
1. **Test number** that failed
2. **Expected behavior** vs actual behavior
3. **Browser** and version
4. **Console errors** (screenshot)
5. **Server logs** (relevant excerpts)
6. **Database state** (notification records)

---

## Automated Testing (Future)

Consider writing automated tests for:
```php
// Example PHPUnit test
public function testAssignmentCreatesNotification()
{
    $this->actingAs($chairperson);
    $this->post('/staff/task-assignment/assign', [
        'request_id' => 1,
        'assigned_to_user_id' => $staff->id,
        'request_type' => 'repair_request'
    ]);
    
    $this->seeInDatabase('notifications', [
        'user_id' => $staff->id,
        'type' => 'assignment',
        'request_id' => 1
    ]);
}
```

---

## Quick Verification SQL Queries

### Check notifications exist:
```sql
SELECT COUNT(*) as total FROM notifications;
```

### Check unread notifications:
```sql
SELECT user_id, COUNT(*) as unread 
FROM notifications 
WHERE is_read = 0 
GROUP BY user_id;
```

### View recent notifications:
```sql
SELECT n.*, u.username 
FROM notifications n
JOIN users u ON u.id = n.user_id
ORDER BY n.created_at DESC
LIMIT 10;
```

### Check notification types:
```sql
SELECT type, COUNT(*) as count 
FROM notifications 
GROUP BY type;
```

---

## Done!

If all tests pass, the notification system is **fully functional and ready for production use!** 🎉
