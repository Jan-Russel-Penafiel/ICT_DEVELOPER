# Requirements Document

## Introduction

This document specifies the requirements for restructuring the existing ICT Service Management System into a hierarchical Task Manager system. The system enables three superuser roles (ICT Director, MIT Chairperson, MIS Chairperson) to assign incoming requests to their respective staff members, who then update task status with notes. The system maintains assignment history, provides notifications, and supports role-based access control.

## Glossary

- **Task_Manager**: The restructured system that manages task assignments and status tracking
- **Superuser**: A user with one of three privileged roles: ICT Director, MIT Chairperson, or MIS Chairperson
- **Staff_Member**: A user assigned to work under a MIT Chairperson or MIS Chairperson
- **Request**: An incoming service request from the public portal (repair, account reset, ID, etc.)
- **Task**: A Request that has been assigned to a Staff_Member for completion
- **Assignment**: The association between a Task and a Staff_Member, created by a Superuser
- **Task_Note**: A text comment added by either a Superuser or Staff_Member to document progress or instructions
- **Assignment_Notification**: A system notification sent when a Task is assigned to a Staff_Member
- **Status_Update_Notification**: A system notification sent when a Staff_Member updates a Task status
- **Assignment_History**: An audit trail of all Task assignments and status changes
- **Department**: Either MIT (Management Information Technology) or MIS (Management Information Systems)
- **Shield_Auth**: CodeIgniter Shield authentication framework used for user management
- **CI4**: CodeIgniter 4 framework
- **Repair_Request_Table**: The existing database table storing repair service requests
- **Staff_Profile_Table**: The existing database table storing staff campus assignments
- **Users_Table**: The existing Shield authentication table storing user credentials

## Requirements

### Requirement 1: Superuser Role Management

**User Story:** As a system administrator, I want to define three superuser roles with hierarchical permissions, so that department heads can manage their respective teams.

#### Acceptance Criteria

1. THE Task_Manager SHALL define three superuser roles in Shield_Auth groups with exact names: "ICT_Director", "MIT_Chairperson", and "MIS_Chairperson"
2. WHEN a user is assigned ICT_Director role in Shield_Auth, THE Task_Manager SHALL permit that user to view, assign, and reassign all Requests across MIT and MIS Departments
3. WHEN a user is assigned MIT_Chairperson role in Shield_Auth, THE Task_Manager SHALL permit that user to view, assign, and reassign only Requests associated with MIT Department Staff_Members
4. WHEN a user is assigned MIS_Chairperson role in Shield_Auth, THE Task_Manager SHALL permit that user to view, assign, and reassign only Requests associated with MIS Department Staff_Members
5. THE Task_Manager SHALL store Department assignment (MIT or MIS) in the Staff_Profile_Table department column
6. THE Task_Manager SHALL enforce role-based access control using CI4 authorization filters that execute before controller methods
7. IF a user without ICT_Director, MIT_Chairperson, or MIS_Chairperson role attempts to access superuser pages, THEN THE Task_Manager SHALL return HTTP 403 Forbidden response and display an "Access Denied" message
8. IF a MIT_Chairperson attempts to access a Request assigned to a MIS Department Staff_Member, THEN THE Task_Manager SHALL return HTTP 403 Forbidden response
9. IF a MIS_Chairperson attempts to access a Request assigned to a MIT Department Staff_Member, THEN THE Task_Manager SHALL return HTTP 403 Forbidden response

### Requirement 2: Staff Member Assignment

**User Story:** As a system administrator, I want to assign staff members to department chairpersons, so that work can be delegated within organizational boundaries.

#### Acceptance Criteria

