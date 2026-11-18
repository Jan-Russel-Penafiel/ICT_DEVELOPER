# RBAC Quick Reference Guide

## Quick Start

### In Controllers

```php
// Check permission
if (can('repairs.update')) { /* allowed */ }

// Authorize or redirect
authorize('repairs.update');

// Check role
if (hasRole('ict_director')) { /* allowed */ }

// Check any role
if (hasAnyRole(['admin', 'ict_director'])) { /* allowed */ }
```

### In Routes

```php
// Permission filter
$routes->get('repairs', 'RepairsController::index', [
    'filter' => 'permission:repairs.view'
]);

// Role filter
$routes->get('my-staff', 'StaffController::index', [
    'filter' => 'role:ict_director,mit_chairperson'
]);

// Group filter (Shield's built-in)
$routes->get('settings', 'SettingsController::index', [
    'filter' => 'group:admin'
]);
```

### In Views

```php
<!-- Show if has permission -->
<?php if (can('repairs.update')): ?>
    <button>Update</button>
<?php endif; ?>

<!-- Show if has role -->
<?php if (hasRole('ict_director')): ?>
    <div>Director Panel</div>
<?php endif; ?>

<!-- Get full context -->
<?php $auth = getAuthContext(); ?>
<p>Department: <?= $auth['department'] ?></p>
```

## All Helper Functions

### Permission Helpers
- `can($permission)` - Check permission
- `cannot($permission)` - Check lacks permission
- `authorize($permission, $message)` - Throw if no permission

### Role Helpers
- `hasRole($role)` - Check role
- `hasAnyRole($roles)` - Check any role
- `hasAllRoles($roles)` - Check all roles
- `authorizeRole($role, $message)` - Throw if no role

### Resource Helpers
- `canAccess($resourceType)` - Check resource access
- `canPerform($action, $resource)` - Check action on resource

### Context Helpers
- `isManager()` - Is director/chairperson
- `getUserDepartment()` - Get user's department
- `canAssignToStaff($userId)` - Can assign to specific staff
- `getAuthContext()` - Get full authorization context
- `rbac()` - Get RbacService instance

## Roles

| Role | Description |
|------|-------------|
| `superadmin` | All permissions |
| `admin` | All permissions |
| `ict_director` | All permissions, all departments |
| `mit_chairperson` | MIT department management |
| `mis_chairperson` | MIS department management |
| `staff` | Department staff member |
| `ict` | ICT operations staff |
| `registrar` | Campus registrar |
| `cashier` | Campus cashier |

## Common Permissions

| Permission | Description |
|------------|-------------|
| `ids.manage` | Manage ID requests |
| `accounts.manage` | Manage account batches |
| `resets.manage` | Manage password resets |
| `repairs.manage` | Manage hardware repairs |
| `tasks.assign` | Assign tasks to staff |
| `staff.manage` | Manage staff accounts |
| `settings.manage` | Manage system settings |
| `audit.view` | View audit logs |

## Permission Matrix

```
superadmin/admin/ict_director: ALL (*)

ict:
  - ids.*, accounts.*, resets.*, repairs.*

mit_chairperson/mis_chairperson:
  - repairs.*, tasks.*, staff.*, audit.view

staff:
  - repairs.view, tasks.view, tasks.route

registrar:
  - ids.view, ids.update

cashier:
  - ids.view, ids.update
```

## BaseController Methods

```php
class MyController extends BaseController
{
    public function myMethod()
    {
        // Check permission
        $this->authorize('repairs.update');
        
        // Check role
        $this->authorizeRole(['admin', 'ict_director']);
        
        // Get user
        $user = $this->user();
        
        // Check if logged in
        if ($this->isLoggedIn()) { }
        
        // Check permission
        if ($this->can('repairs.update')) { }
        
        // Get auth context
        $context = $this->getAuthContext();
    }
}
```

## RbacService Methods

