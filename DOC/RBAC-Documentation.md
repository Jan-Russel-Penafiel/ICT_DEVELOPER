# RBAC (Role-Based Access Control) Documentation

## Overview

The RBAC system provides a comprehensive, flexible authorization framework for the ICT system. It implements role-based and permission-based access control with hierarchical department management.

## Architecture

### Components

1. **RbacService** (`app/Libraries/RbacService.php`)
   - Core authorization logic
   - Permission and role checking
   - Department-based access control
   - Caching for performance

2. **RBAC Helper** (`app/Helpers/rbac_helper.php`)
   - Convenient helper functions
   - Global access to RBAC features
   - View-friendly authorization checks

3. **Filters**
   - `PermissionFilter` - Permission-based route filtering
   - `RoleFilter` - Role-based route filtering
   - `TaskManagerAuthFilter` - Task management authorization

4. **Traits**
   - `HasRbac` - Reusable RBAC methods for any class

5. **Configuration**
   - `AuthGroups.php` - Roles, permissions, and permission matrix

## Roles Hierarchy

```
superadmin (all permissions)
├── admin (all permissions)
├── ict_director (all permissions)
├── mit_chairperson (department: MIT)
│   └── staff (department: MIT)
├── mis_chairperson (department: MIS)
│   └── staff (department: MIS)
└── ict (ICT operations staff)
```

### Role Definitions

| Role | Description | Department | Key Permissions |
|------|-------------|------------|-----------------|
| `superadmin` | Super Administrator | - | All permissions (*) |
| `admin` | Administrator | - | All permissions (*) |
| `ict_director` | ICT Director | All | All permissions, cross-department access |
| `mit_chairperson` | MIT Chairperson | MIT | Task assignment, staff management (MIT only) |
| `mis_chairperson` | MIS Chairperson | MIS | Task assignment, staff management (MIS only) |
| `staff` | Department Staff | MIT/MIS | Task viewing and routing |
| `ict` | ICT Staff | - | ID, accounts, resets, repairs management |
| `registrar` | Registrar | Campus | ID request management |
| `cashier` | Cashier | Campus | Replacement payments |

## Permission System

### Permission Categories

#### ID Management
- `ids.manage` - Full ID request management
- `ids.view` - View ID requests
- `ids.create` - Create ID requests
- `ids.update` - Update ID requests
- `ids.delete` - Delete ID requests
- `ids.export` - Export ID requests

#### Account Management
- `accounts.manage` - Full account batch management
- `accounts.view` - View account batches
- `accounts.create` - Create account batches
- `accounts.update` - Update account batches
- `accounts.delete` - Delete account batches
- `accounts.export` - Export account batches

#### Password Resets
- `resets.manage` - Full reset management
- `resets.view` - View resets
- `resets.update` - Update resets
- `resets.delete` - Delete resets

#### Hardware Repairs
- `repairs.manage` - Full repair management
- `repairs.view` - View repairs
- `repairs.update` - Update repairs
- `repairs.delete` - Delete repairs

#### Task Management
- `tasks.assign` - Assign tasks to staff
- `tasks.view` - View assigned tasks
- `tasks.route` - Route tasks to other staff
- `tasks.manage` - Full task management

#### Staff Management
- `staff.manage` - Full staff management
- `staff.view` - View staff
- `staff.create` - Create staff accounts
- `staff.update` - Update staff accounts
- `staff.delete` - Delete staff accounts

#### Audit & Reporting
- `audit.view` - View audit logs
- `reports.view` - View reports
- `reports.export` - Export reports

## Usage

### In Controllers

#### Using Helper Functions

