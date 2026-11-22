# CSRF Error Fix Summary

## Problem
The application was experiencing a CodeIgniter Security Exception #403: "The action you requested is not allowed" error on the login page and potentially other POST requests.

## Root Cause
The CSRF (Cross-Site Request Forgery) errors were caused by:
1. Rapid session regeneration causing token mismatches
2. CodeIgniter Shield requires `'session'` based CSRF protection (not `'cookie'`)
3. Session ID regeneration happening too frequently (every 300 seconds)

## Solution Applied

### 1. Kept CSRF Protection as Session-Based
**File:** `app/Config/Security.php`

CSRF protection MUST remain as `'session'`:
```php
public string $csrfProtection = 'session';
```

**Why:** CodeIgniter Shield requires session-based CSRF for security. Cookie-based CSRF can be vulnerable to same-site attacks. Shield will throw an exception if set to 'cookie'.

### 2. Adjusted Session Regeneration Timing
**File:** `app/Config/Session.php`

Increased session regeneration interval from 300 to 600 seconds:
```php
public int $timeToUpdate = 600;
```

**Why:** Frequent session regeneration can cause CSRF token mismatches, especially when users take time to fill out forms or have the login page open for a while.

## Other Configuration Details

### Current Security Settings (CORRECT)
- **CSRF Protection:** `'session'` (required by Shield)
- **CSRF Token Name:** `csrf_test_name`
- **CSRF Cookie Name:** `csrf_cookie_name` (used as fallback)
- **Token Randomize:** `false` (prevents token mismatch)
- **Regenerate:** `false` (prevents token refresh on each request)
- **Expires:** `7200` seconds (2 hours)
- **Redirect:** Enabled in production only

### Session Settings
- **Session Driver:** `FileHandler`
- **Session Expiration:** `7200` seconds (2 hours)
- **Time to Update:** `600` seconds (10 minutes - increased from 5 minutes)
- **Regenerate Destroy:** `false`

### CSRF Filter Exceptions
The following routes are exempted from CSRF protection:
- `staff/my-staff/add`
- `staff/my-staff/create-account`
- `staff/my-staff/*/remove`
- `staff/my-task/route`

## Testing
After applying these changes:
1. **Clear cache and sessions:**
   ```powershell
   Remove-Item .\writable\cache\* -Recurse -Force
   Remove-Item .\writable\session\ci_session* -Force
   ```
2. **Clear browser cache and cookies** for localhost
3. **Restart your development server** if running
4. **Try logging in again** - navigate to a fresh login page
5. Test all forms that were previously showing CSRF errors

## Additional Recommendations

### If Issues Persist:

1. **Check Browser Developer Tools:**
   - Open DevTools (F12)
   - Go to Application/Storage tab
   - Check if session cookie `ci_session` is being set
   - Check the Console tab for JavaScript errors

2. **Verify Session Directory Permissions:**
   ```powershell
   icacls .\writable\session
   ```
   Ensure the web server has write permissions

3. **Check Session Files:**
   ```powershell
   Get-ChildItem .\writable\session
   ```
   New session files should be created when you visit the login page

4. **Enable CSRF Debugging (Temporary):**
   In `.env` file:
   ```
   CI_ENVIRONMENT = development
   ```
   
5. **For AJAX Requests:**
   Include CSRF token in headers or body:
   ```javascript
   // Get token from the page
   const csrfToken = document.querySelector('input[name="csrf_test_name"]').value;
   
   // Include in fetch request
   fetch(url, {
       method: 'POST',
       headers: {
           'Content-Type': 'application/json'
       },
       body: JSON.stringify({
           csrf_test_name: csrfToken,
           ...data
       })
   });
   ```

### Common Causes of Persistent CSRF Errors:

1. **Browser cached the old form** - Hard refresh (Ctrl+Shift+R) or clear cache
2. **Session isn't starting** - Check session directory permissions
3. **Multiple tabs/windows** - Close all browser windows and restart
4. **Antivirus or firewall** - May block session cookies
5. **Browser extensions** - Try in incognito/private mode
6. **Session save path issue** - Verify `writable/session` exists and is writable

## References
- [CodeIgniter 4 CSRF Protection Documentation](https://codeigniter.com/user_guide/libraries/security.html)
- [CodeIgniter 4 Security Class](https://codeigniter.com/user_guide/libraries/security.html)
