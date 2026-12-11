# SuperStaff Account Setup - Administrator Guide

## What is SuperStaff?

The **SuperStaff** role is a specialized administrative account that combines and enhances the permissions of both MIT Chairperson and MIS Chairperson roles. It was created to provide comprehensive departmental oversight capabilities across the ICT system.

### Key Features
- ✓ Combined MIT and MIS chairperson permissions
- ✓ Additional delete permissions for repairs and staff
- ✓ Task routing capabilities
- ✓ Enhanced notification management
- ✓ No campus restrictions (oversees all campuses)
- ✓ No supervisor requirement (top-level role)

## Quick Setup

### For New Installations

```bash
# 1. Run migrations
php spark migrate

# 2. Create SuperStaff account
php spark db:seed SuperStaffSeeder

# 3. Verify installation
php spark superstaff:verify
```

### For Existing Systems

```bash
# 1. Run the new migration
php spark migrate

# 2. Create or recreate the account
php spark db:seed SuperStaffSeeder

# 3. Update to use the superstaff group (if migrating from dual groups)
php spark superstaff:update-group

# 4. Verify everything is correct
php spark superstaff:verify
```

## Default Credentials

```
Username: superstaff
Email:    superstaff@sksu.edu.ph
Password: <REDACTED_USE_SPARK_RESET_COMMAND>
```

**Note**: This is a simple password suitable for development and testing. For production environments, change it to a strong password.

## Permission Comparison

| Feature | SuperStaff | MIT Chair | MIS Chair |
|---------|-----------|-----------|-----------|
| Repairs (view, update, manage) | ✓ | ✓ | ✓ |
| **Repairs (delete)** | **✓** | ✗ | ✗ |
| Tasks (assign, view, manage) | ✓ | ✓ | ✓ |
| **Tasks (route)** | **✓** | ✗ | ✗ |
| Staff (view, create, update) | ✓ | ✓ | ✓ |
| **Staff (delete)** | **✓** | ✗ | ✗ |
| Audit logs | ✓ | ✓ | ✓ |
| Reports & Export | ✓ | ✓ | ✓ |
| Notifications (view) | ✓ | ✓ | ✓ |
| **Notifications (manage)** | **✓** | ✗ | ✗ |

**Bold items** = Enhanced permissions beyond standard chairpersons

## Technical Details

### Files Created/Modified

#### Configuration
- `app/Config/AuthGroups.php` - Added superstaff role and permissions

#### Database
- `app/Database/Migrations/2027-01-26-000001_AddSuperstaffRole.php` - Migration for role
- `app/Database/Seeds/SuperStaffSeeder.php` - Account creation seeder

#### Commands
- `app/Commands/UpdateSuperstaffGroup.php` - Update group assignment
- `app/Commands/VerifySuperstaff.php` - Verification command

#### Documentation
- `DOC/SUPERSTAFF_ACCOUNT.md` - Complete documentation
- `DOC/SUPERSTAFF_QUICK_REFERENCE.md` - Quick reference guide
- `DOC/SUPERSTAFF_SETUP_README.md` - This file

### Database Structure

```sql
-- User record in 'users' table
id: 20
username: 'superstaff'
active: 1

-- Identity in 'auth_identities' table
user_id: 20
type: 'email_password'
secret: 'superstaff@sksu.edu.ph'

-- Group assignment in 'auth_groups_users' table
user_id: 20
group: 'superstaff'

-- Staff profile in 'staff_profiles' table
user_id: 20
campus_id: NULL (all campuses)
supervisor_user_id: NULL (no supervisor)
```

## Available Commands

### Verification
```bash
php spark superstaff:verify
```
Shows complete account status, permissions, and comparison with other roles.

### Update Group
```bash
php spark superstaff:update-group
```
Updates the account to use the unified `superstaff` group (useful when migrating).

### Recreate Account
```bash
php spark db:seed SuperStaffSeeder
```
Creates or recreates the SuperStaff account with default credentials.

### List All Users
```bash
php spark shield:user list
```
Lists all users in the system.

## Maintenance Tasks

### Monthly Checklist
- [ ] Verify account is still active: `php spark superstaff:verify`
- [ ] Review audit logs for SuperStaff activities
- [ ] Confirm password was changed from default
- [ ] Check for any unauthorized access attempts
- [ ] Verify no suspicious activity in `activity_logs` table

