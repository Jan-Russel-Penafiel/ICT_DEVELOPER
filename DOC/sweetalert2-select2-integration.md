# SweetAlert2 and Select2 Integration Guide

## Overview
This document describes the integration of SweetAlert2 (for alerts/dialogs) and Select2 (for searchable dropdowns) into the ICT-IOMS application.

## Changes Made

### 1. SweetAlert2 Integration

#### Files Added
- **`public/assets/js/sweetalert-wrapper.js`** - Custom wrapper functions for SweetAlert2

#### Wrapper Functions

##### `ictAlert(options)`
Displays a standard alert dialog.
```javascript
ictAlert({
    icon: 'info',
    title: 'Information',
    text: 'This is an alert message'
});
```

##### `ictConfirm(options)`
Displays a confirmation dialog with Yes/Cancel buttons.
```javascript
ictConfirm({
    title: 'Confirm Action',
    text: 'Are you sure you want to proceed?',
    icon: 'warning',
    confirmButtonText: 'Yes, proceed'
}).then((result) => {
    if (result.isConfirmed) {
        // User clicked yes
    }
});
```

##### `ictSuccess(title, text)`
Quick success message.
```javascript
ictSuccess('Success!', 'Operation completed successfully');
```

##### `ictError(title, text)`
Quick error message.
```javascript
ictError('Error', 'Something went wrong');
```

##### `ictNotify(options)`
Toast notification (appears in top-right corner).
```javascript
ictNotify({
    icon: 'success',
    title: 'Saved!',
    text: 'Your changes have been saved',
    timer: 3000
});
```

#### Backward Compatibility
The wrapper automatically overrides `alert()` and `confirm()` to use SweetAlert2:
- `alert("message")` → SweetAlert2 dialog
- `confirm("message")` → SweetAlert2 confirmation (returns Promise)

**Note:** For confirm, use `await` or `.then()`:
```javascript
// Old way (no longer works)
if (confirm("Continue?")) { ... }

// New way
ictConfirm({ text: "Continue?" }).then(result => {
    if (result.isConfirmed) { ... }
});
```

#### Updated Files with Alert Conversions
- `app/Views/staff/my-staff/index.php` - All alerts converted
- `app/Views/staff/notifications.php` - Confirm converted
- `app/Views/components/assign_button.php` - All alerts converted
- `app/Views/layouts/base.php` - Form confirmations with data-confirm attribute

### 2. Select2 Integration

#### Files Added
- **`public/assets/js/select2-init.js`** - Automatic Select2 initialization

#### Auto-Initialization
Select2 automatically initializes on:
1. Select elements with `data-select2` attribute
2. Filter bar selects
3. Modal selects
4. Workspace filter selects

#### Manual Initialization
If you add selects dynamically, call:
```javascript
window.initICTSelect2();
```

#### Select Attributes

##### Basic Usage
```html
<select data-select2>
    <option value="">Choose...</option>
    <option value="1">Option 1</option>
</select>
```

##### Custom Placeholder
```html
<select data-select2 data-placeholder="Select a user...">
    <option value="">Select a user...</option>
    <option value="1">John Doe</option>
</select>
```

##### Disable Clear Button
```html
<select data-select2 data-allow-clear="false">
    <option value="1">Option 1</option>
</select>
```

#### Updated Files with Select2
All select elements in the following files now have `data-select2` attribute:
- `app/Views/public/id.php`
- `app/Views/staff/accounts.php`
- `app/Views/staff/activity-logs.php`
- `app/Views/staff/dashboard.php`
- `app/Views/staff/ids.php`
- `app/Views/staff/links.php`
- `app/Views/staff/my_task.php`
- `app/Views/staff/my-staff/index.php`
- `app/Views/staff/repairs.php`
- `app/Views/staff/resets.php`
- `app/Views/staff/staff_accounts.php`
- `app/Views/components/assign_button.php`
- `app/Views/components/filter_bar.php`

### 3. Dependencies

#### CDN Libraries Added to base.php
1. **jQuery 3.6.0** - Required for Select2
2. **SweetAlert2** - Alert/dialog library
3. **Select2 4.1.0-rc.0** - Searchable dropdown library

#### Custom Scripts Loaded
1. `assets/js/sweetalert-wrapper.js`
2. `assets/js/select2-init.js`

### 4. Styling

#### SweetAlert2 Styles
Custom CSS classes added in `base.php`:
- `.ict-alert-popup` - Standard alert/confirm dialogs
- `.ict-toast` - Toast notifications

Styling matches the application's color scheme:
- Primary color: `#087b43` (forest green)
- Backgrounds: Mint green tones
- Font: Inter, Segoe UI

#### Select2 Styles
Custom CSS in `base.php` ensures Select2 matches form inputs:
- Height: 40px (matches other inputs)
- Border: `#b9c7bf` (matches form styling)
- Focus: Forest green with mint outline
- Hover: Mint background
- Font size: 14px

Special styling for filter bars (smaller, 34px height).

### 5. Server-Side Flash Messages

Flash messages from PHP sessions are automatically converted to SweetAlert2 notifications:

```php
// In controller
return redirect()->back()->with('success', 'Operation completed');
return redirect()->back()->with('error', 'Operation failed');
```

These automatically display as toast notifications on page load.

### 6. Form Confirmation (data-confirm)

Forms with `data-confirm` attribute show SweetAlert2 confirmation before submission:

```html
<form method="post" action="/delete" data-confirm="Are you sure you want to delete this?">
    <?= csrf_field() ?>
    <button type="submit">Delete</button>
</form>
```

## Browser Support
- Chrome/Edge: Full support
- Firefox: Full support
- Safari: Full support
- IE11: Not supported (both libraries require modern JS)

## Migration Guide for Developers

### Converting Existing Code

#### Alert Conversions
```javascript
// Before
alert('Success!');

// After
ictSuccess('Success!', 'Operation completed');
// or
ictAlert({ icon: 'success', title: 'Success!', text: 'Operation completed' });
```

#### Confirm Conversions
```javascript
// Before
if (confirm('Delete this item?')) {
    deleteItem();
}

// After
ictConfirm({ 
    title: 'Delete Item?',
    text: 'Delete this item?',
    icon: 'warning',
    confirmButtonText: 'Yes, delete'
}).then(result => {
    if (result.isConfirmed) {
        deleteItem();
    }
});
```

#### Adding Select2 to New Selects
Simply add `data-select2` attribute:
```html
<select name="user_id" data-select2 data-placeholder="Select user...">
    <option value="">Select user...</option>
    <!-- options -->
</select>
```

## Troubleshooting

### Select2 Not Initializing
1. Check that jQuery is loaded before Select2
2. Ensure `data-select2` attribute is present
3. Check browser console for errors
4. Try manually calling `window.initICTSelect2()`

### Alert/Confirm Not Working
1. Check that SweetAlert2 is loaded
2. Ensure `sweetalert-wrapper.js` is loaded after SweetAlert2
3. Check browser console for errors

### Select2 Dropdown Not Visible in Modal
The script automatically handles this with `dropdownParent` option. If issues persist, check modal z-index.

## Performance Considerations

### Select2
- Only initializes when there are 5+ options (configurable)
- Uses mutation observer for dynamic content
- Dropdown parent optimized for modals

### SweetAlert2
- Lightweight library (~40KB minified)
- Toast notifications auto-dismiss
- No performance impact on standard alerts

## Future Enhancements
- Consider loading Select2 only on pages that need it
- Implement custom Select2 theme for perfect brand match
- Add more SweetAlert2 presets (loading, progress)
- Create reusable confirmation dialogs for common actions
