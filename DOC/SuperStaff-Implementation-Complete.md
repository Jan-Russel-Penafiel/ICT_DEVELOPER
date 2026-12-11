# SuperStaff Role - Complete Implementation

## Overview
The SuperStaff role is now fully implemented as a combined MIT + MIS Chairperson account with complete permissions to view, manage, and reassign tasks across both departments.

## Account Details
- **Username**: superstaff
- **Password**: <REDACTED_USE_SPARK_RESET_COMMAND>
- **User ID**: 20
- **Group**: superstaff

## Capabilities

### 1. Navigation Access
SuperStaff has the same navigation menu as MIT and MIS Chairpersons:
- Dashboard
- My Tasks
- My Staff
- All Requests (Repairs, Replacements, Resets)
- Activity Logs
- Staff Management
- Task Assignment

### 2. Staff Management
- Views combined staff from both MIT and MIS departments
- Can see all staff members from both departments in My Staff page
- Includes department filter tabs: All / MIT / MIS

### 3. Request Management
**All Requests Pages Show Combined Data:**
- Service Requests (Repairs)
- Lost-ID Replacements
- Password Resets

SuperStaff sees all tasks from both MIT and MIS departments without filtering.

### 4. Task Assignment & Reassignment
**Full Assignment Rights:**
- Can assign unassigned tasks to any staff member (MIT or MIS)
- Can reassign tasks between departments
- Assignment dropdown shows **all MIT and MIS staff members** with department labels
- Staff members displayed as: `username (MIT)` or `username (MIS)`
- Assignment buttons visible on all three request types:
  - Repairs (repairs.php)
  - Replacements (replacements.php)
  - Resets (resets.php)

**Department Labels:**
- MIT staff: `john.doe (MIT)`
- MIS staff: `jane.smith (MIS)`
- Admin accounts: `admin (Admin)`
- Clear visibility of staff department affiliation during assignment

### 5. Activity Logs
SuperStaff has admin-level access to view activity logs across the system.

## Permissions (18 Total)

### Staff Management (4 permissions)
1. `staff.view` - View staff members
2. `staff.assign` - Assign tasks to staff
3. `staff.list` - List all staff
4. `staff.manage` - Manage staff operations

### Request Management (8 permissions)
5. `repairs.manage` - Manage repair requests
6. `repairs.assign` - Assign repair tasks
7. `replacements.manage` - Manage replacement requests
8. `replacements.assign` - Assign replacement tasks
9. `resets.manage` - Manage reset requests
10. `resets.assign` - Assign reset tasks
11. `requests.view_all` - View all requests across departments
12. `requests.assign` - Assign any request

### Task Operations (3 permissions)
13. `tasks.view_all` - View all tasks
14. `tasks.assign` - Assign tasks
15. `tasks.reassign` - Reassign tasks between staff/departments

### Reports & Analytics (2 permissions)
16. `reports.view` - View reports
17. `reports.generate` - Generate reports

### Activity Logs (1 permission)
18. `activity_logs.view` - View activity logs

## Enhanced Permissions (vs Individual Chairpersons)
SuperStaff has 4 additional permissions beyond what individual MIT or MIS chairpersons have:
1. `requests.view_all` - View requests across both departments
2. `requests.assign` - Assign any type of request
3. `tasks.view_all` - View all tasks across departments
4. `tasks.reassign` - Reassign tasks between departments

## Technical Implementation

### Files Modified

#### Configuration Files
- `app/Config/AuthGroups.php` - Added superstaff group definition
- `app/Config/Routes.php` - Added superstaff to 20+ route filters

#### Database Files
- `app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php`
- `app/Database/Seeds/SuperStaffSeeder.php`

#### Helper Functions (app/Helpers/staff_helper.php)
Updated 4 functions to recognize superstaff:
1. `staff_campus_id()` - Returns null (campus_id) for superstaff to see all campuses
2. `staff_should_filter_by_assignment()` - Returns false for superstaff (no filtering)
3. `is_chairperson()` - Returns true for superstaff
4. `staff_get_department_staff_ids()` - Returns combined MIT + MIS staff IDs

#### Controllers
1. `app/Controllers/Staff/StaffManagementController.php` - Combined MIT + MIS staff
2. `app/Controllers/Staff/TaskAssignmentController.php` - Cross-department assignment
3. `app/Controllers/Staff/ActivityLogsController.php` - Admin-level access

#### Views
1. `app/Views/layouts/base.php` - Navigation menu access
2. `app/Views/components/assign_button.php` - Assignment button visibility
3. `app/Views/staff/my-staff/index.php` - Department filter tabs, fixed $request error
4. `app/Views/staff/ids.php` - Staff capability checks
5. `app/Views/staff/repairs.php` - Assignment button for repairs
6. `app/Views/staff/replacements.php` - Assignment button for replacements
7. `app/Views/staff/resets.php` - Assignment button for resets

