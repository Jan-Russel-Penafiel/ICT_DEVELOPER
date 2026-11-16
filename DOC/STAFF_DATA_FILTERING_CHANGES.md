# Staff Data Filtering Implementation

## Overview
Modified the ICT system to ensure staff members only see data for tasks assigned to them, while directors and chairpersons retain the ability to see all tasks.

## Changes Made

### 1. Helper Functions (`app/Helpers/staff_helper.php`)
Added two new helper functions:

- **`staff_should_filter_by_assignment()`**: Determines if the current staff should only see tasks assigned to them
  - Returns `false` for: admin, ict_director, mit_chairperson, mis_chairperson (they can see all)
  - Returns `true` for: regular staff members (they see only their assigned tasks)

- **`staff_filter_user_id()`**: Returns the user ID to filter by, or null if the staff can see all tasks
  - Returns `null` for directors/chairpersons/admins
  - Returns the current user's ID for regular staff

### 2. Models Updated

#### `app/Models/RepairRequestModel.php`
- Modified `newestFirst()` method to accept optional `$filterByAssignedUserId` parameter
- When provided, filters ICT Service Requests to show only those assigned to the specified user

#### `app/Models/IdRequestModel.php`
- Modified `accessibleRequests()` method to accept optional `$filterByAssignedUserId` parameter
- When provided, filters ID Queue requests to show only those assigned to the specified user

#### `app/Models/ResetRequestModel.php`
- Modified `newestFirst()` method to accept optional `$filterByAssignedUserId` parameter
- When provided, filters Password Reset tickets to show only those assigned to the specified user

### 3. Services Updated

#### `app/Services/RepairRequestService.php`
- Updated `indexData()` to accept and pass through `$filterByAssignedUserId` parameter

#### `app/Services/IdManagementService.php`
- Updated `queueData()` to accept and pass through `$filterByAssignedUserId` parameter
- Updated `replacementsData()` to accept and pass through `$filterByAssignedUserId` parameter

#### `app/Services/ResetTicketService.php`
- Updated `all()` to accept and pass through `$filterByAssignedUserId` parameter

### 4. Controllers Updated

#### `app/Controllers/Staff/RepairsController.php`
- Modified `index()` to call `staff_filter_user_id()` and filter ICT Service Requests

#### `app/Controllers/Staff/IdController.php`
- Modified `index()` to filter ID Queue requests
- Modified `replacements()` to filter Lost-ID Replacement requests

#### `app/Controllers/Staff/AccountsController.php`
- Modified `resets()` to filter Password Reset tickets

## How It Works

1. When a staff member accesses any of the following pages:
   - **ID Queue** (`/staff/ids`)
   - **Lost-ID Replacements** (`/staff/replacements`)
   - **Password Reset Tickets** (`/staff/resets`)
   - **ICT Service Requests** (`/staff/repairs`)

2. The system checks their role via `staff_filter_user_id()`

3. **For Directors, Chairpersons, and Admins:**
   - `staff_filter_user_id()` returns `null`
   - All data is displayed (no filtering)
   - They can see unassigned tasks and tasks assigned to any staff member

4. **For Regular Staff Members:**
   - `staff_filter_user_id()` returns their user ID
   - Data is filtered to show ONLY tasks assigned to them via the `task_assignments` table
   - They cannot see unassigned tasks or tasks assigned to other staff

5. **My Task page** (`/staff/my-task`) already showed only assigned tasks, so no changes were needed there

## Database Schema
The filtering uses the existing `task_assignments` table which has:
- `request_id`: The ID of the request (repair, ID, reset, etc.)
- `request_type`: Type of request (repair_request, id_request, replacement, reset)
- `assigned_to_user_id`: The user ID of the staff member assigned
- `assigned_by_user_id`: The user ID who made the assignment
- `deleted_at`: Soft delete timestamp (NULL for active assignments)

## Testing Recommendations

1. **Test as Admin/Director:**
   - Login as ict_director, mit_chairperson, or mis_chairperson
   - Visit all pages and verify you can see ALL requests (assigned and unassigned)

2. **Test as Regular Staff:**
   - Login as a regular staff member
   - Visit all pages and verify you only see requests assigned to you
   - Verify you cannot see unassigned requests or requests assigned to others

3. **Test Assignment Flow:**
   - Have a director assign a task to Staff A
   - Verify Staff A can now see the task
   - Have Staff A route/pass the task to Staff B
   - Verify Staff A no longer sees the task
   - Verify Staff B now sees the task

## Permissions Summary

| Role | Can See All Data | Can See Own Assigned Data | Can Assign Tasks |
|------|------------------|---------------------------|------------------|
| Admin | ✓ | ✓ | ✓ |
| ICT Director | ✓ | ✓ | ✓ |
| MIT Chairperson | ✓ | ✓ | ✓ |
| MIS Chairperson | ✓ | ✓ | ✓ |
| Regular Staff | ✗ | ✓ | ✗ |

## Notes

- The filtering is applied at the database query level for security and performance
- Unassigned tasks are only visible to directors/chairpersons/admins
- The "My Task" page functionality remains unchanged as it already filtered by assignment
- All existing functionality (updating status, adding notes, routing tasks) continues to work
- The changes are backward compatible and do not break any existing features
