# SuperStaff Account - Post-Creation Checklist

## ⚠️ IMMEDIATE ACTIONS (Do these first!)

### 1. Change Default Password
- [ ] Login to system at: `http://localhost/ict/login`
- [ ] Username: `superstaff`
- [ ] Password: `<REDACTED_USE_SPARK_RESET_COMMAND>`
- [ ] Navigate to profile/settings
- [ ] **Optional**: Change to a stronger password for production
- [ ] Save new password in secure password manager (if changed)
- [ ] Test logout and login with password

### 2. Verify Account Access
- [ ] Login successful with new password
- [ ] Dashboard loads correctly
- [ ] Navigation menu shows appropriate options
- [ ] No error messages or warnings

### 3. Test Key Permissions

#### Repairs Management
- [ ] Can view repairs list
- [ ] Can update repair status
- [ ] Can assign repair to staff
- [ ] Can delete repair (enhanced permission)

#### Task Management
- [ ] Can view all tasks
- [ ] Can assign tasks to MIT staff
- [ ] Can assign tasks to MIS staff
- [ ] Can route tasks between staff (enhanced permission)

#### Staff Management
- [ ] Can view staff accounts list
- [ ] Can create new staff account
- [ ] Can edit existing staff account
- [ ] Can archive/delete staff account (enhanced permission)

#### Reports & Audit
- [ ] Can access reports section
- [ ] Can view audit logs
- [ ] Can export reports
- [ ] Can filter by date/user

#### Notifications
- [ ] Can view notifications
- [ ] Can manage notification settings (enhanced permission)

## SECURITY SETUP

### Password Management
- [ ] Password changed from default
- [ ] Password meets complexity requirements (8+ chars, mixed case, numbers, symbols)
- [ ] Password stored in secure password manager
- [ ] Password shared only through secure channels
- [ ] Password rotation schedule set (90 days recommended)

### Access Control
- [ ] Identified authorized users for this account
- [ ] Documented who has access
- [ ] Established approval process for access requests
- [ ] Set up access review schedule (quarterly)

### Monitoring Setup
- [ ] Verified audit logging is enabled
- [ ] Set up monthly audit log review
- [ ] Configured alerts for suspicious activity (if available)
- [ ] Documented incident response procedure

## DOCUMENTATION REVIEW

### Read Key Documents
- [ ] Read `DOC/SUPERSTAFF_ACCOUNT.md` (full documentation)
- [ ] Reviewed `DOC/SUPERSTAFF_QUICK_REFERENCE.md` (quick reference)
- [ ] Understood `DOC/SUPERSTAFF_SETUP_README.md` (admin guide)
- [ ] Checked `DOC/SUPERSTAFF_CREATION_SUMMARY.md` (creation details)

### Bookmark Important Pages
- [ ] Bookmarked system login page
- [ ] Bookmarked documentation location
- [ ] Saved commands reference
- [ ] Noted support contact information

## TEAM COMMUNICATION

### Inform Stakeholders
- [ ] Notified ICT Director of new account
- [ ] Informed MIT Chairperson
- [ ] Informed MIS Chairperson
- [ ] Updated team documentation

### Training
- [ ] Scheduled training session for authorized users
- [ ] Prepared demo of key features
- [ ] Documented common use cases
- [ ] Created FAQ for team

## TECHNICAL VERIFICATION

### System Health
- [ ] Run: `php spark superstaff:verify`
- [ ] Confirm all 18 permissions are active
- [ ] Verify no error messages
- [ ] Check database connection is stable

### Database Checks
```sql
-- Run these queries to verify
- [ ] SELECT * FROM users WHERE username='superstaff';
- [ ] SELECT * FROM auth_groups_users WHERE user_id=20;
- [ ] SELECT * FROM staff_profiles WHERE user_id=20;
- [ ] SELECT * FROM auth_identities WHERE user_id=20;
```

### File Integrity
- [ ] `app/Config/AuthGroups.php` contains superstaff definition
- [ ] Migration file present: `2027-01-26-000001_AddSuperstaffRole.php`
- [ ] Seeder file present: `SuperStaffSeeder.php`
- [ ] Commands working: `php spark list | grep superstaff`

## OPERATIONAL READINESS

