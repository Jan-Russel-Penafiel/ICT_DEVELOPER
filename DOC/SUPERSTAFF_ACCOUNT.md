# SuperStaff Account Documentation

## Overview

The **SuperStaff** account is a specialized role that combines the permissions of both MIT Chairperson and MIS Chairperson roles, providing comprehensive departmental oversight capabilities across the ICT system.

## Account Details

- **Username**: `superstaff`
- **Email**: `superstaff@sksu.edu.ph`
- **Default Password**: `<REDACTED_USE_SPARK_RESET_COMMAND>` ⚠️ **Simple password for development/testing**
- **Role**: `superstaff`
- **Status**: Active
- **Campus Assignment**: All Campuses (no specific campus restriction)
- **Supervisor**: None (top-level departmental role)

## Permissions

The SuperStaff role has the following permissions, equivalent to both MIT and MIS Chairperson roles combined:

### Hardware Repairs Management
- ✓ `repairs.manage` - Full repair management
- ✓ `repairs.view` - View repair requests
- ✓ `repairs.update` - Update repair status
- ✓ `repairs.delete` - Delete repair requests

### Task Management
- ✓ `tasks.assign` - Assign tasks to staff members
- ✓ `tasks.view` - View all assigned tasks
- ✓ `tasks.manage` - Full task management capabilities
- ✓ `tasks.route` - Route tasks to other staff

### Staff Management
- ✓ `staff.manage` - Full staff account management
- ✓ `staff.view` - View staff accounts
- ✓ `staff.create` - Create new staff accounts
- ✓ `staff.update` - Update staff accounts
- ✓ `staff.delete` - Archive/delete staff accounts

### Audit & Reporting
- ✓ `audit.view` - View audit logs and activity history
- ✓ `reports.view` - Access system reports
- ✓ `reports.export` - Export reports to various formats

### Notifications
- ✓ `notifications.view` - View system notifications
- ✓ `notifications.manage` - Manage notification settings

## How It Was Created

### 1. Configuration Setup
The SuperStaff role was added to `app/Config/AuthGroups.php`:

```php
'superstaff' => [
    'title' => 'Super Staff',
    'description' => 'Combined MIT and MIS chairperson permissions for departmental oversight.'
]
```

### 2. Database Migration
Migration file: `app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php`

```bash
php spark migrate
```

### 3. Account Seeding
Seeder file: `app/Database/Seeds/SuperStaffSeeder.php`

```bash
php spark db:seed SuperStaffSeeder
```

### 4. Group Update Command
Command file: `app/Commands/UpdateSuperstaffGroup.php`

```bash
php spark superstaff:update-group
```

## Usage

### Login
1. Navigate to the system login page
2. Enter username: `superstaff`
3. Enter password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
4. **Optional**: Change password for production environments

### Available Navigation

SuperStaff has access to the same navigation menu as MIT and MIS Chairpersons:

- **Overview** - Dashboard with campus statistics
- **ID Queue** - View and manage ID requests
- **Replacement** - Handle ID replacement requests  
- **ID Registration** - Manage registration links
- **Accounts** - View account batches
- **Resets** - Manage password reset requests
- **Repairs** - View and manage hardware repair requests (with delete capability)
- **My Staff** - View and manage staff members from both MIT and MIS departments
- **All Activity Logs** - View audit logs for all users

### Capabilities

#### Managing Staff Accounts
- Create accounts for MIT and MIS department staff
- Assign staff to specific supervisors
- Manage staff permissions and access levels
- Archive inactive staff accounts

#### Task Assignment
- Assign repair requests to MIT or MIS staff
- Route tasks between departments
- Monitor task progress and completion
- Manage task priorities

#### Repairs Oversight
- View all hardware repair requests
- Update repair statuses
- Assign repairs to appropriate staff
- Generate repair reports

#### Reporting
- Access comprehensive audit logs
- Export system reports
- Monitor departmental performance
- Track staff activity

## Security Considerations

### Password Security
- Password is set to: `<REDACTED_USE_SPARK_RESET_COMMAND>` (simple for development/testing)
- For production environments, use a strong password with:
  - Minimum 12 characters
  - Mix of uppercase and lowercase letters
  - Numbers and special characters
- Never share credentials through unsecured channels

### Access Control
- This account has elevated permissions equivalent to department chairpersons
- Only authorized personnel should have access
- Activities are logged in the audit trail
- Cannot be self-deactivated (requires another admin)

### Monitoring
All SuperStaff actions are tracked in:
- Activity logs (`activity_logs` table)
- Task assignment history (`task_assignment_history` table)
- System notifications

## Comparison with Other Roles

| Permission | SuperStaff | MIT Chair | MIS Chair | ICT Staff | Admin | Superadmin |
|------------|-----------|-----------|-----------|-----------|-------|------------|
| Repairs Management | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Task Assignment | ✓ | ✓ | ✓ | ✗ | ✓ | ✓ |
| Staff Management | ✓ | ✓ | ✓ | ✗ | ✓ | ✓ |
| Audit Logs | ✓ | ✓ | ✓ | ✗ | ✓ | ✓ |
| Delete Repairs | ✓ | ✗ | ✗ | ✗ | ✓ | ✓ |
| Delete Staff | ✓ | ✗ | ✗ | ✗ | ✓ | ✓ |
| System Settings | ✗ | ✗ | ✗ | ✗ | ✓ | ✓ |
| ID Management | ✗ | ✗ | ✗ | ✓ | ✓ | ✓ |
| Account Batches | ✗ | ✗ | ✗ | ✓ | ✓ | ✓ |

## Troubleshooting

### Can't Login
1. Verify username is exactly `superstaff` (lowercase)
2. Check password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
3. Verify account is active in database
4. Check with system administrator

### Missing Permissions
1. Verify group assignment: should be `superstaff`
2. Check `auth_groups_users` table for correct mapping
3. Clear application cache: `php spark cache:clear`
4. Re-run migration if needed: `php spark migrate`

### Need to Recreate Account
```bash
# Drop existing account (if needed)
php spark db:query "DELETE FROM users WHERE username='superstaff'"

# Re-run seeder
php spark db:seed SuperStaffSeeder

# Update to superstaff group
php spark superstaff:update-group
```

## Related Files

### Configuration
- `app/Config/AuthGroups.php` - Role and permission definitions

### Database
- `app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php` - Role migration
- `app/Database/Seeds/SuperStaffSeeder.php` - Account creation seeder

### Commands
- `app/Commands/UpdateSuperstaffGroup.php` - Group update command

### Verification
- `verify_superstaff.php` - Account verification script
- `check_user_groups.php` - General user group checker

## Maintenance

### Regular Tasks
1. Review audit logs monthly
2. Verify account is still needed and active
3. Ensure password meets current security policy
4. Review and update permissions as system evolves

### When to Use
- Temporary elevation of privileges for specific projects
- Cross-department coordination requiring both MIT/MIS oversight
- Emergency access when chairpersons are unavailable
- Training and demonstration purposes

### When NOT to Use
- Regular daily tasks (use standard chairperson accounts)
- System configuration (use admin/superadmin accounts)
- ID management tasks (use ICT staff accounts)

## Support

For issues or questions about the SuperStaff account:
1. Check this documentation first
2. Review system logs: `writable/logs/`
3. Contact ICT system administrator
4. Review audit logs for any suspicious activity

---

**Last Updated**: 2026-11-20  
**Created By**: System Administrator  
**Version**: 1.0
