# Task Assignment Integration Guide

## Overview
This guide explains how to add task assignment capabilities to existing queue pages (IDs, Repairs, Accounts, Resets, Replacements).

## Quick Integration

### Adding "Assign" Button to Queue Pages

To add the assignment button to any existing queue page, simply include the assign button component in the Actions column:

```php
<td>
    <div class="row-actions">
        <!-- Existing buttons -->
        <button type="button" class="button small outline" data-modal-open="repair-edit-<?= $item['id'] ?>">Edit</button>
        <button type="button" class="button small outline" data-modal-open="repair-status-<?= $item['id'] ?>">Status</button>
        
        <!-- Add this for MIT/MIS Chairpersons -->
        <?= view('components/assign_button', [
            'requestId' => $item['id'],
            'requestNo' => $item['request_no'],
            'requestType' => 'repair' // or 'id', 'reset', 'account', 'replacement'
        ]) ?>
        
        <!-- Existing delete button -->
        <?php if (staff_can('admin')): ?>
            <form method="post" action="<?= site_url('staff/repairs/' . $item['id'] . '/delete') ?>">
                <?= csrf_field() ?>
                <button class="button small danger">Delete</button>
            </form>
        <?php endif ?>
    </div>
</td>
```

### Example Integration for Each Queue Page

#### 1. Hardware Repair Queue (`app/Views/staff/repairs.php`)

Find the Actions `<td>` in the table and add the assign button:

```php
<td>
    <div class="row-actions">
        <button type="button" class="button small outline" data-modal-open="repair-edit-<?= $item['id'] ?>">Edit</button>
        <button type="button" class="button small outline" data-modal-open="repair-status-<?= $item['id'] ?>">Status</button>
        
        <?= view('components/assign_button', [
            'requestId' => $item['id'],
            'requestNo' => $item['request_no'],
            'requestType' => 'repair'
        ]) ?>
        
        <?php if (staff_can('admin')): ?>
            <form method="post" action="<?= site_url('staff/repairs/' . $item['id'] . '/delete') ?>" data-confirm="Archive this repair request?">
                <?= csrf_field() ?>
                <button class="button small danger">Delete</button>
            </form>
        <?php endif ?>
    </div>
</td>
```

#### 2. ID Queue (`app/Views/staff/ids.php`)

```php
<td>
    <div class="row-actions">
        <?php if (staff_can('admin', 'ict')): ?>
            <button type="button" class="button small outline" data-modal-open="id-edit-<?= esc((string) $item['id']) ?>">Edit</button>
        <?php endif ?>
        <button type="button" class="button small outline" data-modal-open="id-status-<?= esc((string) $item['id']) ?>">Status</button>
        
        <?= view('components/assign_button', [
            'requestId' => $item['id'],
            'requestNo' => $item['reference_no'],
            'requestType' => 'id'
        ]) ?>
        
        <?php if (staff_can('admin')): ?>
            <form method="post" action="<?= site_url('staff/ids/' . $item['id'] . '/delete') ?>" data-confirm="Archive this ID request?">
                <?= csrf_field() ?>
                <button class="button small danger">Delete</button>
            </form>
        <?php endif ?>
    </div>
</td>
```

#### 3. Password Reset Tickets (`app/Views/staff/resets.php`)

Find the appropriate section in the existing view (if not visible, look for the table body loop) and add:

```php
<?= view('components/assign_button', [
    'requestId' => $item['id'],
    'requestNo' => $item['ref_no'],
    'requestType' => 'reset'
]) ?>
```

#### 4. Institutional Accounts (`app/Views/staff/accounts.php`)

```php
<?= view('components/assign_button', [
    'requestId' => $batch['id'],
    'requestNo' => 'Batch #' . $batch['id'],
    'requestType' => 'account'
]) ?>
```

#### 5. Lost-ID Replacements (`app/Views/staff/replacements.php`)

```php
<?= view('components/assign_button', [
    'requestId' => $item['id'],
    'requestNo' => $item['reference_no'],
    'requestType' => 'replacement'
]) ?>
```

## Features Provided by Integration

When you add the assign button component, MIT/MIS Chairpersons will be able to:

