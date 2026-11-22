# How to Add User to Superuser Group

## Problem
Getting "You do not have the necessary permission" when accessing email diagnostics.

## Solution
Add your user account to one of these groups:
- `superuser`
- `superadmin` 
- `ict_director`

---

## Method 1: Check Your Current Groups (Web)

1. **Open browser and navigate to:**
   ```
   http://localhost/ict/check_user_groups.php
   ```

2. **Find your username** in the table

3. **Check the "Groups" column** - see what groups you have

4. **If you have no groups or missing required group**, proceed to Method 2

---

## Method 2: Add User to Group (SQL)

### Step 1: Find Your User ID

**Option A: From check_user_groups.php**
- Look at the "ID" column next to your username

**Option B: SQL Query**
```sql
SELECT id, username FROM users;
```

### Step 2: Add to Superuser Group

Open **phpMyAdmin** or your database tool and run:

```sql
-- Replace USER_ID with your actual user ID (e.g., 1, 2, 3)
INSERT INTO auth_groups_users (user_id, `group`, created_at)
VALUES (USER_ID, 'superuser', NOW());
```

**Example:** If your user ID is `5`:
```sql
INSERT INTO auth_groups_users (user_id, `group`, created_at)
VALUES (5, 'superuser', NOW());
```

### Step 3: Verify

1. Refresh: `http://localhost/ict/check_user_groups.php`
2. Your user should now show `superuser` in the Groups column
3. Log out and log back in
4. Try accessing: `http://localhost/ict/public/staff/email-diagnostics`

---

## Method 3: SQL Script (Multiple Users)

If you need to add multiple users:

```sql
-- Add user ID 1 to superuser
INSERT INTO auth_groups_users (user_id, `group`, created_at)
VALUES (1, 'superuser', NOW());

-- Add user ID 2 to superadmin
INSERT INTO auth_groups_users (user_id, `group`, created_at)
VALUES (2, 'superadmin', NOW());

-- Add user ID 3 to ict_director
INSERT INTO auth_groups_users (user_id, `group`, created_at)
VALUES (3, 'ict_director', NOW());
```

---

## Method 4: Check Available Groups

To see all available groups in your system:

```sql
SELECT * FROM auth_groups;
```

Common groups:
- `superuser` - Full system access
- `superadmin` - Administrative access
- `ict_director` - ICT Director role
- `ict_staff` - Regular ICT staff
- `user` - Basic user

---

## Troubleshooting

### "Duplicate entry" error
This means the user is already in that group. Check with:
```sql
SELECT * FROM auth_groups_users WHERE user_id = YOUR_USER_ID;
```

### Still getting permission error after adding
1. **Log out completely** from the application
2. **Close browser** (clear session)
3. **Log back in**
4. **Try again**

### Don't know your user ID
Run this to see all users:
```sql
SELECT u.id, u.username, u.active,
       (SELECT email FROM auth_identities WHERE user_id = u.id LIMIT 1) as email
FROM users u
ORDER BY u.id;
```

---

## Quick Reference

### Check if user is in group:
```sql
SELECT u.username, g.group 
FROM users u
JOIN auth_groups_users gu ON u.id = gu.user_id
JOIN auth_groups g ON gu.group = g.group
WHERE u.id = YOUR_USER_ID;
```

### Remove user from group:
```sql
DELETE FROM auth_groups_users 
WHERE user_id = YOUR_USER_ID 
  AND `group` = 'superuser';
```

### Add user to multiple groups:
```sql
INSERT INTO auth_groups_users (user_id, `group`, created_at) VALUES
(YOUR_USER_ID, 'superuser', NOW()),
(YOUR_USER_ID, 'ict_director', NOW());
```

---

## After Getting Access

Once you have the required permissions:

1. ✅ Access email diagnostics: `http://localhost/ict/public/staff/email-diagnostics`
2. ✅ Configure email with App Password
3. ✅ Run tests
4. ✅ Send test notifications

---

**Need Help?**
- Check: `DOC/EMAIL_QUICK_FIX_GUIDE.md`
- Full docs: `DOC/EMAIL_NOTIFICATION_FIXES_2024.md`
