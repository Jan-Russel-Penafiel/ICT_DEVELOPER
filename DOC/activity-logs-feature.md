# Activity Logs Feature

## Overview
The Activity Logs feature records authenticated activity in the SKSU-IOMS Service Portal.

## Features

### 1. Comprehensive Activity Tracking
- Records successful sign-ins, sign-outs, CSV exports, and authenticated requests across portal modules
- Uses route paths relative to the portal so entries show the same modules on root and subdirectory installations
- Leaves history page views and notification polling out of the activity history
- Captures action type (created, updated, deleted, viewed, etc.)
- Records module/section where action occurred
- Stores detailed descriptions of actions
- Tracks IP addresses and user agents
- Timestamps all activities

### 2. User Access Control
- The ICT Director can view and export activity across user roles.
- Other staff and requesters can view and export their own activity from **My Activity**.

### 3. Advanced Filtering
- Filter by module (accounts, id_requests, resets, repairs, etc.)
- Filter by action type (created, updated, deleted, etc.)
- The ICT Director can filter by a specific user.
- Filter by date range (from/to dates)
- Search across descriptions and user information. Press Enter in the search field or select **Apply** to submit the filters.

### 4. Pagination
- 50 records per staff page and 30 per requester page
- Smart pagination with ellipsis for large datasets
- Page navigation with Previous/Next buttons
- Shows current range and total count

### 5. Export Functionality
- Export filtered logs to CSV
- Includes up to 10,000 matching entries, newest first
- Timestamped filenames
- Respects current filter settings

### 6. UI Consistency
- Matches existing portal UI design
- Responsive layout for mobile devices
- Color-coded action chips
- Clean, professional table layout

## Technical Implementation

### Database Schema
**Table**: `activity_logs`

| Column | Type | Description |
|--------|------|-------------|
| id | BIGINT UNSIGNED | Primary key |
| user_id | INT UNSIGNED | Foreign key to users table |
| action | VARCHAR(100) | Action type |
| module | VARCHAR(50) | Module identifier |
| record_id | BIGINT UNSIGNED | Related record ID (nullable) |
| description | TEXT | Human-readable description |
| ip_address | VARCHAR(45) | User's IP address |
| user_agent | TEXT | Browser user agent |
| created_at | DATETIME | Timestamp |

### Key Files

#### Models
- `app/Models/ActivityLogModel.php` - Database operations

#### Services
- `app/Services/ActivityLogService.php` - Business logic layer

#### Controllers
- `app/Controllers/Staff/ActivityLogsController.php` - Request handling
- `app/Controllers/ClientActivityLogsController.php` - Requester activity history and export

#### Views
- `app/Views/staff/activity-logs.php` - UI template

#### Helpers
- `app/Helpers/activity_log_helper.php` - Helper functions

#### Migrations
- `app/Database/Migrations/2027-01-25-000001_CreateActivityLogsTable.php`

### Routes
- Staff history and export use `/staff/activity-logs` and `/staff/activity-logs/export`.
- Requester history and export use `/client/activity-logs` and `/client/activity-logs/export`.
- The existing activity log migration provides the schema. Previously recorded entries retain their original descriptions and module labels.

## Usage

### Logging Activities
Use the `log_activity()` helper function to log activities:

```php
log_activity(
    'created',                  // Action
    'id_requests',             // Module
    'Created new ID request for student #12345',  // Description
    $requestId,                // Record ID (optional)
    $userId                    // User ID (optional, defaults to current user)
);
```

### Examples

#### Log Account Creation
```php
log_activity('created', 'accounts', 'Created institutional account batch for Section A', $batchId);
```

#### Log Status Update
```php
log_activity('updated', 'id_requests', 'Changed ID request status to approved', $requestId);
```

#### Log Deletion
```php
log_activity('deleted', 'users', 'Deleted staff account for user@example.com', $userId);
```

#### Log View Action
```php
log_activity('viewed', 'repairs', 'Viewed repair request details', $repairId);
```

### Integrating into Controllers
Add activity logging to existing controller actions:

```php
public function createAccount()
{
    // ... create account logic ...
    
    // Log the activity
    log_activity(
        'created',
        'accounts',
        'Created institutional account for ' . $studentName,
        $accountId
    );
    
    return redirect()->to('staff/accounts')->with('success', 'Account created.');
}
```

## Action Types
Common action types used throughout the system:
- `created` - Resource created
- `updated` - Resource modified
- `deleted` - Resource deleted/archived
- `viewed` - Resource accessed for viewing
- `exported` - Data exported
- `downloaded` - File downloaded
- `approved` - Request approved
- `rejected` - Request rejected
- `assigned` - Task assigned
- `completed` - Task completed
- `cancelled` - Action cancelled

## Module Names
Standard module identifiers:
- `accounts` - Institutional accounts
- `id_requests` - ID card requests
- `resets` - Password reset tickets
- `repairs` - Hardware repair requests
- `users` - Staff user management
- `settings` - System settings
- `registration_links` - ID registration links
- `replacements` - ID replacement requests
- `tasks` - Task assignments

## Color-Coded Action Chips
The UI uses color-coded chips for different action types:
- **Green**: created, approved, completed
- **Blue**: updated, assigned
- **Red**: deleted, archived, rejected, cancelled
- **Gray**: viewed, downloaded, exported

## Responsive Design
The activity logs page is fully responsive:
- Desktop: Full table with all columns
- Tablet: Adjusted layout with wrapped filters
- Mobile: Scrollable table with optimized controls

## Security
- All routes protected by authentication
- Role-based access control via group filters
- The authenticated account sets the scope for personal history, filter options, and exports.
- Audit descriptions omit query strings and mask registration links and repair print references.
- CSV fields are escaped for spreadsheet formula safety, and history responses use `Cache-Control: no-store`.
- Filter inputs accept scalar values and valid calendar dates.
- SQL injection prevention via parameterized queries

## Performance Considerations
- Indexed columns: user_id, module, created_at
- Pagination to limit query results
- Efficient joins for user information
- Query optimization for filtered searches

## Future Enhancements
- Real-time activity feed using WebSockets
- Activity dashboard with charts and statistics
- Advanced search with multiple criteria
- Scheduled cleanup of old logs
- Activity notifications for admins
- Detailed audit trail export (PDF)
