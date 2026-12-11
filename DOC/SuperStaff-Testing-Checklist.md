# SuperStaff Testing Checklist

## Pre-Test Setup

- [ ] Migration run: `php spark migrate`
- [ ] Seeder run: `php spark db:seed SuperStaffSeeder`
- [ ] Verification: `php spark superstaff:verify` passes
- [ ] Database has MIT staff members
- [ ] Database has MIS staff members

---

## Test Session 1: Login & Navigation

### TC-001: Login
- [ ] Navigate to login page
- [ ] Enter username: `superstaff`
- [ ] Enter password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
- [ ] Click Login
- [ ] **Expected**: Login successful, redirected to dashboard

### TC-002: Navigation Menu
- [ ] Dashboard link visible and accessible
- [ ] My Tasks link visible and accessible
- [ ] My Staff link visible and accessible
- [ ] All Requests → Repairs visible and accessible
- [ ] All Requests → Replacements visible and accessible
- [ ] All Requests → Resets visible and accessible
- [ ] Activity Logs link visible and accessible
- [ ] Staff Management link visible and accessible
- [ ] Task Assignment link visible and accessible
- [ ] **Expected**: All menu items work without permission errors

---

## Test Session 2: My Staff Page

### TC-003: View All Staff
- [ ] Navigate to My Staff page
- [ ] Check "All" tab is selected by default
- [ ] **Expected**: Shows staff from both MIT and MIS departments

### TC-004: MIT Filter
- [ ] Click "MIT" tab
- [ ] **Expected**: Shows only MIT department staff
- [ ] Verify staff count decreases from "All" count

### TC-005: MIS Filter
- [ ] Click "MIS" tab
- [ ] **Expected**: Shows only MIS department staff
- [ ] Verify staff count decreases from "All" count

### TC-006: Switch Between Tabs
- [ ] Click "All" tab
- [ ] Click "MIT" tab
- [ ] Click "MIS" tab
- [ ] Click "All" tab again
- [ ] **Expected**: No errors, smooth transitions between filters

---

## Test Session 3: Repairs Page

### TC-007: View All Repairs
- [ ] Navigate to Repairs page
- [ ] **Expected**: Shows repair requests from both MIT and MIS departments
- [ ] Verify mix of departments in Office column

### TC-008: Assignment Modal - Staff List
- [ ] Find an unassigned repair request
- [ ] Click "Assign Task" button
- [ ] Assignment modal opens
- [ ] Check "Assign To Staff Member" dropdown
- [ ] **Expected**: Dropdown shows format:
  - `username (MIT)` for MIT staff
  - `username (MIS)` for MIS staff
  - `username (Admin)` for admin accounts

### TC-009: Assign to MIT Staff
- [ ] Open assignment modal for any repair
- [ ] Select MIT staff member from dropdown (shows "(MIT)")
- [ ] (Optional) Add assignment notes
- [ ] Click "Assign Task"
- [ ] **Expected**: Success message, page reloads, task shows assigned to selected staff

### TC-010: Assign to MIS Staff
- [ ] Open assignment modal for any repair
- [ ] Select MIS staff member from dropdown (shows "(MIS)")
- [ ] (Optional) Add assignment notes
- [ ] Click "Assign Task"
- [ ] **Expected**: Success message, page reloads, task shows assigned to selected staff

### TC-011: Reassign Between Departments
- [ ] Find a repair assigned to MIT staff
- [ ] Click "Reassign" button
- [ ] Select MIS staff member from dropdown
- [ ] Add note: "Cross-department reassignment test"
- [ ] Click "Assign Task"
- [ ] **Expected**: Success, task now assigned to MIS staff member

---

## Test Session 4: Replacements Page

### TC-012: View All Replacements
- [ ] Navigate to Replacements page
- [ ] **Expected**: Shows replacement requests (if any exist)
- [ ] No permission errors