1. THE Task_Manager SHALL associate each Staff_Member with exactly one Superuser (MIT_Chairperson or MIS_Chairperson)
2. THE Task_Manager SHALL store Staff_Member to Superuser associations in Staff_Profile_Table
3. WHEN a Staff_Member is created, THE Task_Manager SHALL require Department assignment (MIT or MIS)
4. IF Department is MIT, THEN THE Task_Manager SHALL require Superuser assignment to a user with MIT_Chairperson role
5. IF Department is MIS, THEN THE Task_Manager SHALL require Superuser assignment to a user with MIS_Chairperson role
6. IF Staff_Member creation validation fails, THEN THE Task_Manager SHALL reject the creation and display an error message indicating the missing or invalid field
7. THE Task_Manager SHALL allow ICT_Director to view all Staff_Members across all Departments
8. WHERE a user has MIT_Chairperson role, THE Task_Manager SHALL display only MIT Staff_Members
9. WHERE a user has MIS_Chairperson role, THE Task_Manager SHALL display only MIS Staff_Members
10. WHEN a Staff_Member is reassigned to a different Department, THE Task_Manager SHALL update the Department and Superuser assignment
11. WHEN a Staff_Member is reassigned, THE Task_Manager SHALL record in Assignment_History the previous Department, previous Superuser ID, new Department, new Superuser ID, reassigning user ID, and reassignment timestamp
12. IF a Staff_Member is reassigned to a Department that does not match the new Superuser's Department, THEN THE Task_Manager SHALL reject the reassignment and display an error message indicating the Department mismatch

### Requirement 3: Request Viewing for Superusers

**User Story:** As a superuser (MIT/MIS Chairperson), I want to view all incoming requests from the public portal, so that I can triage and assign work to my team.

#### Acceptance Criteria

1. WHEN a Superuser accesses the requests page, THE Task_Manager SHALL display all unassigned Requests within their Department
2. THE Task_Manager SHALL display Request details including request_no, requester name, contact, equipment type, and issue description
3. THE Task_Manager SHALL sort Requests by created_at timestamp in descending order (newest first)
4. THE Task_Manager SHALL display current Request status (pending, in_progress, completed, etc.)
5. WHERE a Request has existing Assignment, THE Task_Manager SHALL display assigned Staff_Member name and assignment timestamp
6. THE Task_Manager SHALL provide filtering by Request status
7. THE Task_Manager SHALL provide search by request_no, requester name, or equipment type
8. WHEN ICT_Director accesses the requests page, THE Task_Manager SHALL display all Requests across all Departments

### Requirement 4: Task Assignment by Superusers

**User Story:** As a superuser (MIT/MIS Chairperson), I want to assign requests to my staff members with notes, so that work is distributed and context is provided.

#### Acceptance Criteria

1. WHEN a Superuser accesses the Request detail page for an unassigned Request, THE Task_Manager SHALL display an "Assign" button
2. WHEN the "Assign" button is clicked, THE Task_Manager SHALL open an Assignment modal dialog within 500 milliseconds
3. WHEN the Assignment modal opens, THE Task_Manager SHALL display a dropdown list of Staff_Members under the Superuser's Department
4. IF no Staff_Members exist in the Superuser's Department, THEN THE Task_Manager SHALL display an error message indicating that Staff_Members must be added before assignment and disable the assignment form
5. THE Assignment modal SHALL provide a text area for assignment notes with maximum length of 1000 characters
6. THE Assignment modal SHALL require a Staff_Member to be selected from the dropdown
7. WHEN assignment notes exceed 1000 characters, THE Task_Manager SHALL display a validation error immediately during text entry
8. IF the Superuser submits the Assignment without selecting a Staff_Member, THEN THE Task_Manager SHALL display a validation error message indicating that Staff_Member selection is required
9. WHEN the Superuser submits a valid Assignment, THE Task_Manager SHALL atomically perform all of the following operations within a single database transaction: create an Assignment record linking the Request to the selected Staff_Member, update the Request status to "assigned", and record the Assignment in Assignment_History
10. WHEN the Assignment is created, THE Task_Manager SHALL store the assignment timestamp, assigning Superuser ID, and assignment notes in the Assignment record
11. IF any operation within the Assignment transaction fails, THEN THE Task_Manager SHALL roll back all changes and display an error message indicating assignment failure with instruction to retry
12. IF a Request is already assigned, THEN THE Task_Manager SHALL display a "Reassign" button instead of "Assign"
13. WHEN a Request is reassigned, THE Task_Manager SHALL create a new Assignment record and record the previous Assignment in Assignment_History with event_type "reassigned", previous Staff_Member ID, new Staff_Member ID, and reassignment notes

### Requirement 5: Assignment Notifications for Staff Members