```php
<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;

class RepairsController extends BaseController
{
    public function index()
    {
        // Check permission using helper
        if (cannot('repairs.view')) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        // Or use authorize to throw exception
        authorize('repairs.view');

        // Your logic here
    }

    public function update($id)
    {
        // Multiple checks
        if (cannot('repairs.update')) {
            return redirect()->back()->with('error', 'Cannot update repairs');
        }

        // Department-specific logic
        $user = auth()->user();
        $department = getUserDepartment();
        
        if ($department && !canAccessDepartment($user, $department)) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        // Your logic here
    }
}
```

#### Using BaseController Methods

```php
<?php

class TaskController extends BaseController
{
    public function assign()
    {
        // Use built-in authorization methods
        $this->authorize('tasks.assign', 'You cannot assign tasks');

        // Or check role
        $this->authorizeRole(['ict_director', 'mit_chairperson', 'mis_chairperson']);

        // Get current user easily
        $user = $this->user();

        // Check permissions
        if ($this->cannot('tasks.assign')) {
            // Handle unauthorized
        }
    }
}
```

#### Using RbacService Directly

```php
<?php

class StaffController extends BaseController
{
    public function manageStaff()
    {
        $user = auth()->user();
        $rbac = service('rbac');

        // Comprehensive checks
        if (!$rbac->canManageStaff($user)) {
            return redirect()->back()->with('error', 'Access Denied');
        }

        // Get user's department
        $department = $rbac->getUserDepartment($user);

        // Check if can assign to specific staff
        $targetUserId = $this->request->getPost('staff_id');
        if (!$rbac->canAssignToStaff($user, $targetUserId)) {
            return redirect()->back()->with('error', 'Cannot assign to this staff member');
        }
    }
}
```

### In Routes

#### Using Permission Filter

```php
// In app/Config/Routes.php

// Single permission
$routes->get('repairs', 'Staff\RepairsController::index', [
    'filter' => 'permission:repairs.view'
]);

// Multiple permissions (any one grants access)
$routes->post('repairs/(:num)', 'Staff\RepairsController::update/$1', [
    'filter' => 'permission:repairs.update,repairs.manage'
]);
```

#### Using Role Filter

```php
// Single role
$routes->get('my-staff', 'Staff\StaffManagementController::index', [
    'filter' => 'role:ict_director,mit_chairperson,mis_chairperson'
]);

// Or use the existing group filter from Shield
$routes->get('settings', 'Staff\DashboardController::settings', [
    'filter' => 'group:admin,superadmin'
]);
```

#### Combining Filters

```php
// Auth + Permission
$routes->group('staff', ['filter' => 'auth'], function($routes) {
    $routes->get('repairs', 'Staff\RepairsController::index', [
        'filter' => 'permission:repairs.view'
    ]);
    
    $routes->post('repairs/(:num)/update', 'Staff\RepairsController::update/$1', [
        'filter' => 'permission:repairs.update'
    ]);
});
```

### In Views

#### Basic Permission Checks

```php
<!-- Show element only if user has permission -->
<?php if (can('repairs.update')): ?>
    <button>Update Repair</button>
<?php endif; ?>

<!-- Hide element if user lacks permission -->
<?php if (cannot('repairs.delete')): ?>
    <p>You cannot delete repairs</p>
<?php endif; ?>
```

#### Role-Based Display

```php
<!-- Check single role -->
<?php if (hasRole('ict_director')): ?>
    <div class="director-dashboard">
        <!-- Director-specific content -->
    </div>
<?php endif; ?>

<!-- Check multiple roles -->
<?php if (hasAnyRole(['ict_director', 'mit_chairperson'])): ?>
    <a href="/staff/my-staff">Manage Staff</a>
<?php endif; ?>
```

#### Using Auth Context

