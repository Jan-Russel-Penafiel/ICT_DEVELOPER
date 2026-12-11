# My Task Feature Documentation

## Overview
The **My Task** page is a unified staff interface that allows ICT department members to view, manage, and route their assigned tasks across all request types (ICT Service Requests, ID Queue, and Lost-ID Replacements). Staff can pass tasks to fellow team members with detailed notes for better collaboration and workflow management.

## Features

### 1. Task Overview Dashboard
- Display all tasks assigned to the logged-in staff member
- Shows key information: Reference number, Type, Client/Student, Office/Campus, Status, Assignment date
- Real-time task counts across different request types
- Unified view of work across all service areas

### 2. Request Type Filter Tabs
Tasks are organized into filterable tabs based on their request type:
- **All Tasks**: Shows every assigned task regardless of type
- **ICT Service Requests**: Hardware, software, network, and IT assistance requests
- **ID Queue**: New student ID card requests
- **Lost-ID Replacements**: Replacement ID card requests for lost cards

Each tab displays a count badge showing the number of tasks of that type.

### 3. Task Routing/Passing
Staff members can route tasks to their colleagues within the same department with:
- **Staff Selection**: Choose from available team members in your department (MIT or MIS)
- **Routing Notes**: Required field to provide context, instructions, or important information
- **Task Information Display**: Shows task type, client details, and current status before routing
- **Cross-Request-Type Support**: Works for all types of tasks (repair, ID, replacement)
- **Automatic Notifications**: The receiving staff member gets notified when a task is routed to them

### 4. Routing History
- View complete routing history for each task
- Timeline view showing:
  - Who routed the task
  - Who received it
  - When it was routed
  - Notes accompanying the routing
- Helps track accountability and task flow

## Database Schema

### Tables Used
1. **task_assignments** - Stores current task assignments
   - `request_id`: Foreign key to repair_requests
   - `request_type`: Type of request (repair_request, id_request, etc.)
   - `assigned_to_user_id`: Staff member assigned to the task
   - `assigned_by_user_id`: Who assigned the task
   - `assignment_notes`: Notes accompanying the assignment
   - `assigned_at`: Timestamp of assignment

2. **assignment_history** - Audit trail for task routing
   - `request_id`: Foreign key to the request
   - `request_type`: Type of request
   - `event_type`: Type of event (task_routed, status_changed, etc.)
   - `from_user_id`: User routing the task
   - `to_user_id`: User receiving the task
   - `notes`: Routing notes
   - `metadata`: JSON metadata for additional context

3. **notifications** - User notifications
   - Stores notifications for task routing events
   - Tracks read/unread status

## Access Control

### Who Can Access My Task?
- Staff members in the ICT group
- MIT Chairperson
- MIS Chairperson
- ICT Director
- Admin users

### Routing Restrictions
- Staff can only route tasks assigned to them
- Tasks can only be routed within the same department (MIT/MIS)
- Completed, rejected, or released tasks cannot be routed
- Works across all request types (repair_request, id_request, replacement)

## Routes

| Method | Route | Controller Method | Purpose |
|--------|-------|------------------|---------|
| GET | `/staff/my-task` | `MyTaskController::index` | Display task list |
| POST | `/staff/my-task/route` | `MyTaskController::routeTask` | Route a task to another staff member |
| GET | `/staff/my-task/routing-history/:id` | `MyTaskController::getRoutingHistory` | Get routing history for a task |

## Controllers

### MyTaskController
Located at: `app/Controllers/Staff/MyTaskController.php`

**Key Methods:**
- `index()`: Display the My Task page with filtered tasks
- `routeTask()`: Handle task routing with validation and notifications
- `getRoutingHistory()`: Retrieve routing history for a specific task

## Models

### AssignmentHistoryModel
Located at: `app/Models/AssignmentHistoryModel.php`

**Key Methods:**
- `getRequestHistory()`: Get complete history for a request
- `logTaskRouting()`: Log a task routing event
- `logStatusChange()`: Log a status change event
- `getStaffRoutingHistory()`: Get routing history for a staff member

## Views

### my_task.php
Located at: `app/Views/staff/my_task.php`

**Components:**
- Status filter tabs
- Tasks data table with search and filtering
- Route task modal for each task
- Routing history modal with timeline view
- JavaScript for AJAX form submission and history loading

## Usage Workflow

### For Staff Members:
1. Navigate to "My Tasks" from the staff navigation menu
2. View all assigned tasks or filter by request type using tabs:
   - **All Tasks**: See everything assigned to you
   - **ICT Service Requests**: Focus on repair/service tasks
   - **ID Queue**: Work on new ID card requests
   - **Lost-ID Replacements**: Handle replacement requests
3. Click "View Details" to see full task information:
   - ICT Service Requests → Repairs page
   - ID Queue → IDs page
   - Lost-ID Replacements → Replacements page
4. Click "Route Task" to pass the task to a colleague:
   - Select a staff member from your department
   - Write routing notes explaining the context
   - Submit to complete the routing
5. Click "History" to view the routing timeline for a task

### For Supervisors (Chairpersons/Directors):
- Can view their own assigned tasks across all types
- Can route tasks to team members
- Have access to routing history for accountability

## Integration Points

### With Repairs Module
- Tasks originate from repair service requests
- Task status reflects the repair request status
- Routing doesn't change the repair request status
- Staff can navigate from My Task to the full repair details

### With ID Queue Module
- ID requests appear as tasks when assigned
- Supports both new ID requests and replacements
- Links to the ID queue for detailed processing
- Tracks assignment and routing history

### With Replacements Module
- Lost-ID replacement requests appear as tasks
- Links to replacements page for payment and receipt management
- Integrates with OR (Official Receipt) processing

### With Staff Profiles
- Uses `staff_profiles.supervisor_user_id` and the supervisor's chief role to determine team membership
- Staff can route tasks only to eligible peers under the same supervisor

### With Notifications
- Creates notifications when tasks are routed
- Notifications include task details and routing notes

## Migrations

1. **2027-01-01-000001_CreateTaskManagerTables.php**
   - Creates task_assignments, notifications, assignment_history tables
   
2. **2027-01-16-000001_AddRequestTypeToTaskAssignments.php**
   - Adds request_type column to support multiple request types

3. **2027-01-20-000001_AddRequestTypeToAssignmentHistory.php**
   - Adds request_type column to assignment_history for consistency

## Future Enhancements

Potential features for future development:
- Email notifications for task routing
- Task priority escalation
- Workload balancing suggestions
- Task completion statistics per staff member
- Mobile-responsive task cards view
- Task comments/discussion threads
- Due dates and deadlines for tasks
- Task reassignment by supervisors
- Bulk task operations

## Troubleshooting

### Tasks Not Showing
- Verify the staff member has tasks assigned in task_assignments table
- Check that the user has the correct group membership
- Ensure request_type is set correctly (default: 'repair_request')

### Cannot Route Task
- Confirm the staff member is assigned to the task
- Verify both users are in the same department
- Check that the task is not completed or rejected

### Routing History Not Loading
- Check browser console for JavaScript errors
- Verify the routing-history endpoint is accessible
- Ensure assignment_history table has records for the request

## Technical Notes

- Uses AJAX for task routing to provide instant feedback
- SweetAlert2 for user-friendly notifications
- Bootstrap-style responsive design
- Follows CodeIgniter 4 best practices
- Uses prepared statements for security
- Implements soft deletes for data integrity
