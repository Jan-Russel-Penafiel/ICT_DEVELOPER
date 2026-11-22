# Quick Reference: SweetAlert2 & Select2

## SweetAlert2 Quick Reference

### Basic Alert
```javascript
ictAlert({
    icon: 'info',          // 'success', 'error', 'warning', 'info', 'question'
    title: 'Title Here',
    text: 'Message text'
});
```

### Confirmation Dialog
```javascript
ictConfirm({
    title: 'Are you sure?',
    text: 'This action cannot be undone',
    icon: 'warning',
    confirmButtonText: 'Yes, do it'
}).then(result => {
    if (result.isConfirmed) {
        // User confirmed
    }
});
```

### Quick Shortcuts
```javascript
// Success
ictSuccess('Done!', 'Changes saved successfully');

// Error
ictError('Failed', 'Could not complete the operation');

// Toast Notification (auto-dismiss)
ictNotify({
    icon: 'success',
    title: 'Saved',
    timer: 3000
});
```

### Chaining with Form Submission
```javascript
ictSuccess('Account Created!', 'The staff member has been added')
    .then(() => location.reload());
```

### HTML Content
```javascript
ictAlert({
    title: 'Details',
    html: '<strong>Name:</strong> John Doe<br><strong>Email:</strong> john@example.com'
});
```

---

## Select2 Quick Reference

### Basic Implementation
```html
<select data-select2 data-placeholder="Select an option...">
    <option value="">Select an option...</option>
    <option value="1">Option 1</option>
    <option value="2">Option 2</option>
</select>
```

### Searchable Dropdown (auto with 5+ options)
```html
<select data-select2 data-placeholder="Search users...">
    <option value="">Search users...</option>
    <option value="1">John Doe</option>
    <option value="2">Jane Smith</option>
    <!-- 5+ options = search enabled automatically -->
</select>
```

### Required Field (No Clear Button)
```html
<select required data-select2 data-allow-clear="false">
    <option value="1">Option 1</option>
    <option value="2">Option 2</option>
</select>
```

### Custom Placeholder
```html
<select data-select2 data-placeholder="Choose a department...">
    <option value="">Choose a department...</option>
    <option value="MIT">MIT</option>
    <option value="MIS">MIS</option>
</select>
```

### In Modals (auto-handled)
```html
<dialog id="my-modal" class="modal">
    <div class="modal-body">
        <form>
            <label>
                Select User
                <select data-select2 data-placeholder="Choose user...">
                    <!-- options -->
                </select>
            </label>
        </form>
    </div>
</dialog>
```

### Re-initialize After Dynamic Content
```javascript
// After adding new select elements via JavaScript
window.initICTSelect2();
```

### Programmatic Control
```javascript
// Get selected value
const value = $('#my-select').val();

// Set value
$('#my-select').val('2').trigger('change');

// Clear selection
$('#my-select').val(null).trigger('change');

// Disable
$('#my-select').prop('disabled', true);

// Enable
$('#my-select').prop('disabled', false);

// Destroy and re-init
$('#my-select').select2('destroy');
window.initICTSelect2();
```

---

## Common Patterns

### Form Delete with Confirmation
```html
<form method="post" action="/delete/123" data-confirm="Delete this item permanently?">
    <?= csrf_field() ?>
    <button type="submit" class="button danger">Delete</button>
</form>
```

### AJAX Success/Error
```javascript
fetch('/api/endpoint', { method: 'POST', body: JSON.stringify(data) })
    .then(res => res.json())
    .then(result => {
        if (result.success) {
            ictSuccess('Done!', result.message)
                .then(() => location.reload());
        } else {
            ictError('Failed', result.message);
        }
    })
    .catch(err => {
        ictError('Error', 'An unexpected error occurred');
    });
```

### Dependent Dropdowns with Select2
```javascript
$('#campus-select').on('change', function() {
    const campusId = $(this).val();
    
    // Load sections for selected campus
    fetch(`/api/sections?campus=${campusId}`)
        .then(res => res.json())
        .then(sections => {
            const $sectionSelect = $('#section-select');
            
            // Clear and repopulate
            $sectionSelect.empty();
            $sectionSelect.append('<option value="">Select section...</option>');
            
            sections.forEach(section => {
                $sectionSelect.append(
                    `<option value="${section.id}">${section.name}</option>`
                );
            });
            
            // Trigger Select2 update
            $sectionSelect.trigger('change');
        });
});
```

---

## Styling Reference

### Custom SweetAlert2 Classes
- `.ict-alert-popup` - Standard dialog
- `.ict-toast` - Toast notification
- `.button` - Buttons inherit app styling

### Custom Select2 Classes
- `.select2-container` - Main wrapper
- `.select2-dropdown` - Dropdown panel
- `.select2-selection` - Current selection display
- Height: 40px (34px in filter bars)
- Colors: Match application theme

---

## Common Gotchas

### ❌ Wrong: Inline confirm
```javascript
if (confirm('Delete?')) { deleteItem(); }
```

### ✅ Right: Async confirm
```javascript
ictConfirm({ text: 'Delete?' }).then(result => {
    if (result.isConfirmed) { deleteItem(); }
});
```

### ❌ Wrong: Select without data-select2
```html
<select name="user"><!-- Plain select --></select>
```

### ✅ Right: With attribute
```html
<select name="user" data-select2><!-- Enhanced --></select>
```

### ❌ Wrong: Placeholder without empty option
```html
<select data-select2 data-placeholder="Choose...">
    <option value="1">Option 1</option>
</select>
```

### ✅ Right: Empty first option
```html
<select data-select2 data-placeholder="Choose...">
    <option value="">Choose...</option>
    <option value="1">Option 1</option>
</select>
```

---

## Testing Checklist

- [ ] Alerts show SweetAlert2 styling
- [ ] Confirms require async handling
- [ ] Selects are searchable (5+ options)
- [ ] Modal selects dropdown correctly
- [ ] Filter bar selects work
- [ ] Form data-confirm works
- [ ] Flash messages show as toasts
- [ ] Select2 styling matches inputs
- [ ] No console errors

---

For detailed documentation, see `sweetalert2-select2-integration.md`
