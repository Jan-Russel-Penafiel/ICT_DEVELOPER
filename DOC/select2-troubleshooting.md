# Select2 Troubleshooting Guide

## Issue: Select2 Not Working on Filter Features

### Quick Diagnosis

Open your browser's Developer Console (F12) and run these commands on any page with filters:

```javascript
// 1. Check if jQuery is loaded
console.log('jQuery:', typeof jQuery !== 'undefined' ? 'Loaded' : 'Not loaded');

// 2. Check if Select2 is loaded
console.log('Select2:', typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined' ? 'Loaded' : 'Not loaded');

// 3. Check how many select elements exist
console.log('Select elements:', document.querySelectorAll('select').length);

// 4. Check how many have data-select2 attribute
console.log('With data-select2:', document.querySelectorAll('select[data-select2]').length);

// 5. Check how many are initialized
console.log('Initialized Select2:', document.querySelectorAll('.select2-hidden-accessible').length);

// 6. List filter bar selects
console.log('Filter bar selects:', document.querySelectorAll('.filter-bar select').length);
```

### Manual Fix

If Select2 isn't working, try manually initializing in the console:

```javascript
// Force initialize all selects
window.initICTSelect2();

// Or reset and reinitialize
window.resetICTSelect2();

// Or manually initialize filter selects
$('.filter-bar select').each(function() {
    if (!$(this).hasClass('select2-hidden-accessible')) {
        $(this).select2({
            width: '100%',
            minimumResultsForSearch: 1,
            allowClear: true
        });
    }
});
```

### Common Issues & Solutions

#### Issue 1: Scripts Not Loading
**Symptom:** Console shows "jQuery is not defined" or "select2 is not a function"

**Solution:**
1. Clear browser cache (Ctrl+Shift+Delete)
2. Check Network tab for failed CDN requests
3. Verify internet connection
4. Try loading page in Incognito mode

#### Issue 2: Initialization Timing
**Symptom:** Select2 works on some selects but not filter bar

**Solution:**
Add this to the bottom of the page with filters:

```javascript
<script>
// Page-specific initialization
$(document).ready(function() {
    setTimeout(function() {
        $('.filter-bar select').each(function() {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    width: '100%',
                    minimumResultsForSearch: 1,
                    allowClear: true
                });
            }
        });
    }, 500);
});
</script>
```

#### Issue 3: CSS Conflicts
**Symptom:** Dropdown appears but is styled incorrectly or hidden

**Check:**
```javascript
// Check if Select2 CSS is loaded
console.log('Select2 CSS:', 
    Array.from(document.styleSheets).some(sheet => 
        sheet.href && sheet.href.includes('select2')
    ) ? 'Loaded' : 'Not loaded'
);
```

**Solution:** Ensure Select2 CSS link is in `<head>`:
```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
```

#### Issue 4: Already Initialized
**Symptom:** Trying to initialize throws error

**Solution:**
```javascript
// Destroy first, then reinitialize
$('.filter-bar select').select2('destroy');
$('.filter-bar select').select2({
    width: '100%',
    minimumResultsForSearch: 1
});
```

### Page-Specific Fixes

#### For ID Queue Page (`staff/ids`)

Add at the bottom of `ids.php`:
```php
<script>
$(document).ready(function() {
    // Force init after page load
    setTimeout(function() {
        console.log('Initializing Select2 for ID filters');
        $('#id-requests-table').closest('.wrap').find('.filter-bar select').each(function() {
            var $this = $(this);
            if (!$this.hasClass('select2-hidden-accessible')) {
                $this.select2({
                    width: '100%',
                    minimumResultsForSearch: 1,
                    allowClear: true,
                    placeholder: $this.find('option:first').text()
                });
                console.log('Initialized:', this);
            }
        });
    }, 300);
});
</script>
```

#### For Repairs Page (`staff/repairs`)

Add at the bottom of `repairs.php`:
```php
<script>
$(document).ready(function() {
    setTimeout(function() {
        console.log('Initializing Select2 for repair filters');
        $('.filter-bar select').select2({
            width: '100%',
            minimumResultsForSearch: 1,
            allowClear: true
        });
    }, 300);
});
</script>
```

#### For Dashboard (`staff/dashboard`)

Add at the bottom of `dashboard.php`:
```php
<script>
$(document).ready(function() {
    setTimeout(function() {
        console.log('Initializing Select2 for dashboard filters');
        $('.workspace-filters select').select2({
            width: '100%',
            minimumResultsForSearch: 1,
            allowClear: true
        });
    }, 300);
});
</script>
```

### Testing Steps

1. **Open a page with filters** (e.g., ID Queue, Repairs, etc.)

2. **Open Developer Console** (F12)

3. **Check for errors:**
   - Look for red errors in Console tab
   - Common errors: "jQuery is not defined", "select2 is not a function"

4. **Verify Select2 is applied:**
   ```javascript
   $('.filter-bar select').hasClass('select2-hidden-accessible')
   // Should return true if initialized
   ```

5. **Test manually:**
   ```javascript
   // This should enhance the select
   $('.filter-bar select').first().select2();
   ```

6. **Check dropdown appears:**
   - Click on a filter select
   - Should see searchable dropdown with search box

### Visual Confirmation

When Select2 is working correctly, you should see:
- Search box at the top of dropdown
- Hover effects on options (mint green background)
- Clear button (X) when an option is selected
- Smooth animations when opening/closing

### If Nothing Works

**Nuclear Option - Force Init on Every Page:**

Add this to `base.php` right before `</body>`:

```html
<script>
// Aggressive Select2 initialization
(function() {
    function forceInitSelect2() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.select2 === 'undefined') {
            console.warn('jQuery or Select2 not loaded');
            return;
        }

        // Initialize ALL selects
        $('select').each(function() {
            var $this = $(this);
            if (!$this.hasClass('select2-hidden-accessible')) {
                try {
                    $this.select2({
                        width: '100%',
                        minimumResultsForSearch: 1,
                        allowClear: true,
                        dropdownParent: $this.closest('dialog, .modal').length > 0 
                            ? $this.closest('dialog, .modal') 
                            : $(document.body)
                    });
                    console.log('Select2 initialized:', this.name || this.id || 'unnamed');
                } catch(e) {
                    console.error('Failed to initialize:', this, e);
                }
            }
        });
    }

    // Try multiple times
    $(document).ready(function() {
        forceInitSelect2();
        setTimeout(forceInitSelect2, 200);
        setTimeout(forceInitSelect2, 500);
    });

    window.addEventListener('load', function() {
        setTimeout(forceInitSelect2, 100);
    });
})();
</script>
```

### Support Commands

Keep these in your browser console for quick debugging:

```javascript
// Check status
console.log('jQuery:', typeof jQuery, 'Select2:', typeof jQuery?.fn?.select2);

// Force init
window.initICTSelect2();

// Reset all
window.resetICTSelect2();

// Init specific element
$('#my-select').select2();

// Check what's initialized
console.log('Initialized:', $('.select2-hidden-accessible').length);

// List all selects
document.querySelectorAll('select').forEach((s, i) => {
    console.log(i, s.className, s.name || s.id);
});
```

### Contact Support

If still not working after trying these steps:
1. Note which page(s) have the issue
2. Copy browser console errors
3. Note browser version (Chrome, Firefox, etc.)
4. Try in different browser to rule out browser-specific issues