1. **Click "Assign Task"** button on any queue item
2. **See a modal** with:
   - Staff member dropdown (filtered to staff under the chief's supervision)
   - Assignment notes textarea (optional, max 1000 chars)
3. **Assign the task** to a staff member
4. **Staff member receives**:
   - In-app notification
5. **Track progress** via assignment history

Note: Staff members will receive notifications but there is no dedicated "My Tasks" page. Task management is handled through the assignment system and notifications.

## Navigation Updates

The navigation has been updated to show these items for MIT/MIS Chairpersons:

- ✅ ID queue
- ✅ Lost-ID Replacements
- ✅ ID registration links
- ✅ Institutional accounts
- ✅ Password reset tickets
- ✅ Hardware repair queue
- ✅ **My Staff** (new page for staff management)

## My Staff Page

MIT/MIS Chairpersons can now:

1. **View all staff members** under their supervision
2. **See task statistics** for each staff member:
   - Active tasks
   - In progress
   - Completed
   - Total assigned
3. **Add new staff members** to their supervision
4. **Remove staff members** (if they have no active assignments)
5. **View detailed statistics** for each staff member

### Access My Staff Page

Navigate to: `/staff/my-staff`

Or click "My Staff" in the navigation menu.

## Technical Details

### Routes Added

```php
// Staff Management
GET  /staff/my-staff                    - View staff members
POST /staff/my-staff/add               - Add staff member
POST /staff/my-staff/:id/remove        - Remove staff member
GET  /staff/my-staff/:id/details       - Get staff details

// Task Assignment
GET  /staff/tasks/staff/available      - Get available staff for assignment
POST /staff/tasks/assign               - Assign task to staff
```

### Database Schema

The system uses these tables for task management:

- `task_assignments` - Links requests to staff members
- `notifications` - In-app notifications
- `assignment_history` - Complete audit trail
- `staff_profiles.supervisor_user_id` - Links staff to their MIT/MIS chief; the chief's role determines the team

### Permissions

The component automatically checks if the current user has permission to assign tasks:

```php
$canAssign = $user && (
    $user->inGroup('mit_chairperson') || 
    $user->inGroup('mis_chairperson') || 
    $user->inGroup('ict_director')
);
```

If the user doesn't have permission, the button won't be displayed.

## Testing the Integration

### Step 1: Create Test Users

```php
// In database or via admin interface:
// 1. Create MIT Chairperson user
// 2. Create MIS Chairperson user
// 3. Assign them to respective groups

$mitChair = $userModel->findById(XX);
$mitChair->addGroup('mit_chairperson');

$misChair = $userModel->findById(YY);
$misChair->addGroup('mis_chairperson');
```

### Step 2: Add Staff to Departments

```php
// Via My Staff page or programmatically:
$profileModel = new StaffProfileModel();
$profileModel->updateDepartmentAssignment(
    $staffUserId,
    'MIT', // or 'MIS'
    $chairpersonUserId
);
```

### Step 3: Test Assignment Workflow

1. Login as MIT/MIS Chairperson
2. Navigate to any queue (Repairs, IDs, etc.)
3. Click "Assign Task" on any item
4. Select a staff member from your department
5. Add optional notes
6. Click "Assign Task"
7. Verify:
   - Assignment succeeds
   - Staff member sees notification
   - Task appears in staff member's "My Tasks" page

### Step 4: Verify Staff Notification

1. Login as staff member
2. Check notifications (if notification UI exists)
3. Verify assigned task notification appears

## Troubleshooting

### "No staff members available" error

**Cause:** No staff are linked to the chief through `supervisor_user_id`.

**Solution:** 
1. Go to "My Staff" page
2. Click "Add Staff Member"
3. Select a user with 'ict' role
4. Assign the staff account to your supervision

### Assign button not showing

**Cause:** User doesn't have chairperson role.

**Solution:** Verify user has one of these roles:
- `mit_chairperson`
- `mis_chairperson`
- `ict_director`

### Assignment fails with "Department mismatch"

**Cause:** Trying to assign work to a staff member outside the chief's supervision.

**Solution:** Assign tasks only to staff members linked to you as their supervisor.

## Advanced Customization

### Custom Assignment Logic

To add custom logic when assigning from specific queue types:

```php
// In TaskManagerService.php, modify assignTask method:

public function assignTask(/* ... */)
{
    // Add custom logic based on request type
    if ($requestType === 'repair') {
        // Special handling for repair requests
    }
    
    // Continue with normal assignment...
}
```

### Email Notifications

To add email notifications when tasks are assigned:

```php
// In TaskManagerService.php, after creating notification:

use CodeIgniter\Email\Email;

$email = \Config\Services::email();
$email->setTo($staffMemberEmail);
$email->setSubject('New Task Assigned');
$email->setMessage(view('emails/task_assigned', $notificationData));
$email->send();
```

### Custom Notification Messages

Edit `app/Models/NotificationModel.php`:

```php
public function createAssignmentNotification(/* ... */)
{
    // Customize message based on request type
    $message = sprintf(
        'New %s task assigned: %s',
        $data['request_type'] ?? 'request',
        $data['request_no']
    );
    
    // ...
}
```

## Next Steps

1. **Add the assign button** to each queue page following the examples above
2. **Test the workflow** with real users
3. **Customize** notification messages if needed
4. **Train users** on the new system
5. **Monitor** assignment history and metrics

## Support

For questions or issues:
- Check `TASK_MANAGER_README.md` for system overview
- Review `requirements.md` for detailed requirements
- Examine the `TaskManagerService` for business logic
- Check database schema in migration files
