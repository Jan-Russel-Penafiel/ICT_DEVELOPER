# Permission Fix for MIT/MIS Chairpersons

## Issue
MIT and MIS Chairpersons were getting "Unable to continue - You do not have the necessary permission" errors when trying to access queue pages.

## Root Cause
The route filters were only allowing specific groups (admin, ict, registrar, cashier) to access queue pages. The new chairperson roles (`mit_chairperson`, `mis_chairperson`, `ict_director`) were not included in these filters.

## Solution
Updated route filters in `app/Config/Routes.php` to include chairperson roles for all queue pages.

## Routes Updated

### ✅ Fixed Routes (READ Access)

1. **ID Queue**
   - Route: `GET /staff/ids`
   - Old: `group:admin,ict,registrar`
   - New: `group:admin,ict,registrar,mit_chairperson,mis_chairperson,ict_director`

2. **Hardware Repairs**
   - Route: `GET /staff/repairs`
   - Old: `group:admin,ict`
   - New: `group:admin,ict,mit_chairperson,mis_chairperson,ict_director`

3. **Institutional Accounts**
   - Route: `GET /staff/accounts`
   - Old: `group:admin,ict`
   - New: `group:admin,ict,mit_chairperson,mis_chairperson,ict_director`

4. **Password Reset Tickets**
   - Route: `GET /staff/resets`
   - Old: `group:admin,ict`
   - New: `group:admin,ict,mit_chairperson,mis_chairperson,ict_director`

5. **Lost-ID Replacements**
   - Route: `GET /staff/replacements`
   - Old: `group:admin,ict,cashier`
   - New: `group:admin,ict,cashier,mit_chairperson,mis_chairperson,ict_director`

6. **ID Registration Links**
   - Route: `GET /staff/links`
   - Old: `group:admin`
   - New: `group:admin,mit_chairperson,mis_chairperson,ict_director`

### ⚠️ Write Operations (Unchanged)
The following operations remain restricted to admin/ict roles for data integrity:

- Creating/editing requests
- Deleting requests
- Changing statuses
- Managing registration links

**Rationale:** Chairpersons should be able to VIEW and ASSIGN tasks, but critical operations like editing request details and deletion should remain with technical staff (admin/ict).

## Chairperson Capabilities

### What Chairpersons CAN Do:
✅ View all queue pages  
✅ Click "Assign Task" button  
✅ Assign tasks to their staff members  
✅ View request details  
✅ Manage their staff (My Staff page)  
✅ View notifications  
✅ View assignment history  

### What Chairpersons CANNOT Do:
❌ Edit request details  
❌ Delete requests  
❌ Change request status directly  
❌ Create new requests  
❌ Export data  

## Testing the Fix

### Step 1: Verify User Has Chairperson Role
```php
// Check if user has the role
$user = auth()->user();
$hasMITRole = $user->inGroup('mit_chairperson');
$hasMISRole = $user->inGroup('mis_chairperson');
$hasICTDirectorRole = $user->inGroup('ict_director');
```

### Step 2: Test Access
1. Login as MIT Chairperson
2. Navigate to: `/staff/repairs`
3. Should see the repairs queue with "Assign Task" buttons
4. Navigate to: `/staff/accounts`
5. Should see accounts with "Assign Task" buttons
6. Navigate to: `/staff/my-staff`
7. Should see staff management page

### Step 3: Verify Assignment Works
1. Click "Assign Task" on any queue item
2. Modal should open
3. Staff dropdown should show only staff from your department
4. Assignment should succeed

## Troubleshooting

### Still Getting Permission Error?

**Check 1: Verify Role Assignment**
```sql
SELECT u.username, g.group 
FROM users u
JOIN auth_groups_users agu ON u.id = agu.user_id
JOIN auth_groups g ON g.id = agu.group_id
WHERE u.id = YOUR_USER_ID;
```

**Check 2: Clear Route Cache**
```bash
php spark cache:clear
```

**Check 3: Verify Department Assignment**
```sql
SELECT sp.*, u.username 
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
WHERE sp.user_id = YOUR_USER_ID;
```

### "No staff members available" Error?

**Solution:** Add staff to your department first:
1. Go to `/staff/my-staff`
2. Click "Add Staff Member"
3. Select a user with 'ict' role
4. Assign to your department

### Assignment Fails?

**Check Department Match:**
- MIT Chairperson can only assign to MIT staff
- MIS Chairperson can only assign to MIS staff
- ICT Director can assign to either department

## Additional Notes

### Role Hierarchy
```
admin (full access)
├── ict_director (all departments)
├── mit_chairperson (MIT only)
├── mis_chairperson (MIS only)
├── ict (staff members)
├── registrar (ID queue only)
└── cashier (replacements only)
```

### Permission Matrix

| Page | Admin | ICT Director | MIT Chair | MIS Chair | ICT Staff |
|------|-------|--------------|-----------|-----------|-----------|
| IDs | ✅ Edit | ✅ View | ✅ View | ✅ View | ✅ Edit |
| Repairs | ✅ Edit | ✅ View | ✅ View | ✅ View | ✅ Edit |
| Accounts | ✅ Edit | ✅ View | ✅ View | ✅ View | ✅ Edit |
| Resets | ✅ Edit | ✅ View | ✅ View | ✅ View | ✅ Edit |
| Replacements | ✅ View | ✅ View | ✅ View | ✅ View | ❌ |
| Links | ✅ Manage | ✅ View | ✅ View | ✅ View | ❌ |
| My Staff | ❌ | ✅ Manage | ✅ Manage | ✅ Manage | ❌ |
| Staff Users | ✅ Manage | ❌ | ❌ | ❌ | ❌ |

## Summary

The permission issue has been resolved by updating route filters to include chairperson roles. Chairpersons can now:

1. Access all queue pages (IDs, Repairs, Accounts, Resets, Replacements, Links)
2. View request details
3. Assign tasks to their staff members
4. Manage their department staff via "My Staff" page

The fix maintains data integrity by keeping write operations restricted to technical roles (admin/ict).