### TC-013: Assignment Dropdown Format
- [ ] Click "Assign Task" on any replacement request
- [ ] Check dropdown format
- [ ] **Expected**: Staff members show with department labels
  - `username (MIT)`
  - `username (MIS)`
  - `username (Admin)`

### TC-014: Assign Replacement
- [ ] Select a staff member (any department)
- [ ] Submit assignment
- [ ] **Expected**: Assignment succeeds

---

## Test Session 5: Resets Page

### TC-015: View All Resets
- [ ] Navigate to Resets (Password Reset) page
- [ ] **Expected**: Shows reset requests (if any exist)
- [ ] No permission errors

### TC-016: Assignment Dropdown Format
- [ ] Click "Assign Task" on any reset request
- [ ] Check dropdown format
- [ ] **Expected**: Staff members show with department labels
  - `username (MIT)`
  - `username (MIS)`
  - `username (Admin)`

### TC-017: Assign Reset
- [ ] Select a staff member (any department)
- [ ] Submit assignment
- [ ] **Expected**: Assignment succeeds

---

## Test Session 6: Activity Logs

### TC-018: View Activity Logs
- [ ] Navigate to Activity Logs page
- [ ] **Expected**: Shows activity logs from both departments
- [ ] No permission errors

### TC-019: Verify Assignment Logs
- [ ] Look for recent assignment activities
- [ ] **Expected**: See logs for assignments made in previous tests
- [ ] Logs show assigner, assignee, and request details

---

## Test Session 7: Sorting & Organization

### TC-020: Dropdown Sorting
- [ ] Open any assignment modal
- [ ] Check dropdown list order
- [ ] **Expected**: Staff sorted by:
  1. Department (Admin, MIS, MIT)
  2. Username (alphabetically within department)

### TC-021: Department Grouping
- [ ] Observe dropdown organization
- [ ] **Expected**: 
  - Admin accounts appear first
  - MIS staff grouped together
  - MIT staff grouped together
  - Within each group, alphabetical order

---

## Test Session 8: Permission Boundaries

### TC-022: Compare with MIT Chairperson
- [ ] Logout as superstaff
- [ ] Login as `mit_chairperson`
- [ ] Open assignment modal
- [ ] **Expected**: Shows only MIT staff with "(MIT Chairperson)" label
- [ ] Cannot see MIS staff in dropdown

### TC-023: Compare with MIS Chairperson
- [ ] Logout
- [ ] Login as `mis_chairperson`
- [ ] Open assignment modal
- [ ] **Expected**: Shows only MIS staff with "(MIS Chairperson)" label
- [ ] Cannot see MIT staff in dropdown

### TC-024: SuperStaff Sees Both
- [ ] Logout
- [ ] Login as `superstaff`
- [ ] Open assignment modal
- [ ] **Expected**: Sees both MIT and MIS staff
- [ ] Labels show "(MIT)" and "(MIS)" NOT chairperson labels

---

## Test Session 9: Edge Cases

### TC-025: Empty Department
- [ ] If one department has no staff, open assignment modal
- [ ] **Expected**: Still works, shows staff from populated department only
- [ ] No errors or crashes

### TC-026: Long Username
- [ ] Create test user with long username
- [ ] Open assignment modal
- [ ] **Expected**: Dropdown displays properly, no text overflow

### TC-027: Special Characters in Username
- [ ] If username contains dots, hyphens, underscores
- [ ] Open assignment modal
- [ ] **Expected**: Displays correctly with department label

### TC-028: Rapid Tab Switching
- [ ] On My Staff page, rapidly click All → MIT → MIS → All
- [ ] **Expected**: No errors, filters update correctly each time

---

## Test Session 10: API Validation

### TC-029: Direct API Call (SuperStaff)
- [ ] Use browser dev tools or Postman
- [ ] GET `/staff/task-assignment/staff/available`
- [ ] Headers: Include auth cookies/session
- [ ] **Expected**: Returns JSON with `display_name` field
- [ ] Verify format: `username (DEPARTMENT)`