### After System Updates
- [ ] Run migrations: `php spark migrate`
- [ ] Verify account status: `php spark superstaff:verify`
- [ ] Test login with known credentials
- [ ] Confirm all permissions are intact
- [ ] Review any changes to `AuthGroups.php`

## Troubleshooting

### Account Not Found
```bash
# Check if user exists
php spark shield:user list | grep superstaff

# If not found, create it
php spark db:seed SuperStaffSeeder
```

### Wrong Permissions
```bash
# Check current group
php spark superstaff:verify

# Update to correct group
php spark superstaff:update-group
```

### Cannot Login
1. Verify account is active:
   ```bash
   php spark superstaff:verify
   ```

2. Try password: `<REDACTED_USE_SPARK_RESET_COMMAND>`

3. If password was changed and forgotten:
   ```bash
   php spark shield:user password superstaff
   ```

### Need to Reset Everything
```bash
# 1. Remove existing account (SQL)
php spark db:query "UPDATE users SET deleted_at = NOW() WHERE username='superstaff'"

# 2. Recreate
php spark db:seed SuperStaffSeeder

# 3. Verify
php spark superstaff:verify
```

## Security Considerations

### Access Control
- Only provide credentials to authorized department heads
- Store credentials in secure password manager
- Never share via email or unsecured channels
- Use for administrative tasks only, not daily operations

### Password Policy
- Default password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
- For production: minimum 12 characters recommended
- Include uppercase, lowercase, numbers, and symbols
- Change every 90 days (production)
- Never reuse old passwords

### Monitoring
All SuperStaff activities are logged in:
- `activity_logs` table - General system activities
- `task_assignment_history` table - Task assignments
- Standard CodeIgniter logs - `writable/logs/`

### Incident Response
If account is compromised:
1. Immediately deactivate: `UPDATE users SET active=0 WHERE username='superstaff'`
2. Review audit logs: `SELECT * FROM activity_logs WHERE user_id=20`
3. Change password: `php spark shield:user password superstaff`
4. Investigate scope of access
5. Document incident
6. Reactivate only after investigation

## Integration Notes

### With Existing Chairperson Accounts
- SuperStaff does not replace MIT/MIS chairperson accounts
- Use for cross-department tasks and oversight
- Regular chairpersons still have full departmental control
- SuperStaff is for exceptional cases or elevated privileges

### With Staff Management System
- Can create and manage all staff accounts
- Can assign/reassign supervisors
- Can view all task assignments across departments
- Can route tasks between MIT and MIS departments

### With Audit System
- All actions are tracked automatically
- ActivityLogger service logs SuperStaff operations
- Searchable by user_id (20) or username (superstaff)
- Includes timestamps, actions, and affected resources

## Best Practices

### When to Use SuperStaff
✓ Cross-department coordination  
✓ Emergency access when chairpersons unavailable  
✓ System auditing and reporting  
✓ Bulk staff management tasks  
✓ Training and demonstration  

### When NOT to Use SuperStaff
✗ Daily routine tasks  
✗ Single-department tasks (use chairperson accounts)  
✗ ID management (use ICT staff)  
✗ System configuration (use admin/superadmin)  
✗ Personal convenience  

## Support

### Getting Help
1. **Documentation**: Review this guide and related docs
2. **Verification**: Run `php spark superstaff:verify`
3. **Logs**: Check `writable/logs/` for errors
4. **Database**: Query `users`, `auth_groups_users`, `staff_profiles` tables
5. **Contact**: System administrator or ICT Director

### Common Questions

**Q: Can I have multiple SuperStaff accounts?**  
A: Yes, but it's recommended to have only one for security and accountability.

**Q: Can SuperStaff modify its own permissions?**  
A: No, requires another admin/superadmin account.

**Q: What happens if SuperStaff account is deleted?**  
A: It's soft-deleted. Can be restored or recreated using the seeder.

**Q: Does SuperStaff appear in staff assignments?**  
A: No, it has no supervisor and no campus restriction.

**Q: Can SuperStaff access student data?**  
A: Only through repair requests and task assignments, not directly.

## Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2026-11-20 | Initial creation of SuperStaff role |
| | | - Added to AuthGroups configuration |
| | | - Created migration and seeder |
| | | - Built verification commands |
| | | - Complete documentation |

---

**Document Version**: 1.0  
**Last Updated**: 2026-11-20  
**Maintained By**: ICT System Development Team  
**Review Schedule**: Quarterly
