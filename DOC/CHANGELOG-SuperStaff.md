# SuperStaff Role - Change Log

## Version 1.3 - Status Restrictions and Accounts Table

### Updates
- SuperStaff retains request queue visibility and cross-division task assignment/rerouting, but cannot change request statuses.
- Status restrictions are enforced in the request services as well as hidden from request-page controls.
- Institutional Accounts now displays Risk Level and Priority as separate columns, matching ICT Service Requests.

## Version 1.2 - Cross-Division Request Management (December 2026)

### Updates
- SuperStaff navigation now links to every request queue and My Tasks.
- Request queue results include tasks assigned to staff under both MIS and MIT chiefs.
- SuperStaff can assign or reroute active requests to eligible MIS or MIT staff.
- Status changes and assignment/rerouting actions are added to the acting user's activity log.
- Staff and requesters can open and export only their own activity logs; the ICT Director retains system-wide log access.

No database migration is required.

## Version 1.1 - Assignment Enhancement (January 2027)

### New Features
✅ **Department Labels in Assignment Dropdown**
- Assignment modal now shows department affiliation for each staff member
- Format: `username (DEPARTMENT)`
- Examples:
  - `john.doe (MIT)`
  - `jane.smith (MIS)`
  - `admin (Admin)`

### Benefits
- **Clear Visibility**: SuperStaff can immediately identify which department each staff belongs to
- **Better Decision Making**: Easy to balance workload across departments
- **No Confusion**: No need to remember or look up staff departments separately
- **Organized Display**: Staff sorted by department, then alphabetically by username

### Files Modified
1. `app/Controllers/Staff/TaskAssignmentController.php`
   - Updated `getStaffForAssignment()` method
   - Added department labeling logic
   - Enhanced sorting (department → username)

2. `app/Views/components/assign_button.php`
   - Updated `loadStaff()` JavaScript function
   - Now uses `display_name` field with department labels
   - Backward compatible with existing data

### Technical Details
```php
// API Response Format
{
  "success": true,
  "staff": [
    {
      "user_id": 5,
      "username": "john.doe",
      "display_name": "john.doe (MIT)",
      "department": "MIT"
    }
  ]
}
```

### User Experience
**Before:**
```
Select staff member...
admin
john.doe
jane.smith
mike.jones
```

**After:**
```
Select staff member...
admin (Admin)
jane.smith (MIS)
mike.jones (MIS)
john.doe (MIT)
sarah.lee (MIT)
```

---

## Version 1.0 - Initial Implementation (January 2027)

### Core Features
✅ **SuperStaff Account Created**
- Username: `superstaff`
- Password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
- User ID: 20
- Group: `superstaff`

✅ **18 Permissions Granted**
- 4 Staff Management permissions
- 8 Request Management permissions
- 3 Task Operations permissions
- 2 Reports & Analytics permissions
- 1 Activity Logs permission

✅ **Enhanced Permissions** (4 beyond regular chairpersons)
1. `requests.view_all` - View all MIT + MIS requests
2. `requests.assign` - Assign any request type
3. `tasks.view_all` - View all tasks across departments
4. `tasks.reassign` - Reassign tasks between departments

✅ **Navigation Access**
- Same navigation as MIT and MIS Chairpersons
- Access to all request pages, staff management, activity logs

✅ **My Staff Page Enhancement**
- Department filter tabs: All / MIT / MIS
- Shows combined staff from both departments
- Fixed undefined property error ($this->request)

✅ **All Requests Pages**
- Repairs, Replacements, Resets all show combined MIT + MIS data
- No filtering by department for SuperStaff
- Full visibility across entire system

✅ **Assignment & Reassignment**
- Can assign tasks to MIT or MIS staff
- Can reassign tasks between departments
- Assignment buttons visible on all request types

✅ **Cross-Department Operations**
- Helper functions updated to support SuperStaff
- `staff_campus_id()` returns null (no campus restriction)
- `staff_should_filter_by_assignment()` returns false (no filtering)
- `is_chairperson()` returns true
- `staff_get_department_staff_ids()` returns MIT + MIS combined

### Files Created
1. `app/Config/AuthGroups.php` - SuperStaff group definition
2. `app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php`
3. `app/Database/Seeds/SuperStaffSeeder.php`
4. `app/Commands/UpdateSuperstaffGroup.php`
5. `app/Commands/VerifySuperstaff.php`
6. `app/Commands/ResetSuperstaffPassword.php`

