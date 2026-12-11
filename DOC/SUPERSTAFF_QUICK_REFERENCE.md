# SuperStaff Account - Quick Reference

## Login Credentials

```
Username: superstaff
Email:    superstaff@sksu.edu.ph
Password: <REDACTED_USE_SPARK_RESET_COMMAND>  (⚠️ Simple password - for development/testing)
```

## Quick Commands

### Verify Account Status
```bash
php spark list users
# or access via browser
http://localhost/ict/check_user_groups.php
```

### Recreate Account
```bash
php spark db:seed SuperStaffSeeder
php spark superstaff:update-group
```

### Update Group Assignment
```bash
php spark superstaff:update-group
```

### Check Migrations
```bash
php spark migrate:status
```

## Key Permissions Summary

| Category | What SuperStaff Can Do |
|----------|----------------------|
| **Repairs** | View, manage, update, and delete hardware repair requests |
| **Tasks** | Assign, view, manage, and route tasks to staff |
| **Staff** | Create, view, update, and delete staff accounts |
| **Reports** | View and export all system reports |
| **Audit** | Access full audit log history |
| **Notifications** | View and manage system notifications |

## What SuperStaff CANNOT Do

❌ Modify system settings  
❌ Manage ID requests (use ICT staff role)  
❌ Create account batches (use ICT staff role)  
❌ Change own access level (needs another admin)  
❌ Access password reset queue directly  

## Common Tasks

### Assign a Repair to Staff
1. Navigate to Repairs section
2. Select repair request
3. Click "Assign"
4. Choose MIT or MIS staff member
5. Add notes if needed
6. Confirm assignment

### Create a Staff Account
1. Go to Staff Management
2. Click "Create Staff Account"
3. Fill in required fields:
   - Username
   - Email (@sksu.edu.ph)
   - Password (strong)
   - Role (staff/chairperson)
   - Supervisor (if applicable)
4. Submit

### View Audit Logs
1. Navigate to Reports
2. Select "Audit Logs"
3. Filter by:
   - Date range
   - User
   - Action type
4. Export if needed

## Security Checklist

- [ ] Password is set to `<REDACTED_USE_SPARK_RESET_COMMAND>` (development default)
- [ ] For production: Change to a strong password (12+ chars, mixed case, numbers, symbols)
- [ ] Account credentials are stored securely
- [ ] Only authorized personnel have access
- [ ] Audit logs reviewed monthly

## Emergency Contacts

If account is compromised or issues arise:
1. Contact ICT Director immediately
2. Disable account via superadmin
3. Review audit logs
4. Reset password
5. Document incident

## File Locations

```
Config:     app/Config/AuthGroups.php
Migration:  app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php
Seeder:     app/Database/Seeds/SuperStaffSeeder.php
Command:    app/Commands/UpdateSuperstaffGroup.php
Docs:       DOC/SUPERSTAFF_ACCOUNT.md (full documentation)
```

## Database Tables

```sql
-- Check user details
SELECT * FROM users WHERE username = 'superstaff';

-- Check groups
SELECT * FROM auth_groups_users WHERE user_id = (SELECT id FROM users WHERE username = 'superstaff');

-- Check staff profile
SELECT * FROM staff_profiles WHERE user_id = (SELECT id FROM users WHERE username = 'superstaff');
```

## Troubleshooting Quick Fixes

### Can't Login
```bash
# Verify account exists and is active
php spark db:query "SELECT id, username, active FROM users WHERE username='superstaff'"

# Reset password manually if needed
php spark shield:user changeemail superstaff superstaff@sksu.edu.ph
```

### Wrong Permissions
```bash
# Re-apply superstaff group
php spark superstaff:update-group
```

### Account Missing
```bash
# Recreate from scratch
php spark db:seed SuperStaffSeeder
php spark superstaff:update-group
```

---

**Quick Tip**: Bookmark this page for rapid reference during operations.