```php
$rbac = service('rbac');
$user = auth()->user();

// Permission checks
$rbac->hasPermission($user, 'repairs.update');
$rbac->hasAnyPermission($user, ['repairs.update', 'repairs.manage']);
$rbac->hasAllPermissions($user, ['repairs.view', 'repairs.update']);

// Role checks
$rbac->hasRole($user, 'ict_director');
$rbac->hasAnyRole($user, ['ict_director', 'admin']);
$rbac->hasAllRoles($user, ['staff', 'mit']);

// Resource checks
$rbac->canAccessResource($user, 'repairs');
$rbac->canPerformAction($user, 'update', 'repairs');

// Special checks
$rbac->isManager($user);
$rbac->isStaffMember($user);
$rbac->canAssignTasks($user);
$rbac->canManageStaff($user);

// Department checks
$rbac->getUserDepartment($user);
$rbac->canAccessDepartment($user, 'MIT');
$rbac->canAssignToStaff($user, $targetUserId);

// Get info
$rbac->getUserPermissions($user);
$rbac->getUserRoles($user);
$rbac->getAccessibleRequestTypes($user);
$rbac->getAuthContext($user);

// Cache management
$rbac->clearCache();
```

## Common Patterns

### Controller Authorization

```php
public function update($id)
{
    // Simple authorization
    authorize('repairs.update');
    
    // With custom message
    authorize('repairs.update', 'You cannot update repairs');
    
    // Multiple checks
    if (cannot('repairs.update') && !hasRole('admin')) {
        return redirect()->back()->with('error', 'Access Denied');
    }
}
```

### Department-Specific Logic

```php
public function index()
{
    $user = auth()->user();
    $department = getUserDepartment();
    
    if ($department) {
        // Filter by department
        $data = $this->model->where('department', $department)->findAll();
    } else {
        // Show all (for directors/admins)
        $data = $this->model->findAll();
    }
}
```

### Task Assignment Authorization

```php
public function assign()
{
    authorize('tasks.assign');
    
    $targetStaffId = $this->request->getPost('staff_id');
    
    if (!canAssignToStaff($targetStaffId)) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Cannot assign to this staff member'
        ]);
    }
    
    // Proceed with assignment
}
```

### View Context

```php
<?php $auth = getAuthContext(); ?>

<nav>
    <?php if ($auth['can_assign_tasks']): ?>
        <a href="/staff/tasks">Assign Tasks</a>
    <?php endif; ?>
    
    <?php if ($auth['can_manage_staff']): ?>
        <a href="/staff/my-staff">My Staff</a>
    <?php endif; ?>
    
    <?php if ($auth['can_view_audit']): ?>
        <a href="/staff/audit">Audit Logs</a>
    <?php endif; ?>
</nav>

<div class="user-badge">
    <?php if ($auth['is_manager']): ?>
        <span class="badge badge-manager">Manager</span>
    <?php endif; ?>
    
    <?php if ($auth['department']): ?>
        <span class="badge badge-dept"><?= $auth['department'] ?></span>
    <?php endif; ?>
</div>
```

## Debugging

```php
// In controller or view
<?php
$context = getAuthContext();
echo '<pre>';
print_r($context);
echo '</pre>';
?>

// Check specific permission
<?php var_dump(can('repairs.update')); ?>

// Get all permissions
<?php
$permissions = rbac()->getUserPermissions(auth()->user());
print_r($permissions);
?>
```

## Best Practices

1. **Use permissions over roles** when possible
   ```php
   // Good
   if (can('repairs.update')) { }
   
   // Less flexible
   if (hasRole('admin')) { }
   ```

2. **Protect routes with filters**
   ```php
   $routes->post('repairs/(:num)', 'RepairsController::update/$1', [
       'filter' => 'permission:repairs.update'
   ]);
   ```

3. **Double-check in controllers**
   ```php
   public function update($id)
   {
       // Even with route filter, check again
       authorize('repairs.update');
   }
   ```

4. **Use specific permissions**
   ```php
   // Specific
   can('repairs.delete')
   
   // Too broad
   can('repairs.manage')
   ```

5. **Validate department access**
   ```php
   if (!canAssignToStaff($targetId)) {
       // Deny
   }
   ```