```php
<!-- Get all authorization info at once -->
<?php $auth = getAuthContext(); ?>

<div class="user-info">
    <p>User: <?= esc($auth['user']->username) ?></p>
    <p>Roles: <?= implode(', ', $auth['roles']) ?></p>
    <p>Department: <?= $auth['department'] ?? 'N/A' ?></p>
    
    <?php if ($auth['is_manager']): ?>
        <span class="badge">Manager</span>
    <?php endif; ?>
    
    <?php if ($auth['can_assign_tasks']): ?>
        <a href="/staff/task-assignment">Assign Tasks</a>
    <?php endif; ?>
</div>

<!-- Access specific permissions -->
<?php if (in_array('repairs.manage', $auth['permissions'])): ?>
    <button>Manage Repairs</button>
<?php endif; ?>
```

### In Services

#### Using the HasRbac Trait

```php
<?php

namespace App\Services;

use App\Traits\HasRbac;

class TaskService
{
    use HasRbac;

    public function assignTask($requestId, $userId)
    {
        $user = auth()->user();

        // Check if user can assign tasks
        if (!$this->userCanAssignTasks($user)) {
            return ['success' => false, 'message' => 'Unauthorized'];
        }

        // Check department access
        $targetDept = $this->getStaffDepartment($userId);
        if (!$this->userCanAccessDepartment($user, $targetDept)) {
            return ['success' => false, 'message' => 'Cannot assign to this department'];
        }

        // Proceed with assignment
    }
}
```

## Helper Functions Reference

### Permission Checks

| Function | Description | Returns |
|----------|-------------|---------|
| `can($permission, $user = null)` | Check if user has permission | bool |
| `cannot($permission, $user = null)` | Check if user lacks permission | bool |
| `authorize($permission, $user = null, $message = '')` | Authorize or throw exception | void |

### Role Checks

| Function | Description | Returns |
|----------|-------------|---------|
| `hasRole($role, $user = null)` | Check if user has role | bool |
| `hasAnyRole($roles, $user = null)` | Check if user has any role | bool |
| `hasAllRoles($roles, $user = null)` | Check if user has all roles | bool |
| `authorizeRole($role, $user = null, $message = '')` | Authorize role or throw | void |

### Resource Access

| Function | Description | Returns |
|----------|-------------|---------|
| `canAccess($resourceType, $user = null)` | Check resource access | bool |
| `canPerform($action, $resource, $user = null)` | Check action on resource | bool |

### User Context

| Function | Description | Returns |
|----------|-------------|---------|
| `isManager($user = null)` | Check if user is manager | bool |
| `getUserDepartment($user = null)` | Get user's department | string\|null |
| `canAssignToStaff($targetUserId, $user = null)` | Check if can assign to staff | bool |
| `getAuthContext($user = null)` | Get full auth context | array |

### Service Access

| Function | Description | Returns |
|----------|-------------|---------|
| `rbac()` | Get RbacService instance | RbacService |

## Department-Based Authorization

The system implements hierarchical department management:

### Department Rules

1. **ICT Director**
   - Can access all departments (MIT & MIS)
   - Can assign tasks to any staff
   - Full oversight

2. **MIT Chairperson**
   - Can only access MIT department
   - Can only assign to MIT staff
   - Manages MIT team

3. **MIS Chairperson**
   - Can only access MIS department
   - Can only assign to MIS staff
   - Manages MIS team

4. **Staff Members**
   - Belong to one department
   - Can route tasks within their scope
   - Limited to assigned tasks

### Department Checking Example

```php
<?php

public function assignTask()
{
    $user = auth()->user();
    $targetStaffId = $this->request->getPost('staff_id');

    // Check if can assign to this staff member
    if (!canAssignToStaff($targetStaffId)) {
        return $this->response->setJSON([
            'success' => false,
            'message' => 'Cannot assign to staff in different department'
        ]);
    }

    // Proceed with assignment
}
```

## Security Best Practices

### 1. Always Check Authorization

```php
// Bad
public function deleteRepair($id)
{
    $this->repairModel->delete($id);
    return redirect()->back();
}

// Good
public function deleteRepair($id)
{
    authorize('repairs.delete');
    
    $this->repairModel->delete($id);
    return redirect()->back();
}
```

