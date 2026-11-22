# SuperStaff Assignment Enhancement

## Overview
Enhanced the task assignment dropdown to show all MIT and MIS staff members with department labels when SuperStaff or ICT Director assigns tasks.

## Changes Made

### 1. TaskAssignmentController.php
Updated `getStaffForAssignment()` method to:

#### For SuperStaff & ICT Director
- Fetches staff from **both MIT and MIS** departments
- Labels each staff member with their department:
  - MIT staff: `username (MIT)`
  - MIS staff: `username (MIS)`
  - Admin/Superuser: `username (Admin)`

#### For MIT Chairperson
- Fetches only MIT department staff
- Labels: `username (MIT Chairperson)`

#### For MIS Chairperson
- Fetches only MIS department staff
- Labels: `username (MIS Chairperson)`

### 2. assign_button.php Component
Updated JavaScript `loadStaff()` function to:
- Use `display_name` field from API response (includes department label)
- Fallback to `username` if `display_name` not available
- Maintains backward compatibility

### 3. Response Format
API endpoint now returns:
```json
{
  "success": true,
  "staff": [
    {
      "user_id": 5,
      "username": "john.doe",
      "display_name": "john.doe (MIT)",
      "department": "MIT"
    },
    {
      "user_id": 8,
      "username": "jane.smith",
      "display_name": "jane.smith (MIS)",
      "department": "MIS"
    },
    {
      "user_id": 1,
      "username": "admin",
      "display_name": "admin (Admin)",
      "department": "Admin"
    }
  ],
  "count": 3
}
```

## Features

### Department Visibility
SuperStaff can now clearly see which department each staff member belongs to when assigning tasks.

### Cross-Department Assignment
- SuperStaff and ICT Director can assign MIT tasks to MIS staff and vice versa
- Individual chairpersons can only assign to their own department staff
- Department restrictions validated on both frontend and backend

### Sorting
Staff members are automatically sorted by:
1. Department (Admin, MIS, MIT alphabetically)
2. Username (alphabetically within each department)

### Visual Organization
The dropdown is organized with clear department labels:
```
Select staff member...
admin (Admin)
jane.smith (MIS)
mike.jones (MIS Chairperson)
john.doe (MIT)
sarah.lee (MIT Chairperson)
```

## Security

### Permission Validation
- Backend validates user group membership
- SuperStaff and ICT Director bypass department restrictions
- MIT/MIS Chairpersons are restricted to their own departments
- Validation occurs during both staff list fetch and assignment submission

### Department Cross-Check
```php
// SuperStaff and ICT Director can assign to any department
if (!$user->inGroup('superstaff') && !$user->inGroup('ict_director')) {
    if ($user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson')) {
        // Validate staff member belongs to correct department
    }
}
```

## Use Cases

### Example 1: SuperStaff Assigns MIT Task to MIS Staff
1. SuperStaff opens a repair request from MIT department
2. Clicks "Assign Task"
3. Sees dropdown with all MIT and MIS staff members
4. Selects "jane.smith (MIS)"
5. Assignment succeeds - cross-department assignment allowed

### Example 2: MIT Chairperson Assigns Task
1. MIT Chairperson opens any request
2. Clicks "Assign Task"
3. Sees only MIT department staff
4. Labels show "(MIT Chairperson)" to indicate supervisor
5. Cannot assign to MIS staff (not in dropdown)

### Example 3: MIS Chairperson Attempts Cross-Department
1. MIS Chairperson views requests
2. Only sees MIS staff in assignment dropdown
3. Cannot select MIT staff (not visible)
4. If attempting direct API call, backend blocks with 403 Forbidden

## Testing

### Test Cases

#### TC1: SuperStaff Views Staff List
- **Given**: User logged in as superstaff
- **When**: Opens assignment modal
- **Then**: Dropdown shows MIT staff with "(MIT)" and MIS staff with "(MIS)"

#### TC2: SuperStaff Assigns Cross-Department
- **Given**: SuperStaff viewing MIT repair request
- **When**: Assigns to MIS staff member
- **Then**: Assignment succeeds without error

#### TC3: MIT Chairperson Restricted
- **Given**: User logged in as mit_chairperson
- **When**: Opens assignment modal
- **Then**: Dropdown shows only MIT staff with "(MIT Chairperson)"

#### TC4: MIS Chairperson Restricted
- **Given**: User logged in as mis_chairperson
- **When**: Opens assignment modal
- **Then**: Dropdown shows only MIS staff with "(MIS Chairperson)"

#### TC5: Admin Visibility
- **Given**: Any user opens assignment modal
- **When**: Staff list loads
- **Then**: Admin/superuser accounts show with "(Admin)" label

## Benefits

1. **Clear Visibility**: SuperStaff immediately sees which department each staff member belongs to
2. **Efficient Assignment**: No need to remember or look up staff departments separately
3. **Workload Balancing**: Easy to distribute tasks across departments when needed
4. **Supervision Clarity**: Labels indicate whether staff report to MIT or MIS chairperson
5. **Organized Display**: Alphabetically sorted by department then username for easy scanning

## Future Enhancements

Potential improvements:
1. Add staff workload count in parentheses: `john.doe (MIT - 5 tasks)`
2. Color-code departments in dropdown (MIT = blue, MIS = green)
3. Show staff availability status: `jane.smith (MIS - Available)`
4. Group dropdown with `<optgroup>` tags by department
5. Add staff specialties: `john.doe (MIT - Network Specialist)`

## Related Files

- `app/Controllers/Staff/TaskAssignmentController.php` - Backend logic
- `app/Views/components/assign_button.php` - Assignment modal UI
- `app/Services/TaskManagerService.php` - Staff retrieval service
- `app/Models/StaffProfileModel.php` - Staff data model

## Version History

- **v1.0** (January 2027) - Initial implementation
- **v1.1** (January 2027) - Added department labels for SuperStaff

---

**Status**: ✅ Complete  
**Last Updated**: January 2027  
**Tested**: Yes
