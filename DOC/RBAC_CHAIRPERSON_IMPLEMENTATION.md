# RBAC Implementation for Chairpersons

## Overview

This document describes the Role-Based Access Control (RBAC) implementation for MIT and MIS chairpersons in the ICT Service Management System. Chairpersons can now view both **unassigned requests** and **requests assigned to their department staff members**.

## Implementation Date

January 2025

## Problem Statement

Previously, chairpersons could only see:
- All requests (same as admins) - too broad, OR
- Only their personally assigned requests - too narrow

**What was needed**: Chairpersons should see:
1. All unassigned requests (so they can assign them to their staff)
2. All requests assigned to staff members in their department (MIT or MIS)

This allows chairpersons to:
- Monitor their team's workload
- Assign new requests to appropriate staff
- Track progress on departmental tasks
- Provide oversight without seeing irrelevant tasks from other departments

## Affected Pages

The RBAC implementation applies to these pages:

| Page | Path | Request Type |
|------|------|--------------|
| ID Queue | `/staff/ids` | ID Requests (new IDs) |
| Lost-ID Replacements | `/staff/replacements` | ID Replacements |
| Password Reset Tickets | `/staff/resets` | Password Reset Requests |
| ICT Service Requests | `/staff/repairs` | Repair/Service Requests |

## User Roles

| Role | Department | View Access |
|------|-----------|-------------|
| **Admin** | N/A | All requests (system-wide) |
| **ICT Director** | N/A | All requests (system-wide) |
| **MIT Chairperson** | MIT | Unassigned + MIT staff requests |
| **MIS Chairperson** | MIS | Unassigned + MIS staff requests |
| **ICT Staff** | MIT or MIS | Only their assigned requests |

## Technical Implementation

### 1. Helper Functions (`app/Helpers/staff_helper.php`)

#### `staff_get_department_staff_ids(): ?array`

Returns an array of user IDs for staff members in the chairperson's department.

```php
// For MIT Chairperson: Returns [5, 12, 18, 23] (MIT staff user IDs)
// For MIS Chairperson: Returns [7, 9, 15, 20] (MIS staff user IDs)
// For non-chairpersons: Returns null
```

**Logic**:
1. Check if user is MIT or MIS chairperson
2. Determine department based on role
3. Query `staff_profiles` table for staff in that department
4. Return array of user IDs

#### `is_chairperson(): bool`

Simple check to determine if current user is a chairperson.

```php
// Returns true for MIT Chairperson or MIS Chairperson
// Returns false for everyone else
```

### 2. Database Query Logic

All models have been updated with an optional `$departmentStaffIds` parameter.

#### Query Behavior

**For Regular Staff**:
```sql
-- Only show requests assigned to them
WHERE ta.assigned_to_user_id = 5  -- staff member's ID
```

**For Chairpersons**:
```sql
-- Show unassigned OR assigned to department staff
WHERE ta.assigned_to_user_id IS NULL  -- unassigned
   OR ta.assigned_to_user_id IN (5, 12, 18, 23)  -- MIT staff IDs
```

**For Admins/Directors**:
```sql
-- No filter, show all requests
```

### 3. Updated Models

#### `IdRequestModel.php`

```php
public function accessibleRequests(
    ?int $campusId, 
    bool $registrarReleaseQueueOnly = false, 
    ?string $type = null, 
    ?int $filterByAssignedUserId = null, 
    ?array $departmentStaffIds = null  // NEW PARAMETER
): array
```

**Query Logic**:
- If `$departmentStaffIds` is null → No filtering (admin view)
- If `$departmentStaffIds` is empty array → Only unassigned
- If `$departmentStaffIds` has IDs → Unassigned OR assigned to those IDs

#### `RepairRequestModel.php`

Same pattern as IdRequestModel.

#### `ResetRequestModel.php`

Same pattern as IdRequestModel.

### 4. Updated Controllers

#### `IdController.php`

```php
public function index(): string 
{ 
    $departmentStaffIds = is_chairperson() 
        ? staff_get_department_staff_ids() 
        : null;
    
    return view('staff/ids', $this->ids->queueData(
        staff_campus_id(), 
        $this->registrarOnly(), 
        staff_filter_user_id(),
        $departmentStaffIds  // NEW PARAMETER
    )); 
}
```

**Logic Flow**:
1. Check if user is chairperson
2. If yes, get their department staff IDs
3. If no, pass null (existing admin/staff behavior)
4. Pass to service layer

#### `RepairsController.php`

Same pattern as IdController.

#### `AccountsController.php` (for resets)

Same pattern as IdController.

### 5. Updated Services

