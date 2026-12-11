# RBAC Testing Guide for Chairpersons

## Prerequisites

Before testing, ensure the following setup is complete:

### 1. Database Setup
- [ ] `staff_profiles` table has `supervisor_user_id`
- [ ] `task_assignments` table exists
- [ ] Staff members are linked to an active chief through `supervisor_user_id`

### 2. User Accounts
You need test accounts for:
- [ ] MIT Chairperson account
- [ ] MIS Chairperson account
- [ ] MIT Staff member account
- [ ] MIS Staff member account
- [ ] Admin/Superuser account

### 3. Test Data
Create some test requests:
- [ ] At least 2 unassigned ID requests
- [ ] At least 1 ID request assigned to MIT staff
- [ ] At least 1 ID request assigned to MIS staff
- [ ] Similar data for Replacements, Resets, and Repairs

## Setup Test Data

### Step 1: Verify Supervisor Assignments

Run this query to check staff and supervisor roles:

```sql
SELECT 
    u.id,
    u.username,
    sp.supervisor_user_id,
    staff_role.group as role,
    chief_role.group as supervisor_role
FROM users u
LEFT JOIN staff_profiles sp ON sp.user_id = u.id
LEFT JOIN auth_groups_users staff_role ON staff_role.user_id = u.id
LEFT JOIN auth_groups_users chief_role ON chief_role.user_id = sp.supervisor_user_id
    AND chief_role.group IN ('chief_ict', 'chief_mis')
WHERE staff_role.group IN ('chief_ict', 'chief_mis', 'ict')
ORDER BY chief_role.group, u.username;
```

### Step 2: Create Test Assignments

```sql
-- Assign one task to MIT staff member
INSERT INTO task_assignments (request_id, request_type, assigned_to_user_id, assigned_at)
VALUES (1, 'id_request', 5, NOW());  -- Replace 5 with MIT staff user ID

-- Assign one task to MIS staff member
INSERT INTO task_assignments (request_id, request_type, assigned_to_user_id, assigned_at)
VALUES (2, 'id_request', 7, NOW());  -- Replace 7 with MIS staff user ID

-- Leave at least one task unassigned (no insert needed)
```

## Test Scenarios

### Scenario 1: MIT Chairperson Login

#### Test: ID Queue Page

1. **Login** as MIT Chairperson
2. **Navigate** to ID Queue (`/staff/ids`)
3. **Expected Results**:

| Request | Status | Assigned To | Should Display? |
|---------|--------|-------------|-----------------|
| IDR-001 | Submitted | Unassigned | ✅ YES |
| IDR-002 | Verified | Alice (MIT) | ✅ YES |
| IDR-003 | Verified | Bob (MIT) | ✅ YES |
| IDR-004 | Submitted | Diana (MIS) | ❌ NO |
| IDR-005 | Printed | Unassigned | ✅ YES |

**Checklist**:
- [ ] Can see unassigned requests
- [ ] Can see requests assigned to MIT staff
- [ ] Cannot see requests assigned to MIS staff
- [ ] Assign button works for unassigned requests
- [ ] Can view details of MIT-assigned requests

#### Test: Replacements Page

1. **Navigate** to Lost-ID Replacements (`/staff/replacements`)
2. **Verify**:
   - [ ] Unassigned replacements are visible
   - [ ] MIT staff replacements are visible
   - [ ] MIS staff replacements are NOT visible

#### Test: Password Resets Page

1. **Navigate** to Password Reset Tickets (`/staff/resets`)
2. **Verify**:
   - [ ] Unassigned resets are visible
   - [ ] MIT staff resets are visible
   - [ ] MIS staff resets are NOT visible

#### Test: ICT Service Requests Page

1. **Navigate** to ICT Service Requests (`/staff/repairs`)
2. **Verify**:
   - [ ] Unassigned repairs are visible
   - [ ] MIT staff repairs are visible
   - [ ] MIS staff repairs are NOT visible

---

### Scenario 2: MIS Chairperson Login

#### Test: ID Queue Page

1. **Login** as MIS Chairperson
2. **Navigate** to ID Queue (`/staff/ids`)
3. **Expected Results**:

| Request | Status | Assigned To | Should Display? |
|---------|--------|-------------|-----------------|
| IDR-001 | Submitted | Unassigned | ✅ YES |
| IDR-002 | Verified | Alice (MIT) | ❌ NO |
| IDR-003 | Verified | Bob (MIT) | ❌ NO |
| IDR-004 | Submitted | Diana (MIS) | ✅ YES |
| IDR-005 | Printed | Unassigned | ✅ YES |

**Checklist**:
- [ ] Can see unassigned requests
- [ ] Can see requests assigned to MIS staff
- [ ] Cannot see requests assigned to MIT staff
- [ ] Assign button works for unassigned requests