### 2. Use Specific Permissions

```php
// Less specific - grants too much
if (can('repairs.manage')) { }

// More specific - principle of least privilege
if (can('repairs.delete')) { }
```

### 3. Validate Department Access

```php
public function assignToStaff($staffId)
{
    // Don't just check if user can assign
    authorize('tasks.assign');
    
    // Also check if they can assign to THIS staff
    if (!canAssignToStaff($staffId)) {
        return redirect()->back()->with('error', 'Cannot assign to this staff');
    }
}
```

### 4. Use Filters for Route Protection

```php
// Protect at the route level
$routes->post('repairs/(:num)/delete', 'RepairsController::delete/$1', [
    'filter' => 'permission:repairs.delete'
]);

// Then validate in controller (defense in depth)
public function delete($id)
{
    authorize('repairs.delete'); // Double check
    // ... deletion logic
}
```

## Testing RBAC

### Unit Testing

```php
<?php

use Tests\Support\TestCase;

class RbacTest extends TestCase
{
    public function testPermissionCheck()
    {
        $user = $this->createUserWithRole('ict_director');
        $rbac = service('rbac');

        $this->assertTrue($rbac->hasPermission($user, 'repairs.manage'));
        $this->assertTrue($rbac->canAssignTasks($user));
    }

    public function testDepartmentAccess()
    {
        $user = $this->createUserWithRole('mit_chairperson');
        $rbac = service('rbac');

        $this->assertTrue($rbac->canAccessDepartment($user, 'MIT'));
        $this->assertFalse($rbac->canAccessDepartment($user, 'MIS'));
    }
}
```

## Migration from Old System

If you have existing authorization code:

### Before (Old Approach)

```php
// Inline role checks
if ($user->inGroup('ict_director') || $user->inGroup('mit_chairperson')) {
    // Allow access
}

// Scattered authorization logic
if (!auth()->loggedIn()) { }
if (!$user->inGroup('admin')) { }
```

### After (RBAC System)

```php
// Using permissions instead of roles
if (can('tasks.assign')) {
    // Allow access
}

// Or using helpers
authorize('tasks.assign');

// Cleaner, more maintainable
```

## Troubleshooting

### Common Issues

1. **Permission Denied Unexpectedly**
   - Check if user has the role assigned
   - Verify permission is in the role's matrix
   - Clear permission cache: `rbac()->clearCache()`

2. **Department Access Not Working**
   - Verify staff_profile has department set
   - Check if supervisor_user_id is correct
   - Ensure user is in correct role group

3. **Filter Not Applying**
   - Verify filter is registered in `Config/Filters.php`
   - Check filter alias matches route definition
   - Ensure filter order is correct

### Debug Commands

```php
// Get all user permissions
$permissions = rbac()->getUserPermissions(auth()->user());
var_dump($permissions);

// Get user roles
$roles = rbac()->getUserRoles(auth()->user());
var_dump($roles);

// Get full auth context
$context = getAuthContext();
var_dump($context);

// Check specific permission
$canUpdate = can('repairs.update');
var_dump($canUpdate);
```

## Performance Considerations

The RBAC system includes:
- **Permission caching** - Reduces database queries
- **Service singleton** - One instance per request
- **Efficient checks** - Early returns for superadmin

### Cache Management

```php
// Clear permission cache if roles/permissions change
rbac()->clearCache();

// Cache is automatically managed per request
// No manual cache management needed in normal operations
```

## Future Enhancements

Potential improvements:

1. **Permission Groups** - Group related permissions
2. **Dynamic Permissions** - Database-stored permissions
3. **Permission Inheritance** - Hierarchical permission chains
4. **Audit Logging** - Track authorization failures
5. **API Authentication** - Token-based RBAC for APIs

## Support

For issues or questions:
- Check this documentation
- Review code examples in controllers
- Check `AuthGroups.php` for role/permission matrix
- Test with debug commands above
