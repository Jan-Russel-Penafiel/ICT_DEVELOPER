# Select2 Bug Fix - Testing Checklist

## Quick Visual Test

### 1. Office Filter Dropdown (Primary Test)
**Location**: `/staff/repairs` page, filter bar at top

**Steps**:
- [ ] Page loads without errors
- [ ] Office dropdown shows "All offices" placeholder
- [ ] Click on Office dropdown
- [ ] **✓ PASS**: Only ONE dropdown appears (Select2 style)
- [ ] **✗ FAIL**: TWO dropdowns visible (native + Select2)
- [ ] **✓ PASS**: Options are clean and readable
- [ ] **✗ FAIL**: Options appear duplicated or garbled
- [ ] Type to search for an office
- [ ] **✓ PASS**: Search works, options filter
- [ ] Select an office
- [ ] **✓ PASS**: Selection displays properly
- [ ] Dropdown closes cleanly

### 2. Status Filter Dropdown
**Location**: Same filter bar, Status dropdown

**Steps**:
- [ ] Click on Status dropdown
- [ ] **✓ PASS**: Only Select2 dropdown visible
- [ ] Select a status
- [ ] **✓ PASS**: Works correctly

### 3. Filter Functionality
**Steps**:
- [ ] Select "Extension" from Office
- [ ] Click "Filter" button
- [ ] **✓ PASS**: Table filters to show only Extension office
- [ ] Count updates correctly
- [ ] Click "Reset" button
- [ ] **✓ PASS**: Filter clears, all rows shown
- [ ] Select2 resets to "All offices"

### 4. Clear Button Test
**Steps**:
- [ ] Select an office
- [ ] Click the "×" (clear) button in the Select2 dropdown
- [ ] **✓ PASS**: Selection clears
- [ ] **✓ PASS**: No visual glitches

## Browser Console Tests

Open Developer Tools (F12) and run these checks:

### Check 1: Select2 Initialized
```javascript
$('.filter-bar select[data-column="2"]').hasClass('select2-hidden-accessible')
```
**Expected**: `true`

### Check 2: Original Select Hidden
```javascript
$('.filter-bar select[data-column="2"]').is(':visible')
```
**Expected**: `false`

### Check 3: Select2 Container Visible
```javascript
$('.filter-bar select[data-column="2"]').next('.select2-container').is(':visible')
```
**Expected**: `true`

### Check 4: No Console Errors
- [ ] **✓ PASS**: No red errors in console
- [ ] **✗ FAIL**: JavaScript errors present

## Visual Inspection

### What You Should See
✅ **Correct Appearance**:
- Single, clean dropdown with search box
- Green color scheme matches site theme
- Options are clearly readable
- Smooth animations
- Proper spacing and alignment

❌ **Incorrect Appearance** (BUG):
- Two dropdowns overlapping
- Native select visible as small UI element
- Duplicated option text
- Options appear twice in the list
- Weird/garbled text display

## Cross-Browser Testing

### Chrome/Edge
- [ ] Dropdown works
- [ ] No duplication
- [ ] Search works
- [ ] Filter/Reset works

### Firefox
- [ ] Dropdown works
- [ ] No duplication
- [ ] Search works
- [ ] Filter/Reset works

### Safari (if available)
- [ ] Dropdown works
- [ ] No duplication
- [ ] Search works
- [ ] Filter/Reset works

## Mobile Testing (Optional)

### Responsive View (F12 → Toggle Device Toolbar)
- [ ] Filter bar layout adjusts
- [ ] Select2 works on mobile size
- [ ] Dropdown is usable
- [ ] No horizontal scroll

## Regression Tests

### Other Select2 Instances
Check these pages to ensure the fix didn't break anything:

#### 1. Diagnosis Modal
**Location**: `/staff/repairs` → Click "Diagnosis" button

- [ ] "Can be repaired/installed?" dropdown works
- [ ] No duplication visible
- [ ] Select2 initialized correctly

#### 2. Other Filter Pages
If you have other pages with Select2 filters:

**IDs Page** (`/staff/ids`):
- [ ] Campus filter works
- [ ] No duplication

**Replacements Page** (`/staff/replacements`):
- [ ] Filters work
- [ ] No duplication

**Accounts Page** (`/staff/accounts`):
- [ ] Filters work
- [ ] No duplication

## Performance Check

- [ ] Page loads in under 2 seconds
- [ ] Dropdown opens instantly (no lag)
- [ ] No memory leaks (check with Performance tab)
- [ ] Multiple open/close cycles work smoothly

## Accessibility Check

### Keyboard Navigation
- [ ] Tab to Office dropdown
- [ ] Press Enter/Space to open
- [ ] Type to search
- [ ] Arrow keys to navigate options
- [ ] Enter to select
- [ ] ESC to close

### Screen Reader (Optional)
- [ ] Select is announced correctly
- [ ] Options are readable
- [ ] Selection is confirmed

## Final Verification

### Success Criteria (ALL must pass)
- ✅ No duplicated dropdowns
- ✅ Original select is hidden
- ✅ Select2 displays correctly
- ✅ Filter functionality works
- ✅ Reset clears properly
- ✅ No console errors
- ✅ No visual glitches
- ✅ Responsive design intact

### If Any Test Fails
1. Clear browser cache (Ctrl+Shift+Delete)
2. Hard refresh (Ctrl+F5 or Cmd+Shift+R)
3. Check that both files were updated:
   - `public/assets/js/select2-init.js`
   - `app/Views/layouts/base.php`
4. Verify jQuery and Select2 libraries are loaded
5. Check browser console for errors
6. See `DOC/SELECT2_DUPLICATION_BUG_FIX.md` for troubleshooting

## Test Results

**Date Tested**: _______________  
**Tested By**: _______________  
**Browser**: _______________  
**Result**: ☐ PASS  ☐ FAIL  

**Notes**:
```
[Your observations here]
```

## Quick Fix Verification

**One-Command Test** (paste in console):
```javascript
(function() {
    const $select = $('.filter-bar select[data-column="2"]');
    const results = {
        'jQuery loaded': typeof jQuery !== 'undefined',
        'Select2 loaded': typeof jQuery.fn.select2 !== 'undefined',
        'Select initialized': $select.hasClass('select2-hidden-accessible'),
        'Original hidden': !$select.is(':visible'),
        'Container visible': $select.next('.select2-container').is(':visible'),
        'Only one container': $('.filter-bar .select2-container').length === 2
    };
    console.table(results);
    const allPass = Object.values(results).every(v => v === true);
    console.log(allPass ? '✅ ALL TESTS PASSED' : '❌ SOME TESTS FAILED');
    return results;
})();
```

**Expected output**: All values should be `true` and console should show "✅ ALL TESTS PASSED"
