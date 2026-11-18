# RBAC Quick Reference Card

## What Changed?

Chairpersons (MIT & MIS) now see:
- ✅ Unassigned requests
- ✅ Requests assigned to their department staff
- ❌ Requests assigned to other departments

## Who Sees What?

| Role | View Access |
|------|-------------|
| **MIT Chairperson** | Unassigned + MIT staff tasks |
| **MIS Chairperson** | Unassigned + MIS staff tasks |
| **ICT Director** | All tasks (no filtering) |
| **Admin** | All tasks (no filtering) |
| **ICT Staff** | Only their own tasks |

## Modified Files (10 files)

### Core Logic
1. `app/Helpers/staff_helper.php` - Added helper functions

### Data Layer (Models)
2. `app/Models/IdRequestModel.php`
3. `app/Models/RepairRequestModel.php`
4. `app/Models/ResetRequestModel.php`

### Controllers
5. `app/Controllers/Staff/IdController.php`
6. `app/Controllers/Staff/RepairsController.php`
7. `app/Controllers/Staff/AccountsController.php`

### Services
8. `app/Services/IdManagementService.php`
9. `app/Services/RepairRequestService.php`
10. `app/Services/ResetTicketService.php`

## Affected Pages (4 pages)

1. **ID Queue** (`/staff/ids`)
2. **Lost-ID Replacements** (`/staff/replacements`)
3. **Password Reset Tickets** (`/staff/resets`)
4. **ICT Service Requests** (`/staff/repairs`)

## Key Functions

### `staff_get_department_staff_ids()`
Returns array of staff user IDs in chairperson's department
- MIT Chairperson → `[5, 12, 18, 23]` (MIT staff IDs)
- MIS Chairperson → `[7, 9, 15, 20]` (MIS staff IDs)
- Others → `null`

### `is_chairperson()`
Returns `true` if user is MIT or MIS chairperson

## Database Query

**Chairpersons see:**
```sql
WHERE assigned_to_user_id IS NULL 
   OR assigned_to_user_id IN (5, 12, 18)  -- Department staff
```

**Staff see:**
```sql
WHERE assigned_to_user_id = 5  -- Only their ID
```

**Admins see:**
```sql
-- No filtering
```

## Setup Required

### 1. Assign Staff to Departments

```sql
UPDATE staff_profiles 
SET department = 'MIT' 
WHERE user_id IN (5, 12, 18, 23);

UPDATE staff_profiles 
SET department = 'MIS' 
WHERE user_id IN (7, 9, 15, 20);
```

### 2. Verify Chairperson Groups

```sql
SELECT u.username, agu.group 
FROM users u
JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE agu.group IN ('mit_chairperson', 'mis_chairperson');
```

### 3. Check Setup

```sql
-- See staff by department
SELECT u.username, sp.department 
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
WHERE sp.department IN ('MIT', 'MIS')
ORDER BY sp.department;
```

## Testing Quick Check

### As MIT Chairperson:
```
✅ See unassigned tasks
✅ See MIT staff tasks
❌ Don't see MIS staff tasks
```

### As MIS Chairperson:
```
✅ See unassigned tasks
✅ See MIS staff tasks
❌ Don't see MIT staff tasks
```

### As Regular Staff:
```
✅ See only my tasks
❌ Don't see unassigned
❌ Don't see others' tasks
```

## Troubleshooting

### Chairperson sees no tasks
**Check:**
1. Department assigned in `staff_profiles`?
2. Staff exist in that department?
3. Chairperson in correct group?

```sql
SELECT * FROM staff_profiles WHERE user_id = <chairperson_id>;
SELECT * FROM auth_groups_users WHERE user_id = <chairperson_id>;
```

### Chairperson sees wrong department
**Check:**
```sql
SELECT sp.*, u.username 
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
WHERE sp.department = 'MIT';
```

### Staff sees unassigned tasks
**Problem:** Staff might be in chairperson group  
**Check:**
```sql
SELECT group FROM auth_groups_users WHERE user_id = <staff_id>;
```

## Documentation

📄 **Full Documentation**: `DOC/RBAC_CHAIRPERSON_IMPLEMENTATION.md`  
📄 **Testing Guide**: `DOC/RBAC_TESTING_GUIDE.md`  
📄 **Setup SQL**: `DOC/RBAC_SETUP_SQL.sql`  
📄 **Summary**: `DOC/RBAC_IMPLEMENTATION_SUMMARY.md`

## Status

✅ **Implementation**: Complete  
✅ **Syntax Check**: Passed  
✅ **Documentation**: Complete  
⏳ **Testing**: Pending  
⏳ **Production**: Not deployed

## Implementation Flow

```
User Login
    ↓
Check Role
    ↓
┌─────────────────┬─────────────────┬────────────────┐
│   Chairperson   │      Staff      │  Admin/Director│
├─────────────────┼─────────────────┼────────────────┤
│ Get dept staff  │ Get own ID      │ No filter      │
│ IDs: [5,12,18]  │ Filter: ID=5    │ See all        │
├─────────────────┼─────────────────┼────────────────┤
│ Show:           │ Show:           │ Show:          │
│ - Unassigned    │ - My tasks only │ - Everything   │
│ - Dept tasks    │                 │                │
└─────────────────┴─────────────────┴────────────────┘
```

## Quick Commands

### Verify Installation
```bash
php -l app/Helpers/staff_helper.php
php -l app/Models/IdRequestModel.php
php -l app/Controllers/Staff/IdController.php
```

### Check Database
```sql
-- Staff by department
SELECT department, COUNT(*) FROM staff_profiles GROUP BY department;

-- Unassigned tasks
SELECT COUNT(*) FROM id_requests ir
LEFT JOIN task_assignments ta ON ta.request_id = ir.id
WHERE ta.assigned_to_user_id IS NULL;
```

### Enable Debug (if needed)
```php
// In controller, temporarily add:
log_message('debug', 'Department Staff IDs: ' . json_encode($departmentStaffIds));
```

## Benefits at a Glance

| Benefit | Description |
|---------|-------------|
| 👁️ **Better Oversight** | Chairpersons see team work |
| 🎯 **Focused View** | Only relevant department tasks |
| 📊 **Workload Mgmt** | Monitor staff assignments |
| 🔒 **Security** | Department separation |
| ⚡ **Efficient** | Quick task assignment |
| 📈 **Scalable** | Easy to add departments |

## Next Steps

1. ✅ Code complete
2. ⏳ Run SQL setup script
3. ⏳ Assign staff to departments
4. ⏳ Test as chairpersons
5. ⏳ User acceptance testing
6. ⏳ Deploy to production

---

**Version**: 1.0  
**Date**: January 2025  
**Status**: Ready for Testing