**User Story:** As a staff member, I want to receive notifications when tasks are assigned to me, so that I am aware of new work.

#### Acceptance Criteria

1. WHEN an Assignment is created, THE Task_Manager SHALL generate an Assignment_Notification for the assigned Staff_Member
2. THE Assignment_Notification SHALL include Request reference number, requester name, equipment type, and assignment notes
3. THE Task_Manager SHALL display unread Assignment_Notifications in the Staff_Member dashboard
4. THE Task_Manager SHALL display a notification badge count on the Staff_Member navigation bar
5. WHEN a Staff_Member views an Assignment_Notification, THE Task_Manager SHALL mark it as read
6. THE Task_Manager SHALL store Assignment_Notifications in a notifications table with columns: id, user_id, type, request_id, message, is_read, created_at
7. THE Task_Manager SHALL retain Assignment_Notifications for 90 days
8. WHEN 90 days have elapsed since notification creation, THE Task_Manager SHALL soft-delete the Assignment_Notification

### Requirement 6: Staff Member Task Viewing

**User Story:** As a staff member, I want to view all tasks assigned to me, so that I can manage my workload.

#### Acceptance Criteria

1. WHEN a Staff_Member accesses the tasks page, THE Task_Manager SHALL display all Requests assigned to that Staff_Member
2. THE Task_Manager SHALL display Task details including request_no, requester name, equipment, issue, current status, and assignment timestamp
3. THE Task_Manager SHALL sort Tasks by assignment timestamp in descending order (newest first)
4. THE Task_Manager SHALL display assignment notes from the assigning Superuser
5. THE Task_Manager SHALL provide filtering by Task status
6. THE Task_Manager SHALL provide search by request_no or requester name
7. WHERE a Task has status "completed", THE Task_Manager SHALL display completion timestamp
8. THE Task_Manager SHALL display Task count grouped by status (pending: 5, in_progress: 3, completed: 12)

### Requirement 7: Task Status Updates by Staff Members

**User Story:** As a staff member, I want to update task status with notes, so that I can communicate progress to my supervisor.

#### Acceptance Criteria

1. WHEN a Staff_Member views an assigned Task, THE Task_Manager SHALL display a "Update Status" button
2. WHEN the "Update Status" button is clicked, THE Task_Manager SHALL open a status update modal dialog
3. THE status update modal SHALL display a dropdown of valid status transitions based on current status
4. THE status update modal SHALL provide a text area for status update notes with maximum length of 1000 characters
5. WHEN status update notes exceed 1000 characters, THE Task_Manager SHALL display a validation error
6. THE status update modal SHALL require status update notes (minimum length of 10 characters)
7. WHEN the Staff_Member submits the status update, THE Task_Manager SHALL update the Request status
8. WHEN the status is updated, THE Task_Manager SHALL store the update timestamp, updating Staff_Member ID, and status update notes
9. WHEN the status is updated, THE Task_Manager SHALL record the status change in Assignment_History
10. THE Task_Manager SHALL enforce valid status transitions: pending → in_progress → completed, or pending → cancelled
11. IF an invalid status transition is attempted, THEN THE Task_Manager SHALL display a validation error

### Requirement 8: Status Update Notifications for Superusers

**User Story:** As a superuser (MIT/MIS Chairperson), I want to receive notifications when my staff update task status, so that I can monitor progress.

#### Acceptance Criteria

1. WHEN a Staff_Member updates Task status, THE Task_Manager SHALL generate a Status_Update_Notification for the assigning Superuser
2. THE Status_Update_Notification SHALL include Request reference number, Staff_Member name, previous status, new status, and status update notes
3. THE Task_Manager SHALL display unread Status_Update_Notifications in the Superuser dashboard
4. THE Task_Manager SHALL display a notification badge count on the Superuser navigation bar
5. WHEN a Superuser views a Status_Update_Notification, THE Task_Manager SHALL mark it as read
6. THE Task_Manager SHALL store Status_Update_Notifications using the same notifications table schema as Assignment_Notifications
7. THE Task_Manager SHALL retain Status_Update_Notifications for 90 days
8. WHEN 90 days have elapsed since notification creation, THE Task_Manager SHALL soft-delete the Status_Update_Notification
9. WHEN ICT_Director receives Status_Update_Notifications, THE Task_Manager SHALL include Department identifier in the notification

