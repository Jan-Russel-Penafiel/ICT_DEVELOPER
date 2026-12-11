# SuperStaff - All Requests Pages Update

## Summary

Updated all request queue pages to show combined MIT and MIS department tasks for SuperStaff, providing complete cross-department visibility.

**Date**: 2026-11-20  
**Status**: ✅ Complete

---

## What Changed

### Request Pages Affected (5 pages)

1. **ID Queue** (`staff/ids`)
2. **Replacements** (`staff/replacements`)
3. **Accounts** (`staff/accounts`)
4. **Resets** (`staff/resets`)
5. **Repairs** (`staff/repairs`)

### Visibility Matrix

| User Role | What They See |
|-----------|---------------|
| **MIT Chairperson** | Unassigned + MIT staff tasks |
| **MIS Chairperson** | Unassigned + MIS staff tasks |
| **SuperStaff** | Unassigned + MIT staff + MIS staff tasks ✨ |
| **ICT Director** | All tasks (no filtering) |
| **Regular Staff** | Only their assigned tasks |

---

## Implementation Details

### Helper Functions Updated

File: `app/Helpers/staff_helper.php`

#### 1. `staff_campus_id()`
**Purpose**: Returns null for users who can see all campuses

**Change**:
```php
// Before:
if ($user->inGroup('superuser', 'admin', 'ict', 'ict_director', 
                   'mit_chairperson', 'mis_chairperson'))

// After:
if ($user->inGroup('superuser', 'admin', 'ict', 'ict_director', 
                   'mit_chairperson', 'mis_chairperson', 'superstaff'))
```

#### 2. `staff_should_filter_by_assignment()`
**Purpose**: Determines if user should only see their assigned tasks

**Change**:
```php
// Before:
if ($user->inGroup('superuser', 'admin', 'ict_director', 
                   'mit_chairperson', 'mis_chairperson'))

// After:
if ($user->inGroup('superuser', 'admin', 'ict_director', 
                   'mit_chairperson', 'mis_chairperson', 'superstaff'))
```

**Result**: SuperStaff can see all tasks, not just assigned ones

#### 3. `is_chairperson()`
**Purpose**: Check if user is a chairperson or superstaff

**Change**:
```php
// Before:
return $user->inGroup('mit_chairperson', 'mis_chairperson');

// After:
return $user->inGroup('mit_chairperson', 'mis_chairperson', 'superstaff');
```

**Result**: SuperStaff is treated as a chairperson for filtering

#### 4. `staff_get_department_staff_ids()`
**Purpose**: Get staff IDs for department filtering

**Major Update**:
```php
// NEW: Special handling for SuperStaff
if ($user->inGroup('superstaff')) {
    $mitStaff = $staffModel->getStaffByDepartment('MIT');
    $misStaff = $staffModel->getStaffByDepartment('MIS');
    $allStaff = array_merge($mitStaff, $misStaff);
    
    return array_map(fn($staff) => (int)$staff['user_id'], $allStaff);
}

// Existing: MIT/MIS chairpersons get their department only
if ($user->inGroup('mit_chairperson')) {
    $department = 'MIT';
} elseif ($user->inGroup('mis_chairperson')) {
    $department = 'MIS';
}
```

**Result**: SuperStaff gets combined MIT + MIS staff IDs

---

## How Filtering Works

### Controllers Using the Helpers

All controllers already call these helper functions:

#### RepairsController
```php
public function index(): string 
{
    $this->authorize('repairs.view');
    
    $departmentStaffIds = is_chairperson() 
        ? staff_get_department_staff_ids() 
        : null;
        
    return view('staff/repairs', 
        $this->repairs->indexData(staff_filter_user_id(), $departmentStaffIds)
    ); 
}
```

#### IdController
```php
public function index(): string 
{ 
    $departmentStaffIds = is_chairperson() 
        ? staff_get_department_staff_ids() 
        : null;
        
    return view('staff/ids', 
        $this->ids->queueData(staff_campus_id(), $this->registrarOnly(), 
            staff_filter_user_id(), $departmentStaffIds)
    ); 
}

public function replacements(): string 
{ 
    $departmentStaffIds = is_chairperson() 
        ? staff_get_department_staff_ids() 
        : null;
        
    return view('staff/replacements', 
        $this->ids->replacementsData(staff_campus_id(), 
            staff_filter_user_id(), $departmentStaffIds)
    ); 
}
```

