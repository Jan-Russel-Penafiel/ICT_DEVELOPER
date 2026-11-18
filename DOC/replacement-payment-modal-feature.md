# Lost-ID Replacement Payment Modal Feature

## Overview
Added a "Mark as Paid" button with a modal dialog in the Lost-ID replacements page. This allows all staff members who can access the replacements page (admin, ict, cashier, mit_chairperson, mis_chairperson, ict_director) to mark replacement requests as paid, which automatically generates an official receipt number and updates the status.

## Changes Made

### 1. View Updates (`app/Views/staff/replacements.php`)

#### Added "Mark as Paid" Button
- Added a new button in the Actions column that appears only for unpaid replacements
- Button visibility conditions:
  - User can access the replacements page (admin, ict, cashier, mit_chairperson, mis_chairperson, ict_director)
  - Replacement status is not already "paid"
  - No OR number exists yet
- Button opens a modal dialog for confirmation

#### Added Payment Confirmation Modal
- Created individual modal dialogs for each unpaid replacement request
- Modal displays:
  - Student name
  - Student number
  - Reference number
  - Explanation of what happens when marked as paid
- Form submits to the new controller endpoint

### 2. Controller Updates (`app/Controllers/Staff/IdController.php`)

#### New Method: `markReplacementPaid(int $id)`
- Handles POST requests to mark a replacement as paid
- Parameters:
  - `$id`: The ID of the replacement request
- Process:
  1. Calls the service method to mark the replacement as paid
  2. Returns success message on completion
  3. Returns error message if operation fails
- Access control: All staff who can view replacements (admin, ict, cashier, mit_chairperson, mis_chairperson, ict_director)

### 3. Service Updates (`app/Services/IdManagementService.php`)

#### New Method: `markReplacementAsPaid(int $id, ?int $campusId, ?int $userId)`
- Core business logic for marking a replacement as paid
- Process:
  1. Finds and validates the replacement request
  2. Checks if already paid (prevents duplicate payments)
  3. Generates a new official receipt number
  4. Updates the request with:
     - Status: "paid"
     - OR number
     - Payment timestamp
  5. Logs the status change
- Uses database transactions to ensure data integrity

### 4. Routes Configuration (`app/Config/Routes.php`)

#### New Route Added
```php
$routes->post('replacements/(:num)/mark-paid', 'Staff\IdController::markReplacementPaid/$1', 
    ['filter' => 'group:admin,ict,cashier,mit_chairperson,mis_chairperson,ict_director']);
```

- URL pattern: `/staff/replacements/{id}/mark-paid`
- HTTP method: POST
- Access: admin, ict, cashier, mit_chairperson, mis_chairperson, ict_director groups

## User Flow

1. **View Replacements Page**
   - Staff member (admin, ict, cashier, mit_chairperson, mis_chairperson, or ict_director) navigates to Lost-ID replacements page
   - Unpaid replacements show a "Mark as Paid" button in the Actions column

2. **Open Payment Modal**
   - Click "Mark as Paid" button
   - Modal displays student information and confirmation message

3. **Confirm Payment**
   - Review the information
   - Click "Confirm Payment" to process
   - Or click "Cancel" to close modal without changes

4. **Payment Processing**
   - System generates an official receipt number
   - Status updates to "Paid"
   - Payment timestamp is recorded
   - Status change is logged in audit trail

5. **After Payment**
   - Success message is displayed
   - "Mark as Paid" button disappears
   - "Print Official Receipt" button becomes available
   - Replacement enters the ICT queue for processing

## Business Rules

1. **Payment Validation**
   - Cannot mark a replacement as paid twice
   - Only replacement-type requests can be processed
   - Campus filtering is enforced

2. **Official Receipt Generation**
   - Format: `OR-YYYYMMDD-XXXXXXXX`
   - YYYYMMDD: Current date
   - XXXXXXXX: Random 4-byte hex string (uppercase)

3. **Status Management**
   - Previous status is recorded for audit trail
   - Status transition is logged with user ID
   - Timestamp captured when payment is recorded

4. **Access Control**
   - All staff who can view replacements can mark them as paid:
     - admin
     - ict
     - cashier
     - mit_chairperson
     - mis_chairperson
     - ict_director
   - Campus-based filtering applies
   - Other roles cannot access this functionality

## Technical Details

### Database Transactions
All payment operations use database transactions to ensure:
- Atomic updates (all or nothing)
- Data consistency
- Audit trail integrity

### Error Handling
- Validates replacement exists and is accessible
- Checks for duplicate payments
- Provides clear error messages to users
- Logs errors for debugging

### Security
- CSRF protection on all forms
- Role-based access control
- SQL injection prevention through query builder
- Input validation and sanitization

## Testing Recommendations

1. **Access Control Testing**
   - Verify only admin/cashier can see the button
   - Test with different user roles
   - Confirm route protection

2. **Payment Processing Testing**
   - Mark a replacement as paid
   - Verify OR number generation
   - Check status update
   - Confirm timestamp accuracy

3. **Duplicate Payment Prevention**
   - Try marking same replacement as paid twice
   - Verify error message displays

4. **Modal Functionality**
   - Test modal open/close
   - Verify cancel button works
   - Check form submission

5. **Integration Testing**
   - Verify status appears in replacements list
   - Confirm print receipt button appears after payment
   - Check audit log entries

## Future Enhancements

1. **Receipt Details**
   - Add payment amount field
   - Include payment method (cash, check, online)
   - Add receipt date customization

2. **Bulk Operations**
   - Mark multiple replacements as paid at once
   - Batch receipt generation

3. **Email Notifications**
   - Send receipt via email to student
   - Notify ICT staff of new paid replacement

4. **Payment History**
   - View all payments made by cashier
   - Generate payment reports
   - Export payment data

## Files Modified

1. `app/Views/staff/replacements.php` - Added button and modal
2. `app/Controllers/Staff/IdController.php` - Added controller method
3. `app/Services/IdManagementService.php` - Added service method
4. `app/Config/Routes.php` - Added route

## Date
Created: <?= date('Y-m-d') ?>