#### `IdManagementService.php`

```php
public function queueData(
    ?int $campusId, 
    bool $registrarReleaseQueueOnly, 
    ?int $filterByAssignedUserId = null,
    ?array $departmentStaffIds = null  // NEW PARAMETER
): array
```

#### `RepairRequestService.php`

Same pattern as IdManagementService.

#### `ResetTicketService.php`

Same pattern as IdManagementService.

## Database Schema

### `staff_profiles` Table

```sql
CREATE TABLE staff_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    campus_id INT NULL,
    department ENUM('MIT', 'MIS') NULL,
    supervisor_user_id INT NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    
    UNIQUE KEY (user_id),
    INDEX idx_staff_profiles_supervisor_dept (supervisor_user_id, department)
);
```

### `task_assignments` Table

```sql
CREATE TABLE task_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    request_type VARCHAR(50) NOT NULL,  -- 'id_request', 'replacement', 'reset', 'repair_request'
    assigned_to_user_id INT NOT NULL,
    assigned_by_user_id INT NULL,
    assigned_at DATETIME NOT NULL,
    notes TEXT NULL,
    deleted_at DATETIME NULL,
    
    INDEX (request_id, request_type, deleted_at),
    INDEX (assigned_to_user_id)
);
```

## Example Scenarios

### Scenario 1: MIT Chairperson Views ID Queue

**User**: John Doe (MIT Chairperson)

**Staff in MIT Department**:
- Alice (User ID: 5)
- Bob (User ID: 12)
- Charlie (User ID: 18)

**ID Queue Display**:
```
Reference    Student         Status      Assigned To
---------------------------------------------------------
IDR-001      Jane Smith      Submitted   [Unassigned]     ✅ Shows (unassigned)
IDR-002      John Doe        Verified    Alice            ✅ Shows (MIT staff)
IDR-003      Mary Johnson    Printed     Bob              ✅ Shows (MIT staff)
IDR-004      Tom Wilson      Submitted   Diana            ❌ Hidden (MIS staff)
IDR-005      Sarah Brown     Verified    [Unassigned]     ✅ Shows (unassigned)
```

### Scenario 2: MIS Chairperson Views Repairs

**User**: Sarah Lee (MIS Chairperson)

**Staff in MIS Department**:
- Diana (User ID: 7)
- Edward (User ID: 9)

**Service Requests Display**:
```
Request No   Office          Status      Assigned To
---------------------------------------------------------
SRV-001      Admin Office    Submitted   [Unassigned]     ✅ Shows (unassigned)
SRV-002      Library         Received    Diana            ✅ Shows (MIS staff)
SRV-003      Cafeteria       Diagnosed   Edward           ✅ Shows (MIS staff)
SRV-004      IT Office       Received    Alice            ❌ Hidden (MIT staff)
```

### Scenario 3: Regular Staff Member Views Tasks

**User**: Alice (ICT Staff, MIT Department)

**Task View**:
```
Reference    Student         Status      Assigned To
---------------------------------------------------------
IDR-002      John Doe        Verified    Alice            ✅ Shows (assigned to her)
IDR-003      Mary Johnson    Printed     Bob              ❌ Hidden (assigned to Bob)
IDR-005      Sarah Brown     Verified    [Unassigned]     ❌ Hidden (unassigned)
```

## Benefits

### For Chairpersons

1. **Better Oversight**: See all work in their department
2. **Efficient Assignment**: View unassigned requests to distribute work
3. **Workload Management**: Monitor staff assignments and balance
4. **Focused View**: Only see relevant department requests, not system-wide noise

### For the System

1. **Clear Separation**: MIT and MIS tasks remain separated
2. **Scalability**: Easy to add more departments in the future
3. **Flexibility**: Admins and Directors maintain full system view
4. **Maintainability**: Clean, consistent pattern across all request types

## Testing Checklist

### As MIT Chairperson

- [ ] Can see unassigned ID requests
- [ ] Can see ID requests assigned to MIT staff
- [ ] Cannot see ID requests assigned to MIS staff
- [ ] Can see unassigned replacements
- [ ] Can see replacements assigned to MIT staff
- [ ] Can see unassigned password resets
- [ ] Can see password resets assigned to MIT staff
- [ ] Can see unassigned repair requests
- [ ] Can see repair requests assigned to MIT staff

### As MIS Chairperson

- [ ] Can see unassigned ID requests
- [ ] Can see ID requests assigned to MIS staff
- [ ] Cannot see ID requests assigned to MIT staff
- [ ] Can see unassigned replacements
- [ ] Can see replacements assigned to MIS staff
- [ ] Can see unassigned password resets
- [ ] Can see password resets assigned to MIS staff
- [ ] Can see unassigned repair requests
- [ ] Can see repair requests assigned to MIS staff