### Usage Guidelines
- [ ] Established when to use SuperStaff vs chairperson accounts
- [ ] Documented approved use cases
- [ ] Created workflow for cross-department tasks
- [ ] Set up escalation procedure

### Backup Procedures
- [ ] Documented how to recreate account if needed
- [ ] Saved seeder command: `php spark db:seed SuperStaffSeeder`
- [ ] Noted update command: `php spark superstaff:update-group`
- [ ] Tested recreation process (optional but recommended)

### Maintenance Schedule
- [ ] Monthly: Review audit logs
- [ ] Quarterly: Verify account still needed
- [ ] 90 Days: Change password
- [ ] Annually: Full security audit

## COMPLIANCE & POLICY

### Organizational Policies
- [ ] Account creation approved by appropriate authority
- [ ] Documented in IT asset management system
- [ ] Added to access control matrix
- [ ] Included in security policy documentation

### Audit Trail
- [ ] Creation timestamp documented: 2026-11-20
- [ ] Creator identified: System Administrator
- [ ] Purpose documented: Cross-department oversight
- [ ] Approval evidence filed

## POST-DEPLOYMENT

### Week 1 Tasks
- [ ] Day 1: Change password, test access
- [ ] Day 2: Train primary users
- [ ] Day 3: Monitor for any issues
- [ ] Day 7: Review first week's audit logs

### Month 1 Tasks
- [ ] Week 2: Verify all permissions working
- [ ] Week 3: Gather user feedback
- [ ] Week 4: Review and optimize workflows
- [ ] End of Month: First formal audit log review

### Ongoing
- [ ] Continue monthly audit reviews
- [ ] Update documentation as needed
- [ ] Train new authorized users
- [ ] Monitor for security issues

## EMERGENCY PROCEDURES

### If Account Compromised
- [ ] Know how to immediately deactivate
  ```sql
  UPDATE users SET active=0 WHERE username='superstaff';
  ```
- [ ] Have incident response contact ready
- [ ] Know where audit logs are located
- [ ] Have account recreation procedure ready

### If Account Locked
- [ ] Know who can reset password
- [ ] Have admin/superadmin contact ready
- [ ] Alternative access method documented

### If Permissions Wrong
- [ ] Command ready: `php spark superstaff:update-group`
- [ ] Verification command: `php spark superstaff:verify`
- [ ] Know how to check `AuthGroups.php`

## FINAL SIGN-OFF

### Completed By
- [ ] Name: ____________________
- [ ] Date: ____________________
- [ ] Role: ____________________
- [ ] Signature: ____________________

### Verified By
- [ ] Name: ____________________
- [ ] Date: ____________________
- [ ] Role: ____________________
- [ ] Signature: ____________________

### Approved By
- [ ] Name: ____________________
- [ ] Date: ____________________
- [ ] Role: ____________________
- [ ] Signature: ____________________

## ADDITIONAL NOTES

```
Space for any additional notes, observations, or special considerations:

_____________________________________________________________________

_____________________________________________________________________

_____________________________________________________________________

_____________________________________________________________________

_____________________________________________________________________
```

## SUPPORT CONTACTS

| Role | Contact | Notes |
|------|---------|-------|
| ICT Director | | First point of contact |
| System Administrator | | Technical issues |
| MIT Chairperson | | Department coordination |
| MIS Chairperson | | Department coordination |
| Security Officer | | Security incidents |

## REFERENCE COMMANDS

```bash
# Verify account status
php spark superstaff:verify

# Update group assignment
php spark superstaff:update-group

# Recreate account
php spark db:seed SuperStaffSeeder

# List all commands
php spark list | grep superstaff

# Check migrations
php spark migrate:status

# View logs
tail -f writable/logs/log-$(date +%Y-%m-%d).log
```

---

**Checklist Version**: 1.0  
**Created**: 2026-11-20  
**Last Updated**: 2026-11-20  
**Next Review**: 2027-02-20

## STATUS: ⚠️ PENDING COMPLETION

**Critical Items Remaining:**
- [ ] Change default password
- [ ] Test all key permissions
- [ ] Complete security setup
- [ ] Inform stakeholders

**Once all items are checked, this account is ready for production use.**