#### AccountsController
```php
public function resets(): string 
{ 
    $departmentStaffIds = is_chairperson() 
        ? staff_get_department_staff_ids() 
        : null;
        
    return view('staff/resets', 
        ['requests' => $this->resetService->all(
            staff_filter_user_id(), $departmentStaffIds
        )]
    ); 
}
```

### Models Using Department Staff IDs

Example: `RepairRequestModel::newestFirst()`

```php
public function newestFirst(?int $filterByAssignedUserId = null, 
                           ?array $departmentStaffIds = null): array
{
    $query = $this->select('repair_requests.*, ...')
        ->join('task_assignments ta', ...);
    
    // For chairpersons/superstaff: show unassigned OR assigned to department staff
    if ($departmentStaffIds !== null) {
        if (empty($departmentStaffIds)) {
            // Department has no staff, only show unassigned
            $query->where('ta.assigned_to_user_id IS NULL');
        } else {
            // Show unassigned OR assigned to department staff
            $query->groupStart()
                ->where('ta.assigned_to_user_id IS NULL')
                ->orWhereIn('ta.assigned_to_user_id', $departmentStaffIds)
            ->groupEnd();
        }
    }
    
    return $query->orderBy('repair_requests.created_at', 'DESC')->findAll();
}
```

**How It Works**:
- **For SuperStaff**: `$departmentStaffIds` contains both MIT and MIS staff IDs
- Query shows: Tasks with no assignment OR tasks assigned to anyone in MIT OR MIS
- **Result**: Complete visibility across both departments

---

## Example Scenarios

### Scenario 1: Repair Request Assignment

**Database State**:
- Repair #1: Unassigned
- Repair #2: Assigned to MIT Staff Member A
- Repair #3: Assigned to MIS Staff Member B
- Repair #4: Assigned to Regular ICT Staff C

**What Each User Sees**:

| User | Sees Repairs | Reason |
|------|-------------|--------|
| MIT Chair | #1, #2 | Unassigned + MIT assignments |
| MIS Chair | #1, #3 | Unassigned + MIS assignments |
| **SuperStaff** | **#1, #2, #3** | **Unassigned + MIT + MIS** |
| ICT Director | #1, #2, #3, #4 | All repairs (no filtering) |
| Staff Member A | #2 | Only their assignment |

### Scenario 2: ID Request Queue

**Database State**:
- ID Request #1: Not assigned
- ID Request #2: Assigned to MIT Staff
- ID Request #3: Assigned to MIS Staff

**SuperStaff View**:
- ✅ Can see all 3 ID requests
- ✅ Can assign #1 to either MIT or MIS staff
- ✅ Can reassign #2 or #3 to different staff
- ✅ Complete oversight of both departments

### Scenario 3: Password Resets

**Database State**:
- Reset #1: Submitted (no assignment)
- Reset #2: Assigned to MIT staff
- Reset #3: Assigned to MIS staff  
- Reset #4: Completed by MIT staff
- Reset #5: Completed by MIS staff

**SuperStaff View**:
- ✅ Sees all 5 reset requests
- ✅ Can track progress across both departments
- ✅ Can identify bottlenecks in either department
- ✅ Can reassign work between departments if needed

---

## Benefits

### 1. Complete Visibility
- SuperStaff sees everything MIT and MIS chairpersons see, combined
- No blind spots in departmental operations
- Better resource allocation across departments

### 2. Cross-Department Management
- Can assign tasks to either MIT or MIS staff
- Can balance workload between departments
- Emergency coverage when one chairperson is unavailable

### 3. Comprehensive Reporting
- Single view of all departmental activities
- Easier to identify trends and issues
- Better decision-making with complete data

### 4. Flexibility
- Can step in for either chairperson
- Handles peak loads by redirecting work
- Provides backup during absences

---

## Testing

### Test Cases

#### Test 1: ID Queue
```
Login: superstaff / <REDACTED_USE_SPARK_RESET_COMMAND>
Navigate: staff/ids
Expected:
  ✓ See unassigned ID requests
  ✓ See ID requests assigned to MIT staff
  ✓ See ID requests assigned to MIS staff
  ✓ Can assign requests to MIT or MIS staff
```

