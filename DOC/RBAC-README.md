# RBAC Implementation Guide

## Introduction

This RBAC (Role-Based Access Control) system provides comprehensive authorization management for the ICT system. It offers flexible, permission-based access control with support for hierarchical departments and role-based filtering.

## Features

✅ **Role-Based Authorization** - Assign roles to users for broad access control  
✅ **Permission-Based Authorization** - Fine-grained control with specific permissions  
✅ **Department Management** - Hierarchical department-based access (MIT/MIS)  
✅ **Flexible Filters** - Route-level and controller-level authorization  
✅ **Helper Functions** - Convenient functions for views and controllers  
✅ **Caching** - Performance-optimized permission checking  
✅ **CLI Management** - Command-line tools for role management  
✅ **Comprehensive Documentation** - Full guides and references

## Quick Start

### 1. Check Permission in Controller

```php
public function update($id)
{
    // Simple authorization check
    authorize('repairs.update');
    
    // Your logic here
}
```

### 2. Protect Routes with Filter

```php
$routes->get('repairs', 'RepairsController::index', [
    'filter' => 'permission:repairs.view'
]);
```

### 3. Show/Hide in Views

```php
<?php if (can('repairs.update')): ?>
    <button>Update Repair</button>
<?php endif; ?>
```

## Installation

The RBAC system is already integrated into the project. To ensure it's working:

1. **Load the helper** (automatically loaded in BaseController):
   ```php
   helper('rbac');
   ```

2. **Use filters in routes** (already configured in `Config/Filters.php`)

3. **Run migrations** (if needed):
   ```bash
   php spark migrate
   ```

## Files Overview

### Core Components

```
app/
├── Libraries/
│   └── RbacService.php          # Core RBAC logic
├── Helpers/
│   └── rbac_helper.php          # Helper functions
├── Filters/
│   ├── PermissionFilter.php     # Permission-based filtering
│   ├── RoleFilter.php           # Role-based filtering
│   └── TaskManagerAuthFilter.php # Task management auth
├── Traits/
│   └── HasRbac.php              # Reusable trait for classes
├── Commands/
│   └── RbacManage.php           # CLI management tools
└── Config/
    ├── AuthGroups.php           # Roles & permissions config
    ├── Services.php             # Service registration
    └── Filters.php              # Filter registration
```

### Documentation

```
DOC/
├── RBAC-README.md               # This file
├── RBAC-Documentation.md        # Comprehensive guide
└── RBAC-Quick-Reference.md      # Quick reference
```

## Usage Examples

### Controllers

```php
class MyController extends BaseController
{
    public function index()
    {
        // Method 1: Using authorize (throws if denied)
        $this->authorize('repairs.view');
        
        // Method 2: Using can/cannot
        if ($this->cannot('repairs.view')) {
            return redirect()->back()->with('error', 'Access Denied');
        }
        
        // Method 3: Using helper
        if (cannot('repairs.view')) {
            return redirect()->back()->with('error', 'Access Denied');
        }
        
        // Get auth context
        $context = $this->getAuthContext();
        
        return view('repairs/index', $context);
    }
}
```

### Routes

```php
// Permission-based
$routes->get('repairs', 'RepairsController::index', [
    'filter' => 'permission:repairs.view'
]);

$routes->post('repairs/(:num)', 'RepairsController::update/$1', [
    'filter' => 'permission:repairs.update'
]);

// Role-based
$routes->get('my-staff', 'StaffController::index', [
    'filter' => 'role:ict_director,mit_chairperson,mis_chairperson'
]);

// Using Shield's group filter
$routes->get('settings', 'SettingsController::index', [
    'filter' => 'group:admin,superadmin'
]);
```

### Views

```php
<!-- Permission checks -->
<?php if (can('repairs.update')): ?>
    <button class="btn btn-primary">Update</button>
<?php endif; ?>

<?php if (cannot('repairs.delete')): ?>
    <p class="text-muted">You cannot delete repairs</p>
<?php endif; ?>

<!-- Role checks -->
<?php if (hasRole('ict_director')): ?>
    <div class="admin-panel">Director Panel</div>
<?php endif; ?>

<?php if (isManager()): ?>
    <a href="/staff/my-staff">Manage Staff</a>
<?php endif; ?>

<!-- Full context -->
<?php $auth = getAuthContext(); ?>
<div class="user-info">
    <p>Department: <?= $auth['department'] ?? 'All' ?></p>
    <p>Can Assign Tasks: <?= $auth['can_assign_tasks'] ? 'Yes' : 'No' ?></p>
</div>
```

### Services