#### Test: All Other Pages

Repeat the same verification for:
- [ ] Replacements page
- [ ] Password Resets page
- [ ] ICT Service Requests page

---

### Scenario 3: Regular MIT Staff Member Login

#### Test: All Request Pages

1. **Login** as regular MIT staff member (e.g., Alice)
2. **Navigate** to each request page
3. **Expected Results**:

| Request | Status | Assigned To | Should Display? |
|---------|--------|-------------|-----------------|
| IDR-001 | Submitted | Unassigned | ❌ NO |
| IDR-002 | Verified | Alice (ME) | ✅ YES |
| IDR-003 | Verified | Bob (MIT) | ❌ NO |
| IDR-004 | Submitted | Diana (MIS) | ❌ NO |

**Checklist**:
- [ ] Can ONLY see requests assigned to them
- [ ] Cannot see unassigned requests
- [ ] Cannot see requests assigned to other staff
- [ ] My Tasks page shows correct assignments

---

### Scenario 4: Regular MIS Staff Member Login

#### Test: All Request Pages

1. **Login** as regular MIS staff member (e.g., Diana)
2. **Navigate** to each request page
3. **Verify**:
   - [ ] Can ONLY see requests assigned to them
   - [ ] Cannot see unassigned requests
   - [ ] Cannot see requests assigned to MIT staff
   - [ ] Cannot see requests assigned to other MIS staff

---

### Scenario 5: Admin/Superuser Login

#### Test: All Request Pages

1. **Login** as Admin or Superuser
2. **Navigate** to each request page
3. **Expected Results**:

| Request | Status | Assigned To | Should Display? |
|---------|--------|-------------|-----------------|
| IDR-001 | Submitted | Unassigned | ✅ YES |
| IDR-002 | Verified | Alice (MIT) | ✅ YES |
| IDR-003 | Verified | Bob (MIT) | ✅ YES |
| IDR-004 | Submitted | Diana (MIS) | ✅ YES |
| IDR-005 | Printed | Unassigned | ✅ YES |

**Checklist**:
- [ ] Can see ALL requests (no filtering)
- [ ] Can see unassigned requests
- [ ] Can see MIT staff requests
- [ ] Can see MIS staff requests
- [ ] Full system visibility maintained

---

## Task Assignment Testing

### Test: MIT Chairperson Assigns Task

1. **Login** as MIT Chairperson
2. **Navigate** to ID Queue
3. **Find** an unassigned request
4. **Click** "Assign" button
5. **Select** an MIT staff member from dropdown
6. **Assign** the task

**Verification**:
- [ ] Task appears in MIT staff member's "My Tasks"
- [ ] Task still visible to MIT chairperson
- [ ] Task NOT visible to MIS chairperson
- [ ] Task NOT visible to other MIT staff members

### Test: MIS Chairperson Assigns Task

1. **Login** as MIS Chairperson
2. **Navigate** to Repair Requests
3. **Assign** an unassigned request to MIS staff

**Verification**:
- [ ] Task appears in MIS staff member's "My Tasks"
- [ ] Task still visible to MIS chairperson
- [ ] Task NOT visible to MIT chairperson
- [ ] Task NOT visible to MIT staff members

---

## Edge Cases to Test

### Edge Case 1: Staff Member Without Supervisor

**Setup**: Create a staff member without supervisor assignment

```sql
INSERT INTO staff_profiles (user_id, supervisor_user_id)
VALUES (99, NULL);
```

**Test**:
1. Login as this staff member
2. Navigate to request pages

**Expected**:
- [ ] Should only see their own assigned tasks
- [ ] Should NOT see unassigned tasks

### Edge Case 2: Empty Department

**Setup**: MIT department has no staff members

**Test**:
1. Login as MIT chairperson
2. Navigate to request pages

**Expected**:
- [ ] Should ONLY see unassigned requests
- [ ] Should NOT see any assigned requests (no MIT staff exists)

### Edge Case 3: Staff Under a Different Chief

**Setup**: Attempt to route a task to staff supervised by another chief.

```sql
SELECT user_id, supervisor_user_id
FROM staff_profiles
WHERE user_id = 5;
```

**Test**:
1. Sign in as a chief who does not supervise user 5
2. Verify user 5 is not available in the assignment dropdown and direct assignment is rejected

**Expected**:
- Direct task assignment should be rejected because the chief does not supervise that staff member.

---

## Performance Testing

### Test: Large Dataset Performance

**Setup**: Create 1000+ request records with various assignments

**Test**:
1. Login as chairperson
2. Navigate to request pages
3. Apply filters

**Verify**:
- [ ] Pages load within 2 seconds
- [ ] Filtering works correctly
- [ ] No SQL errors or timeouts
- [ ] Pagination works smoothly