### Requirement 9: Task Notes and Communication

**User Story:** As a user (superuser or staff member), I want to view all notes on a task in chronological order, so that I can understand the complete task history.

#### Acceptance Criteria

1. WHEN a user views a Task detail page, THE Task_Manager SHALL display all Task_Notes in chronological order (oldest first)
2. THE Task_Manager SHALL display Task_Note author name, timestamp, and note type (assignment, status_update, general)
3. THE Task_Manager SHALL allow Superusers to add general Task_Notes to any Task within their Department
4. THE Task_Manager SHALL allow Staff_Members to add general Task_Notes to their assigned Tasks
5. General Task_Notes SHALL have a maximum length of 1000 characters
6. WHEN a general Task_Note is added, THE Task_Manager SHALL store the note with author ID, timestamp, and note type
7. THE Task_Manager SHALL display Task_Notes with visual distinction between assignment notes, status update notes, and general notes
8. THE Task_Manager SHALL support Task_Note editing within 15 minutes of creation by the original author
9. WHEN a Task_Note is edited, THE Task_Manager SHALL append "(edited)" to the timestamp display
10. THE Task_Manager SHALL prevent Task_Note deletion to maintain audit integrity

### Requirement 10: Assignment History and Audit Trail

**User Story:** As a system administrator, I want to view complete assignment history for each request, so that I can audit workflow and accountability.

#### Acceptance Criteria

1. THE Task_Manager SHALL record all Assignment events in Assignment_History table
2. THE Assignment_History table SHALL include columns: id, request_id, event_type, from_user_id, to_user_id, from_status, to_status, notes, created_at
3. THE Task_Manager SHALL record event types: assigned, reassigned, status_updated, note_added
4. WHEN a Request is assigned, THE Task_Manager SHALL create an Assignment_History record with event_type "assigned"
5. WHEN a Request is reassigned, THE Task_Manager SHALL create an Assignment_History record with event_type "reassigned"
6. WHEN Task status is updated, THE Task_Manager SHALL create an Assignment_History record with event_type "status_updated"
7. WHEN a general Task_Note is added, THE Task_Manager SHALL create an Assignment_History record with event_type "note_added"
8. THE Task_Manager SHALL provide an audit log view accessible to ICT_Director and Superusers
9. THE audit log view SHALL display Assignment_History filtered by Request, Staff_Member, or date range
10. THE Task_Manager SHALL retain Assignment_History records indefinitely (no soft deletion)

### Requirement 11: Dashboard Analytics for Superusers

**User Story:** As a superuser (MIT/MIS Chairperson), I want to view team performance metrics, so that I can assess workload and productivity.

#### Acceptance Criteria

1. WHEN a Superuser accesses the dashboard, THE Task_Manager SHALL display total Request count by status within their Department
2. THE Task_Manager SHALL display average Task completion time (from assignment to completion) by Staff_Member
3. THE Task_Manager SHALL display count of Tasks assigned to each Staff_Member grouped by status
4. THE Task_Manager SHALL display count of unassigned Requests awaiting assignment
5. THE Task_Manager SHALL display count of overdue Tasks (assigned more than 7 days ago with status not "completed")
6. THE Task_Manager SHALL provide a date range filter for dashboard metrics (default: last 30 days)
7. WHEN ICT_Director accesses the dashboard, THE Task_Manager SHALL display aggregate metrics across all Departments with Department breakdown
8. THE Task_Manager SHALL calculate metrics in real-time based on Assignment_History data
9. THE Task_Manager SHALL display a chart showing Request volume trend over the selected date range
10. THE Task_Manager SHALL display top 5 most common equipment types in Requests

### Requirement 12: Database Schema Extensions

**User Story:** As a system administrator, I want the database schema extended to support task assignment functionality, so that the system can persist assignment data.

#### Acceptance Criteria