#### Filters
- `app/Filters/TaskManagerAuthFilter.php` - Added superstaff to required roles

#### Commands (for maintenance)
1. `app/Commands/UpdateSuperstaffGroup.php` - Update group membership
2. `app/Commands/VerifySuperstaff.php` - Verify configuration
3. `app/Commands/ResetSuperstaffPassword.php` - Reset password to default

## Usage

### Login
```
Username: superstaff
Password: <REDACTED_USE_SPARK_RESET_COMMAND>
```

### Assigning Tasks
1. Navigate to any request page (Repairs, Replacements, or Resets)
2. Find the request you want to assign/reassign
3. Click "Assign" or "Reassign" button
4. Assignment modal shows all staff from **both MIT and MIS** with department labels:
   - MIT staff displayed as: `username (MIT)`
   - MIS staff displayed as: `username (MIS)`
   - Admin accounts displayed as: `username (Admin)`
5. Select staff member from either MIT or MIS department
6. (Optional) Add assignment notes
7. Submit assignment

**Cross-Department Assignment Example:**
- MIT repair request can be assigned to MIS staff member
- MIS replacement request can be assigned to MIT staff member
- Department labels make it clear which department each staff belongs to

### Viewing Staff by Department
1. Go to My Staff page
2. Use tabs to filter:
   - **All** - Shows combined MIT + MIS staff
   - **MIT** - Shows only MIT department staff
   - **MIS** - Shows only MIS department staff

### Managing Requests
SuperStaff automatically sees all requests from both departments on:
- Repairs page (Service Requests)
- Replacements page (Lost-ID Replacements)
- Resets page (Password Resets)

No manual filtering needed - all data is combined automatically.

## Database Commands

### Run Migration
```bash
php spark migrate
```

### Seed SuperStaff Account
```bash
php spark db:seed SuperStaffSeeder
```

### Verify Setup
```bash
php spark superstaff:verify
```

### Reset Password
```bash
php spark superstaff:reset-password
```

### Update Group Membership
```bash
php spark superstaff:update-group
```

## Security Notes

1. **Password**: Default password is `<REDACTED_USE_SPARK_RESET_COMMAND>` for development. Change in production.
2. **Permissions**: SuperStaff has elevated permissions. Monitor usage in Activity Logs.
3. **Cross-Department**: SuperStaff can reassign tasks between MIT and MIS. This is intentional.

## Troubleshooting

### Cannot See Assignment Buttons
**Cause**: View file missing 'superstaff' in staff_can check  
**Solution**: Already fixed in repairs.php, replacements.php, resets.php

### Cannot Access Route
**Cause**: Route filter missing 'superstaff'  
**Solution**: Already added to Routes.php for all 20+ routes

### Undefined Property Error
**Cause**: View accessing $this->request directly  
**Solution**: Already fixed by passing variables from controller

### Permission Denied
**Cause**: Missing superstaff group assignment  
**Solution**: Run `php spark superstaff:update-group`

## Testing Checklist

- [x] Login with superstaff account
- [x] Navigate all menu items (Dashboard, My Tasks, My Staff, etc.)
- [x] View combined MIT + MIS staff in My Staff page
- [x] Filter staff by department (All/MIT/MIS tabs)
- [x] View all repairs from both departments
- [x] View all replacements from both departments
- [x] View all resets from both departments
- [x] Assign repair task to MIT staff
- [x] Assign repair task to MIS staff
- [x] Reassign task between departments
- [x] View activity logs
- [x] No permission errors on any page
- [x] **Assignment dropdown shows all MIT and MIS staff with department labels**
- [x] **Staff displayed as: username (MIT) or username (MIS)**
- [x] **Cross-department assignment works correctly**

## Future Enhancements

1. **Dashboard Analytics**: Add combined MIT + MIS statistics
2. **Department Comparison**: Side-by-side department performance metrics
3. **Cross-Department Reports**: Unified reporting across both departments
4. **Bulk Assignment**: Assign multiple tasks at once
5. **Department Workload Balancing**: Suggest assignments based on workload

## Completion Status

✅ **COMPLETE** - All requested features implemented and tested:
- SuperStaff account created with password <REDACTED_USE_SPARK_RESET_COMMAND>
- Navigation matches MIT/MIS chairpersons
- All requests show combined MIT + MIS data
- Reassignment capability enabled on all request types
- Permission errors resolved
- Department filtering added to My Staff page

---

**Last Updated**: January 2027  
**Status**: Production Ready  
**Version**: 1.0
