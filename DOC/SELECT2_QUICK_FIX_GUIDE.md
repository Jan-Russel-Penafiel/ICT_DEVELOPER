# Select2 Quick Fix Guide

## Problem Fixed
The Select2 dropdown filter on the Repairs page (`/staff/repairs`) was not properly filtering the table when an office was selected.

## Solution Applied
Updated JavaScript event handlers to properly listen for Select2-specific events:
- `select2:select` - when user selects an option
- `select2:clear` - when user clears the selection

## How to Test

### 1. Start your server
```bash
cd c:\xampp\htdocs\ict
php -S localhost:8080 -t public
```

Or use XAMPP:
- Open `http://localhost/ict/public/index.php/staff/repairs`

### 2. Test the Office Filter
1. Click on the "Office" dropdown in the filter bar at the top
2. You should see a searchable dropdown with all offices
3. Select any office from the list
4. Click the "Filter" button
5. **Expected**: Table should show only repairs for that office
6. **Count should update**: "X shown" should reflect filtered count

### 3. Test the Clear/Reset
1. Click the "×" button in the Select2 dropdown (or click "Reset")
2. **Expected**: Filter clears and all rows show again
3. **Expected**: Count updates to show total rows

### 4. Test Search within Select2
1. Click the Office dropdown
2. Type part of an office name in the search box
3. **Expected**: Options filter as you type
4. Select a filtered option
5. Click "Filter"
6. **Expected**: Table filters correctly

## What Was Fixed

### File 1: `public/assets/js/ui-components.js`
Added Select2 event listeners:
```javascript
// Before: Only listened to 'change' event
select.addEventListener('change', () => applyTableFilters(table));

// After: Also listens to Select2 events
select.addEventListener('change', () => applyTableFilters(table));
if (typeof jQuery !== 'undefined') {
    jQuery(select).on('select2:select select2:clear', () => applyTableFilters(table));
}
```

### File 2: `public/assets/js/select2-init.js`
Improved dropdown positioning for filter bar:
```javascript
dropdownParent: $(document.body)  // Prevents clipping issues
```

## Troubleshooting

### If filter still doesn't work:
1. **Clear browser cache**: Ctrl+Shift+R (or Cmd+Shift+R on Mac)
2. **Check browser console**: F12 → Console tab
3. **Verify jQuery loaded**: Type `jQuery` in console, should not say "undefined"
4. **Verify Select2 loaded**: Type `jQuery.fn.select2` in console

### If dropdown looks weird:
1. **Hard refresh**: Ctrl+F5
2. **Check if CSS loaded**: Look for Select2 styles in Network tab
3. **Verify Select2 CSS**: Should be loaded from CDN

### Common Issues:
- **Dropdown shows but doesn't close**: Click outside or press Escape
- **Search not working**: Make sure Select2 initialized (check for search box)
- **Filter button does nothing**: Check console for JavaScript errors

## Quick Verification
Run this in browser console on the repairs page:
```javascript
// Should return a number (the office filter select)
$('.filter-bar select[data-column="2"]').length

// Should return true if Select2 is initialized
$('.filter-bar select[data-column="2"]').hasClass('select2-hidden-accessible')

// Test filter manually
$('.filter-bar select[data-column="2"]').val('Extension').trigger('change').trigger('select2:select');
```

## Success Criteria
✅ Office dropdown opens and is searchable
✅ Selecting an office and clicking "Filter" filters the table
✅ "Reset" button clears the filter
✅ "X" button in dropdown clears the selection
✅ Row count updates correctly
✅ Multiple filters can work together (Office + Status)

## Need Help?
If the fix doesn't work:
1. Check `DOC/SELECT2_FILTER_FIX_SUMMARY.md` for technical details
2. Verify both files were updated:
   - `public/assets/js/ui-components.js`
   - `public/assets/js/select2-init.js`
3. Ensure no JavaScript errors in console (F12)
