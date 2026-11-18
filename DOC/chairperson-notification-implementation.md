# Chairperson & SuperUser Notification System Implementation

## Overview
This document outlines the implementation of the notification system that notifies MIT and MIS chairpersons (superUsers) when their department staff updates the status of assigned tasks across all system modules.

## Affected Modules
The notification system now covers the following request types:
1. **ICT Service Requests** (Repair Requests)
2. **ID Queue** (ID Requests)
3. **Lost-ID Replacements**
4. **Password Reset Tickets**

## Implementation Details

### 1. StatusTransitionService.php
**File:** `app/Services/StatusTransitionService.php`

**Changes:**
- Enhanced `notifySupervisorOnStatusUpdate()` method to call chairperson notification
- Added new method `notifyChairpersonsOnStatusUpdate()` that:
  - Determines the staff member's department (MIT or MIS)
  - Identifies the appropriate chairperson group
  - Sends notifications to all chairpersons in that department
  - Avoids self-notification if the staff member is also a chairperson

**Notification Trigger:**
- Automatically triggered when status transitions occur for repair requests
- Works for all request types: `repair_request`, `id_request`, `replacement`, `reset_request`

### 2. IdManagementService.php
**File:** `app/Services/IdManagementService.php`

**Changes:**
- Updated `changeStatus()` method to include notification call
- Added new method `notifyOnStatusUpdate()` that:
  - Extracts request details (student info, campus, reference number)
  - Notifies the direct supervisor if one exists
  - Calls chairperson notification method
- Added new method `notifyChairpersonsForIdUpdate()` that:
  - Handles chairperson notifications specifically for ID requests and replacements
  - Uses the same department-based logic as repair requests

**Notification Trigger:**
- Triggered when ID request status changes (submitted → verified → printed → released)
- Triggered when replacement request status changes

### 3. ResetTicketService.php
**File:** `app/Services/ResetTicketService.php`

**Changes:**
- Updated `transition()` method to capture status change details
- Added new method `notifyOnStatusUpdate()` that:
  - Extracts reset ticket details
  - Notifies the direct supervisor if one exists
  - Calls chairperson notification method
- Added new method `notifyChairpersonsForResetUpdate()` that:
  - Handles chairperson notifications specifically for password reset tickets
  - Uses the same department-based logic as other request types

**Notification Trigger:**
- Triggered when reset ticket status changes (requested → verified → reset → closed)

## Notification Logic

### Department Detection
The system detects a staff member's department from the `staff_profiles` table:
- If department is "MIT" → Notifies `mit_chairperson` group
- If department is "MIS" → Notifies `mis_chairperson` group
- If no department or unknown department → No chairperson notification

### Chairperson Group Lookup
The system queries the `auth_groups_users` table to find all active users in the appropriate chairperson group.

### Notification Recipients
For each status update by a staff member, the following users are notified:
1. **Direct Supervisor** - The user who assigned the task (if different from the staff member)
2. **All Department Chairpersons** - All users in the MIT or MIS chairperson group based on staff department

### Self-Notification Prevention
The system prevents sending notifications to:
- The staff member who performed the status update
- A chairperson who is also the staff member performing the update

## Notification Data Structure

Each notification includes:
- `request_no` - The request reference number
- `request_type` - Type of request (repair_request, id_request, replacement, reset_request)
- `client_name` - Name of the client/student
- `office` - Office location or campus name
- `staff_name` - Username of the staff member who updated the status
- `from_status` - Previous status
- `to_status` - New status

## Email Notifications

The `NotificationModel` automatically sends email notifications through the `EmailService` when:
- A status update notification is created
- The user has a valid email address in their profile

## Database Tables Used

1. **notifications** - Stores in-app notifications
2. **staff_profiles** - Determines staff department membership
3. **auth_groups_users** - Identifies chairperson group membership
4. **task_assignments** - Tracks who assigned tasks to whom
5. **status_logs** - Records all status changes with timestamps

## User Groups

- `mit_chairperson` - MIT Department Chairperson
- `mis_chairperson` - MIS Department Chairperson
- Both groups have permissions:
  - `repairs.manage`, `repairs.view`, `repairs.update`
  - `tasks.assign`, `tasks.view`, `tasks.manage`
  - `notifications.view`

## Error Handling

All notification methods include try-catch blocks to ensure:
- Notification failures don't break the main status update transaction
- Errors are logged for debugging
- The system continues to function even if notifications fail

## Testing Recommendations

1. **Test with MIT staff member:**
   - Update repair request status
   - Update ID request status
   - Update reset ticket status
   - Verify MIT chairpersons receive notifications

2. **Test with MIS staff member:**
   - Repeat the same tests
   - Verify MIS chairpersons receive notifications

3. **Test edge cases:**
   - Staff member with no department
   - Staff member who is also a chairperson
   - Multiple chairpersons in same department
   - Unassigned tasks (should not trigger chairperson notifications)

4. **Verify notification content:**
   - Check that all notification data fields are populated correctly
   - Verify email notifications are sent
   - Check notification display in the UI

## Future Enhancements

Possible improvements for consideration:
1. Add notification preferences (users can choose which notifications to receive)
2. Add digest mode (batch notifications instead of real-time)
3. Add notification history view for chairpersons
4. Add statistics dashboard showing task completion rates by staff
5. Add escalation notifications for tasks that remain in a status too long

## Files Modified

1. `app/Services/StatusTransitionService.php`
2. `app/Services/IdManagementService.php`
3. `app/Services/ResetTicketService.php`

## Dependencies

- `App\Models\NotificationModel` - Handles notification creation and storage
- `App\Models\StaffProfileModel` - Provides staff department information
- `App\Models\TaskAssignmentModel` - Tracks task assignments
- `App\Services\EmailService` - Sends email notifications
- CodeIgniter 4 Shield Authentication - User and group management

---

**Implementation Date:** January 2025  
**Implemented By:** System Administrator  
**Version:** 1.0