### TC-030: Direct API Call (MIT Chairperson)
- [ ] Login as mit_chairperson
- [ ] GET `/staff/task-assignment/staff/available`
- [ ] **Expected**: Returns only MIT staff
- [ ] Labels show "(MIT Chairperson)"

### TC-031: Direct API Call (MIS Chairperson)
- [ ] Login as mis_chairperson
- [ ] GET `/staff/task-assignment/staff/available`
- [ ] **Expected**: Returns only MIS staff
- [ ] Labels show "(MIS Chairperson)"

---

## Test Session 11: Cross-Department Scenarios

### TC-032: MIT Request → MIS Staff
- [ ] Find repair from MIT office/campus
- [ ] Assign to MIS staff member
- [ ] **Expected**: Assignment succeeds
- [ ] No department mismatch errors

### TC-033: MIS Request → MIT Staff
- [ ] Find repair from MIS office/campus
- [ ] Assign to MIT staff member
- [ ] **Expected**: Assignment succeeds
- [ ] No department mismatch errors

### TC-034: Reassign MIT→MIS→MIT
- [ ] Start with MIT staff assigned
- [ ] Reassign to MIS staff
- [ ] Reassign back to MIT staff
- [ ] **Expected**: All reassignments succeed
- [ ] Assignment history tracks all changes

---

## Test Session 12: Regression Tests

### TC-035: Regular Chairperson Still Works
- [ ] Login as mit_chairperson
- [ ] Assign tasks
- [ ] **Expected**: All existing functionality still works
- [ ] No impact from SuperStaff changes

### TC-036: Admin Still Works
- [ ] Login as admin account
- [ ] Access admin features
- [ ] **Expected**: Admin functions unaffected

### TC-037: Regular Staff View
- [ ] Login as regular technical staff
- [ ] View "My Tasks"
- [ ] **Expected**: Only sees own assigned tasks
- [ ] Cannot access SuperStaff features

---

## Post-Test Validation

### Database Checks
- [ ] Query `users` table: superstaff account exists
- [ ] Query `auth_groups_users`: superstaff in correct group
- [ ] Query `task_assignments`: assignments created properly
- [ ] Query `assignment_history`: reassignments logged

### Log Checks
- [ ] Check `writable/logs/`: No PHP errors
- [ ] Check Activity Logs UI: All actions recorded
- [ ] Verify assignment timestamps accurate

### Security Checks
- [ ] SuperStaff cannot access routes they shouldn't
- [ ] Regular chairpersons cannot assign cross-department
- [ ] Department restrictions properly enforced

---

## Success Criteria

All 37 test cases must pass:
- ✅ No permission errors
- ✅ Assignment dropdown shows department labels correctly
- ✅ Cross-department assignment works for SuperStaff
- ✅ Department restrictions enforced for chairpersons
- ✅ Sorting and organization as expected
- ✅ No regression in existing features
- ✅ All API endpoints return correct data
- ✅ Activity logs track all operations

---

## Bug Report Template

If any test fails, document as:

```
Test Case: TC-XXX
Status: FAIL
Expected: [description]
Actual: [what happened]
Steps to Reproduce:
1. [step]
2. [step]
3. [result]

Error Messages:
[any error messages]

Screenshots:
[if applicable]

Priority: High/Medium/Low
```

---

## Test Environment

- **System**: ICT Task Management System
- **Module**: SuperStaff Role v1.1
- **Database**: [MySQL/MariaDB version]
- **PHP**: [version]
- **CodeIgniter**: 4.x
- **Browser**: [Chrome/Firefox/Edge version]

## Test Execution

- **Tester**: _______________
- **Date**: _______________
- **Duration**: _______________
- **Pass Rate**: ___ / 37
- **Status**: PASS / FAIL

---

**Version**: 1.1  
**Last Updated**: January 2027  
**Status**: Ready for Testing