```php
use App\Traits\HasRbac;

class MyService
{
    use HasRbac;
    
    public function processTask($taskId, $userId)
    {
        $user = auth()->user();
        
        // Use trait methods
        if (!$this->userCanAssignTasks($user)) {
            return ['error' => 'Unauthorized'];
        }
        
        $department = $this->getUserDepartment($user);
        
        // Your logic
    }
}
```

## CLI Commands

### List all roles
```bash
php spark rbac:manage list-roles
```

### List all permissions
```bash
php spark rbac:manage list-permissions
```

### Show role-permission matrix
```bash
php spark rbac:manage show-matrix
```

### Assign role to user
```bash
php spark rbac:manage assign-role <user_id> <role>
# Example:
php spark rbac:manage assign-role 1 ict_director
```

### Remove role from user
```bash
php spark rbac:manage remove-role <user_id> <role>
```

### Show user's roles and permissions
```bash
php spark rbac:manage user-info <user_id>
```

## Roles & Permissions

### Available Roles

| Role | Access Level | Department |
|------|-------------|------------|
| `superadmin` | All permissions | All |
| `admin` | All permissions | All |
| `ict_director` | All permissions | All |
| `mit_chairperson` | Department management | MIT |
| `mis_chairperson` | Department management | MIS |
| `staff` | Task execution | MIT/MIS |
| `ict` | Operations | - |
| `registrar` | ID management | Campus |
| `cashier` | Payments | Campus |

### Permission Categories

- **IDs**: `ids.manage`, `ids.view`, `ids.create`, `ids.update`, `ids.delete`, `ids.export`
- **Accounts**: `accounts.manage`, `accounts.view`, `accounts.create`, `accounts.update`, `accounts.delete`, `accounts.export`
- **Resets**: `resets.manage`, `resets.view`, `resets.update`, `resets.delete`
- **Repairs**: `repairs.manage`, `repairs.view`, `repairs.update`, `repairs.delete`
- **Tasks**: `tasks.assign`, `tasks.view`, `tasks.route`, `tasks.manage`
- **Staff**: `staff.manage`, `staff.view`, `staff.create`, `staff.update`, `staff.delete`
- **Audit**: `audit.view`, `reports.view`, `reports.export`

See `Config/AuthGroups.php` for the complete permission matrix.

## Department Management

The system supports hierarchical department structure:

- **ICT Director**: Access to all departments
- **MIT Chairperson**: Only MIT department
- **MIS Chairperson**: Only MIS department
- **Staff**: Assigned to specific department

### Department Checking

```php
$user = auth()->user();
$department = getUserDepartment();

if ($department === 'MIT') {
    // MIT-specific logic
}

// Check if can access department
if (rbac()->canAccessDepartment($user, 'MIT')) {
    // Allowed
}

// Check if can assign to staff
if (canAssignToStaff($targetUserId)) {
    // Can assign
}
```

## Best Practices

1. **Use permissions over roles** for flexibility
2. **Protect routes with filters** for security
3. **Double-check in controllers** (defense in depth)
4. **Use specific permissions** (least privilege)
5. **Validate department access** for hierarchical control

## Migration from Old System

If you have existing authorization code:

### Before
```php
if ($user->inGroup('ict_director') || $user->inGroup('admin')) {
    // Allow
}
```

### After
```php
if (can('tasks.assign')) {
    // Allow - more maintainable
}
```

## Testing

Test RBAC in your application:

```php
// In a controller or view
<?php
$context = getAuthContext();
echo '<pre>';
print_r($context);
echo '</pre>';
?>
```

Use CLI to verify user permissions:
```bash
php spark rbac:manage user-info 1
```

## Troubleshooting

### Permission Denied Error

1. Check user has correct role: `php spark rbac:manage user-info <user_id>`
2. Verify permission exists in `Config/AuthGroups.php`
3. Check role has permission in matrix
4. Clear cache: `rbac()->clearCache()`

### Department Access Issues

1. Verify `staff_profiles.department` is set
2. Check `supervisor_user_id` is correct
3. Confirm user has correct role

### Filter Not Working

1. Check filter is registered in `Config/Filters.php`
2. Verify route definition uses correct filter syntax
3. Ensure filter is not being overridden

## Documentation

- **Full Guide**: `DOC/RBAC-Documentation.md`
- **Quick Reference**: `DOC/RBAC-Quick-Reference.md`
- **This README**: `DOC/RBAC-README.md`

## Support

For issues:
1. Check documentation files
2. Review examples in updated controllers
3. Use CLI debug commands
4. Check `Config/AuthGroups.php` configuration

## Future Enhancements

Planned improvements:
- Permission groups
- Dynamic permissions (database-stored)
- API token authentication
- Audit logging for failed authorization
- Permission delegation

---

**Version**: 1.0  
**Last Updated**: January 2027  
**Author**: ICT Development Team