### Files Modified
1. `app/Config/Routes.php` - Added superstaff to 20+ route filters
2. `app/Views/layouts/base.php` - Navigation menu access
3. `app/Filters/TaskManagerAuthFilter.php` - Added superstaff to required roles
4. `app/Controllers/Staff/StaffManagementController.php` - Combined MIT + MIS staff view
5. `app/Controllers/Staff/TaskAssignmentController.php` - Cross-department assignment
6. `app/Controllers/Staff/ActivityLogsController.php` - Admin-level access
7. `app/Views/components/assign_button.php` - Assignment button visibility
8. `app/Views/staff/my-staff/index.php` - Department tabs, fixed error
9. `app/Helpers/staff_helper.php` - Updated 4 helper functions
10. `app/Views/staff/ids.php` - Updated staff_can checks
11. `app/Views/staff/repairs.php` - Assignment button for repairs
12. `app/Views/staff/replacements.php` - Assignment button for replacements
13. `app/Views/staff/resets.php` - Assignment button for resets

### Bugs Fixed
1. **Undefined property: CodeIgniter\View\View::$request**
   - Location: `app/Views/staff/my-staff/index.php` line 8
   - Fix: Pass `departmentFilter` from controller instead of accessing in view

2. **"Unable to continue - You do not have permission"**
   - Location: Multiple route access attempts
   - Fix: Added 'superstaff' to all route filters in `Routes.php`

3. **Assignment buttons not visible to SuperStaff**
   - Location: repairs.php, replacements.php, resets.php
   - Fix: Added 'superstaff' to `staff_can()` checks

### Commands Available
```bash
# Run migration
php spark migrate

# Seed SuperStaff account
php spark db:seed SuperStaffSeeder

# Verify setup
php spark superstaff:verify

# Reset password to default (<REDACTED_USE_SPARK_RESET_COMMAND>)
php spark superstaff:reset-password

# Update group membership
php spark superstaff:update-group
```

---

## Upgrade Path

### From No SuperStaff to v1.0
1. Run migration: `php spark migrate`
2. Run seeder: `php spark db:seed SuperStaffSeeder`
3. Verify: `php spark superstaff:verify`
4. Login with username: `superstaff`, password: `<REDACTED_USE_SPARK_RESET_COMMAND>`

### From v1.0 to v1.1
No database changes required. Just update the two modified files:
1. `app/Controllers/Staff/TaskAssignmentController.php`
2. `app/Views/components/assign_button.php`

Changes are backward compatible. Existing functionality continues to work.

---

## Security Considerations

### v1.1
- Department labels are read-only display information
- No new security vulnerabilities introduced
- Backend validation unchanged (still validates department restrictions)

### v1.0
- Default password `<REDACTED_USE_SPARK_RESET_COMMAND>` should be changed in production
- SuperStaff has elevated permissions - monitor usage in Activity Logs
- Cross-department reassignment is intentional and audited
- All operations logged in `assignment_history` table

---

## Known Limitations

### Current Version (v1.1)
- Department labels based on `staff_profiles.department` column
- Admin/superuser accounts always show "(Admin)" label
- No workload count shown in dropdown yet
- No visual color-coding by department

### Planned Enhancements
1. Add task count to labels: `john.doe (MIT - 5 tasks)`
2. Color-code departments in UI
3. Show staff availability status
4. Group dropdown with `<optgroup>` tags
5. Add staff specialties to labels

---

## Documentation

### Created Documents
1. `DOC/SuperStaff-Implementation-Complete.md` - Full implementation guide
2. `DOC/SuperStaff-Role-Definition.md` - Role and permissions
3. `DOC/SuperStaff-Setup-Guide.md` - Setup instructions
4. `DOC/SuperStaff-Permissions-Matrix.md` - Permission details
5. `DOC/SuperStaff-Assignment-Enhancement.md` - v1.1 enhancement details
6. `DOC/CHANGELOG-SuperStaff.md` - This file

---

**Project**: ICT Task Management System  
**Module**: SuperStaff Role  
**Status**: Active Development  
**Latest Version**: 1.3
**Last Updated**: January 2027