1. THE Task_Manager SHALL create a task_assignments table with columns: id, request_id, assigned_to_user_id, assigned_by_user_id, assignment_notes, assigned_at, created_at, updated_at, deleted_at
2. THE Task_Manager SHALL add foreign key constraint from task_assignments.request_id to repair_requests.id
3. THE Task_Manager SHALL add foreign key constraint from task_assignments.assigned_to_user_id to users.id
4. THE Task_Manager SHALL add foreign key constraint from task_assignments.assigned_by_user_id to users.id
5. THE Task_Manager SHALL create a notifications table with columns: id, user_id, type, request_id, message, is_read, created_at, updated_at, deleted_at
6. THE Task_Manager SHALL add foreign key constraint from notifications.user_id to users.id
7. THE Task_Manager SHALL add foreign key constraint from notifications.request_id to repair_requests.id
8. THE Task_Manager SHALL create an assignment_history table with columns: id, request_id, event_type, from_user_id, to_user_id, from_status, to_status, notes, created_at
9. THE Task_Manager SHALL add foreign key constraint from assignment_history.request_id to repair_requests.id
10. THE Task_Manager SHALL add index on notifications (user_id, is_read, created_at)
11. THE Task_Manager SHALL add index on assignment_history (request_id, created_at)
12. THE Task_Manager SHALL extend staff_profiles table with department column (enum: 'MIT', 'MIS') and supervisor_user_id column (nullable foreign key to users.id)
13. THE Task_Manager SHALL add index on staff_profiles (supervisor_user_id, department)

### Requirement 13: Email Notification Integration

**User Story:** As a staff member, I want to receive email notifications when tasks are assigned to me, so that I am alerted outside the system.

#### Acceptance Criteria

1. WHEN an Assignment_Notification is created, THE Task_Manager SHALL send an email to the assigned Staff_Member
2. THE email SHALL include Request reference number, requester name, equipment type, issue description, and assignment notes
3. THE email SHALL include a direct link to the Task detail page in Task_Manager
4. THE Task_Manager SHALL use CI4 Email library for email delivery
5. THE Task_Manager SHALL configure email queue for asynchronous sending to avoid blocking Request assignment
6. WHEN email delivery fails, THE Task_Manager SHALL log the failure and retain the in-app Assignment_Notification
7. THE Task_Manager SHALL provide user preference settings to enable/disable email notifications
8. WHERE a user has disabled email notifications, THE Task_Manager SHALL create only in-app notifications without sending email

### Requirement 14: Mobile Responsive Interface

**User Story:** As a staff member, I want to use the task manager on mobile devices, so that I can update task status while in the field.

#### Acceptance Criteria

1. THE Task_Manager SHALL render all pages with responsive design supporting viewport widths from 320px to 2560px
2. WHEN the viewport width is less than 768px, THE Task_Manager SHALL display a mobile-optimized navigation menu
3. WHEN the viewport width is less than 768px, THE Task_Manager SHALL stack Task list columns vertically
4. THE Task_Manager SHALL ensure Assignment modal is scrollable and usable on mobile devices
5. THE Task_Manager SHALL ensure status update modal is scrollable and usable on mobile devices
6. THE Task_Manager SHALL use touch-friendly button sizes (minimum 44x44 pixels) on mobile devices
7. THE Task_Manager SHALL test responsive layout on iOS Safari, Android Chrome, and mobile Firefox

### Requirement 15: Search and Filter Performance

**User Story:** As a superuser with hundreds of requests, I want fast search and filtering, so that I can quickly find specific requests.

#### Acceptance Criteria

1. WHEN a Superuser performs a Request search, THE Task_Manager SHALL return results within 500 milliseconds for datasets up to 10,000 Requests
2. THE Task_Manager SHALL implement database indexes on repair_requests (request_no, requester, equipment, status, created_at)
3. THE Task_Manager SHALL use SQL query optimization with appropriate JOIN strategies for Request listing with Assignment details
4. THE Task_Manager SHALL implement pagination with page size of 50 Requests per page
5. THE Task_Manager SHALL support combined filters (status AND equipment_type AND date_range) with AND logic
6. WHEN no search results are found, THE Task_Manager SHALL display a "No requests found" message within 200 milliseconds
7. THE Task_Manager SHALL cache Department-filtered Request counts for dashboard display with 5-minute cache expiration
