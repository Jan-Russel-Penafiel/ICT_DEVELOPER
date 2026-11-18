# Activity Logs Feature

## Overview
The Activity Logs feature tracks all activities performed by Superusers, ICT Director, MIS/MIT Chairpersons, and their staff members within the SKSU-IOMS Service Portal.

## Features

### 1. Comprehensive Activity Tracking
- Logs user actions across all major modules
- Captures action type (created, updated, deleted, viewed, etc.)
- Records module/section where action occurred
- Stores detailed descriptions of actions
- Tracks IP addresses and user agents
- Timestamps all activities

### 2. User Access Control
- **Superadmin/Admin**: View all logs from target user groups
- **ICT Director**: View logs with full filtering capabilities
- **MIS/MIT Chairpersons**: View logs with filtering capabilities
- Access controlled via route filters

### 3. Advanced Filtering
- Filter by module (accounts, id_requests, resets, repairs, etc.)
- Filter by action type (created, updated, deleted, etc.)
- Filter by specific user
- Filter by date range (from/to dates)
- Real-time search across descriptions and user information

### 4. Pagination
- 50 records per page by default
- Smart pagination with ellipsis for large datasets
- Page navigation with Previous/Next buttons
- Shows current range and total count

### 5. Export Functionality
- Export filtered logs to CSV
- Includes all log details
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

#### Views
- `app/Views/staff/activity-logs.php` - UI template

#### Helpers
- `app/Helpers/activity_log_helper.php` - Helper functions

#### Migrations
- `app/Database/Migrations/2027-01-25-000001_CreateActivityLogsTable.php`

### Routes
```php
// Activity Logs routes
$routes->get('staff/activity-logs', 'Staff\ActivityLogsController::index', 
    ['filter' => 'group:superadmin,admin,ict_director,mit_chairperson,mis_chairperson']);
$routes->get('staff/activity-logs/export', 'Staff\ActivityLogsController::export', 
    ['filter' => 'group:superadmin,admin,ict_director,mit_chairperson,mis_chairperson']);
```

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
- CSRF protection on all forms
- Input validation on all filters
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