#### Test 2: Repairs
```
Login: superstaff / <REDACTED_USE_SPARK_RESET_COMMAND>
Navigate: staff/repairs
Expected:
  ✓ See unassigned repair requests
  ✓ See repairs assigned to MIT staff
  ✓ See repairs assigned to MIS staff
  ✓ Can diagnose and assess any repair
  ✓ Can assign repairs to either department
```

#### Test 3: Replacements
```
Login: superstaff / <REDACTED_USE_SPARK_RESET_COMMAND>
Navigate: staff/replacements
Expected:
  ✓ See all replacement requests
  ✓ See replacements handled by MIT staff
  ✓ See replacements handled by MIS staff
  ✓ Can mark any replacement as paid
```

#### Test 4: Password Resets
```
Login: superstaff / <REDACTED_USE_SPARK_RESET_COMMAND>
Navigate: staff/resets
Expected:
  ✓ See unassigned reset requests
  ✓ See resets assigned to MIT staff
  ✓ See resets assigned to MIS staff
  ✓ Can update status of any reset
```

#### Test 5: Accounts
```
Login: superstaff / <REDACTED_USE_SPARK_RESET_COMMAND>
Navigate: staff/accounts
Expected:
  ✓ See all account batches
  ✓ No department filtering (all accounts visible)
```

### Comparison Testing

**Setup**: Create test data with:
- Some tasks assigned to MIT staff
- Some tasks assigned to MIS staff
- Some tasks unassigned

**Test**:
1. Login as MIT Chairperson → Record count
2. Login as MIS Chairperson → Record count
3. Login as SuperStaff → Record count

**Expected**:
```
SuperStaff count ≥ MIT Chairperson count
SuperStaff count ≥ MIS Chairperson count
SuperStaff count ≈ MIT count + MIS count - unassigned count
```

---

## Files Modified

### 1. app/Helpers/staff_helper.php
**Functions Updated**: 4

- `staff_campus_id()` - Added superstaff to unrestricted users
- `staff_should_filter_by_assignment()` - SuperStaff sees all tasks
- `is_chairperson()` - Returns true for superstaff
- `staff_get_department_staff_ids()` - Returns MIT + MIS staff for superstaff

**Lines Changed**: ~40 lines across 4 functions

### Controllers (No Changes - Already Using Helpers)
- ✅ `app/Controllers/Staff/RepairsController.php`
- ✅ `app/Controllers/Staff/IdController.php`
- ✅ `app/Controllers/Staff/AccountsController.php`

### Models (No Changes - Already Using Department Staff IDs)
- ✅ `app/Models/RepairRequestModel.php`
- ✅ `app/Services/IdManagementService.php`
- ✅ `app/Services/ResetTicketService.php`

---

## Rollback Procedure

If issues arise:

```bash
# Revert helper functions
git checkout HEAD -- app/Helpers/staff_helper.php

# Test each request page
# - Login as MIT chairperson → should work
# - Login as MIS chairperson → should work
# - Login as superstaff → will revert to previous behavior
```

---

## Related Documentation

- [SuperStaff Account](SUPERSTAFF_ACCOUNT.md) - Main documentation
- [SuperStaff Bug Fix](SUPERSTAFF_BUGFIX.md) - Permission fixes
- [SuperStaff Navigation Update](SUPERSTAFF_NAVIGATION_UPDATE.md) - Nav changes
- [SuperStaff Final Credentials](SUPERSTAFF_FINAL_CREDENTIALS.md) - Login info

---

## Future Enhancements

### Potential Additions

1. **Department Filter Toggle**
   - Add tabs to each page: "All" / "MIT Only" / "MIS Only"
   - Let SuperStaff filter view by department
   - Similar to My Staff page tabs

2. **Department Statistics Dashboard**
   - Show counts by department
   - Compare workload between MIT and MIS
   - Identify which department needs help

3. **Cross-Department Assignment**
   - Direct "Transfer to MIT" or "Transfer to MIS" buttons
   - Streamline cross-department reassignment
   - Track transfers in history

4. **Department Performance Metrics**
   - Average completion time by department
   - Success rate by department
   - Workload balance indicators

---

**Last Updated**: 2026-11-20  
**Updated By**: System Administrator  
**Version**: 1.0  
**Status**: ✅ Production Ready