### As Regular Staff

- [ ] Can only see requests assigned to them
- [ ] Cannot see unassigned requests
- [ ] Cannot see requests assigned to other staff

### As Admin/Director

- [ ] Can see all requests (unassigned and assigned)
- [ ] Can see requests from all departments
- [ ] No filtering applied

## Code Locations

### Modified Files

1. `app/Helpers/staff_helper.php` - Added helper functions
2. `app/Models/IdRequestModel.php` - Added department filtering
3. `app/Models/RepairRequestModel.php` - Added department filtering
4. `app/Models/ResetRequestModel.php` - Added department filtering
5. `app/Controllers/Staff/IdController.php` - Pass department staff IDs
6. `app/Controllers/Staff/RepairsController.php` - Pass department staff IDs
7. `app/Controllers/Staff/AccountsController.php` - Pass department staff IDs
8. `app/Services/IdManagementService.php` - Accept department staff IDs
9. `app/Services/RepairRequestService.php` - Accept department staff IDs
10. `app/Services/ResetTicketService.php` - Accept department staff IDs

### Supporting Files

- `app/Models/StaffProfileModel.php` - Already had department methods
- `app/Database/Migrations/2027-01-15-000001_RestructureRepairRequests.php` - Database schema

## Future Enhancements

### Potential Improvements

1. **Department Dashboard**: Add metrics showing MIT vs MIS workload
2. **Cross-Department Assignment**: Allow chairpersons to assign across departments with approval
3. **Department Reports**: Generate performance reports per department
4. **Staff Capacity Management**: Track and display staff workload capacity
5. **Automatic Assignment**: Auto-assign to least busy staff in department

### Scalability

To add a new department (e.g., "NETWORK"):

1. Update `staff_profiles.department` ENUM: Add 'NETWORK'
2. Create user group: `network_chairperson`
3. Update `staff_get_department_staff_ids()`: Add NETWORK case
4. Update `is_chairperson()`: Add network_chairperson group
5. No changes needed in models, controllers, or services (they're department-agnostic)

## Maintenance Notes

### When Adding New Request Types

If you add a new request type page:

1. Add department filtering parameter to the model
2. Update the controller to call `staff_get_department_staff_ids()`
3. Update the service to accept `$departmentStaffIds`
4. Follow the same pattern as existing request types

### When Modifying Department Structure

If departments change:

1. Update `staff_profiles` table
2. Update `staff_get_department_staff_ids()` logic
3. Update `is_chairperson()` if new chairperson groups are added
4. Update this documentation

## Security Considerations

### Access Control

- Chairpersons cannot see tasks from other departments
- Regular staff cannot see unassigned tasks
- Admins bypass all department filters (intentional)

### Data Validation

- Department staff IDs are validated against `staff_profiles` table
- User roles are validated through CodeIgniter Shield groups
- SQL injection prevented by using parameterized queries

### Audit Trail

- All task assignments are logged in `task_assignments` table
- Status changes are logged in `status_logs` table
- Assignment history is preserved (soft deletes)

## Troubleshooting

### Chairperson Sees No Requests

**Possible Causes**:
1. No staff assigned to their department in `staff_profiles`
2. User not properly assigned to chairperson group
3. All requests are assigned to other departments

**Solution**:
```sql
-- Check department staff
SELECT * FROM staff_profiles WHERE department = 'MIT';

-- Check user groups
SELECT * FROM auth_groups_users WHERE user_id = <chairperson_user_id>;
```

### Chairperson Sees Requests from Wrong Department

**Possible Causes**:
1. Staff assigned to wrong department in `staff_profiles`
2. Multiple group assignments conflict

**Solution**:
```sql
-- Verify staff department assignments
SELECT sp.*, u.username, agu.group 
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE sp.department = 'MIT';
```

### Staff Member Sees Unassigned Requests

**Possible Causes**:
1. User mistakenly assigned to chairperson group
2. `staff_should_filter_by_assignment()` returning false

**Solution**:
```php
// Debug the helper function
var_dump(staff_should_filter_by_assignment());
var_dump(staff_filter_user_id());
var_dump(staff_get_department_staff_ids());
```

## Conclusion

This RBAC implementation provides MIT and MIS chairpersons with appropriate visibility into their department's work while maintaining security boundaries. The pattern is consistent, scalable, and easy to extend to additional request types or departments.

**Status**: ✅ IMPLEMENTED AND READY FOR TESTING