**Check Query Performance**:

```sql
EXPLAIN SELECT * FROM id_requests ir
LEFT JOIN task_assignments ta ON ta.request_id = ir.id
WHERE (ta.assigned_to_user_id IS NULL OR ta.assigned_to_user_id IN (5, 12, 18));
```

Expected: Using indexes, no full table scan

---

## Security Testing

### Test 1: URL Manipulation

**Test**: MIT chairperson tries to access MIS staff task directly

1. Login as MIT chairperson
2. Note a task ID assigned to MIS staff (e.g., task ID 50)
3. Try to access: `/staff/ids/edit/50` or similar

**Expected**:
- [ ] Access denied or task not found
- [ ] Cannot view or modify MIS staff task

### Test 2: API Endpoint Testing

**Test**: Try to bypass UI with direct API calls

```bash
# Try to fetch all tasks via API (if API exists)
curl -X GET "http://localhost/staff/api/tasks" \
  -H "Cookie: <mit_chairperson_session>"
```

**Expected**:
- [ ] API also respects RBAC filtering
- [ ] Only returns MIT + unassigned tasks

---

## Regression Testing

Ensure existing functionality still works:

### Test: Admin Full Access

- [ ] Admin can still see all requests
- [ ] Admin can manage all departments
- [ ] Staff Users page still works for admin

### Test: ICT Director Full Access

- [ ] ICT Director sees all requests
- [ ] ICT Director can manage MIT and MIS tasks

### Test: Regular Features

- [ ] Status changes work correctly
- [ ] Filters work on all pages
- [ ] Export functions work
- [ ] Task assignment history preserved
- [ ] Notifications still send

---

## Bug Report Template

If you find issues during testing, use this template:

```
**Bug Title**: [Brief description]

**Severity**: Critical / High / Medium / Low

**User Role**: MIT Chairperson / MIS Chairperson / Staff / Admin

**Steps to Reproduce**:
1. Login as [role]
2. Navigate to [page]
3. Perform action [action]

**Expected Result**:
[What should happen]

**Actual Result**:
[What actually happened]

**Screenshots**:
[Attach screenshots if applicable]

**Database State** (if relevant):
- Department: MIT / MIS
- Staff count: X
- Task assignments: [describe]
```

---

## Sign-Off Checklist

Before marking RBAC implementation as complete:

### MIT Chairperson Testing
- [ ] ID Queue shows correct filtering
- [ ] Replacements show correct filtering
- [ ] Resets show correct filtering
- [ ] Repairs show correct filtering
- [ ] Can assign tasks to MIT staff
- [ ] Cannot see MIS staff tasks

### MIS Chairperson Testing
- [ ] ID Queue shows correct filtering
- [ ] Replacements show correct filtering
- [ ] Resets show correct filtering
- [ ] Repairs show correct filtering
- [ ] Can assign tasks to MIS staff
- [ ] Cannot see MIT staff tasks

### Regular Staff Testing
- [ ] Only sees own assigned tasks
- [ ] Cannot see unassigned tasks
- [ ] Cannot see other staff tasks

### Admin Testing
- [ ] Sees all tasks (no filtering)
- [ ] System-wide access maintained

### Performance
- [ ] Pages load quickly (<2 seconds)
- [ ] No SQL errors in logs
- [ ] Proper indexes in place

### Security
- [ ] Cannot bypass filtering via URL
- [ ] Cannot access other department tasks
- [ ] Audit logs show proper activity

### Regression
- [ ] All existing features work
- [ ] No breaking changes
- [ ] Admin functions preserved

---

## Test Summary Report

After completing all tests, fill out this summary:

```
RBAC Testing Summary
Date: _______________
Tester: _____________

MIT Chairperson Tests: PASS / FAIL
MIS Chairperson Tests: PASS / FAIL
Regular Staff Tests: PASS / FAIL
Admin Tests: PASS / FAIL
Performance Tests: PASS / FAIL
Security Tests: PASS / FAIL
Regression Tests: PASS / FAIL

Total Tests Run: _____
Tests Passed: _____
Tests Failed: _____
Critical Bugs: _____
Non-Critical Bugs: _____

Overall Status: READY FOR PRODUCTION / NEEDS FIXES

Notes:
_________________________________
_________________________________
_________________________________
```

---

## Contact for Issues

If you encounter problems during testing:

1. Check the implementation documentation: `DOC/RBAC_CHAIRPERSON_IMPLEMENTATION.md`
2. Review the SQL setup script: `DOC/RBAC_SETUP_SQL.sql`
3. Check system logs: `writable/logs/log-*.php`
4. Report bugs using the template above

---

**Testing Status**: Ready to Begin  
**Last Updated**: January 2025

