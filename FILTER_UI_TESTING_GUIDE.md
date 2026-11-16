# Filter UI Testing Guide

## Quick Testing Checklist

### Accomplished Reports Page (`/staff/accomplished-reports`)

#### Visual Testing
- [ ] Page loads without errors
- [ ] Filter bar displays with 4 filter dropdowns
- [ ] Filter and Reset buttons are visible
- [ ] "Matching tasks: X shown" displays correctly
- [ ] Table displays all columns correctly
- [ ] Print button still visible and functional

#### Filter Functionality
- [ ] **Type Filter**
  - [ ] "All types" shows all tasks
  - [ ] "ICT Service" shows only ICT service tasks
  - [ ] "ID Request" shows only ID request tasks
  - [ ] "ID Replacement" shows only ID replacement tasks

- [ ] **Assigned To Filter**
  - [ ] "All staff" shows all tasks
  - [ ] Selecting a staff member shows only their tasks
  - [ ] All staff members appear in dropdown

- [ ] **Office / Campus Filter**
  - [ ] "All offices" shows all tasks
  - [ ] Selecting an office shows only tasks from that office
  - [ ] All unique offices appear in dropdown

- [ ] **Status Filter**
  - [ ] "All statuses" shows all tasks
  - [ ] "Completed" shows only completed tasks
  - [ ] "Rejected" shows only rejected tasks
  - [ ] "Released" shows only released tasks
  - [ ] "Cancelled" shows only cancelled tasks

#### Combined Filters
- [ ] Type + Assigned To works correctly
- [ ] Type + Status works correctly
- [ ] Assigned To + Office works correctly
- [ ] All 4 filters combined work correctly
- [ ] "X shown" count updates correctly for each combination

#### Button Actions
- [ ] **Filter Button**
  - [ ] Clicking applies all selected filters
  - [ ] Table updates instantly
  - [ ] No page reload occurs
  - [ ] Count updates correctly

- [ ] **Reset Button**
  - [ ] Clicking clears all filter selections
  - [ ] All dropdowns reset to "All..."
  - [ ] Table shows all rows
  - [ ] Count updates to total rows

#### Search Integration
- [ ] Search box works independently
- [ ] Search + filters work together
- [ ] Searching updates the count correctly
- [ ] Clearing search shows filtered results (if filters active)

#### Edge Cases
- [ ] Empty result set shows appropriate message
- [ ] No tasks in database shows appropriate message
- [ ] Very long office names don't break layout
- [ ] Many staff members don't break dropdown
- [ ] Rapidly clicking Filter/Reset doesn't cause errors

---

### Tasks Monitoring Page (`/staff/tasks-monitoring`)

#### Visual Testing
- [ ] Page loads without errors
- [ ] Filter bar displays with 5 filter dropdowns
- [ ] Filter and Reset buttons are visible
- [ ] "Matching tasks: X shown" displays correctly
- [ ] Table displays all columns correctly
- [ ] Print button still visible and functional

#### Filter Functionality
- [ ] **Type Filter**
  - [ ] "All types" shows all tasks
  - [ ] "ICT Service" shows only ICT service tasks
  - [ ] "ID Request" shows only ID request tasks
  - [ ] "ID Replacement" shows only ID replacement tasks

- [ ] **Assigned To Filter**
  - [ ] "All staff" shows all tasks
  - [ ] Selecting a staff member shows only their tasks
  - [ ] All staff members appear in dropdown

- [ ] **Office / Campus Filter**
  - [ ] "All offices" shows all tasks
  - [ ] Selecting an office shows only tasks from that office
  - [ ] All unique offices appear in dropdown

- [ ] **Status Filter**
  - [ ] "All statuses" shows all tasks
  - [ ] Each status option (Pending, Received, In Progress, etc.) works
  - [ ] Multiple status formats (with hyphens/spaces) are handled

- [ ] **Priority Filter**
  - [ ] "All priorities" shows all tasks
  - [ ] "High Priority" shows only high priority tasks
  - [ ] "Normal" shows only normal priority tasks

#### Combined Filters
- [ ] Type + Assigned To works correctly
- [ ] Type + Status works correctly
- [ ] Status + Priority works correctly
- [ ] Assigned To + Office + Status works correctly
- [ ] All 5 filters combined work correctly
- [ ] "X shown" count updates correctly for each combination

#### Button Actions
- [ ] **Filter Button**
  - [ ] Clicking applies all selected filters
  - [ ] Table updates instantly
  - [ ] No page reload occurs
  - [ ] Count updates correctly

- [ ] **Reset Button**
  - [ ] Clicking clears all filter selections
  - [ ] All dropdowns reset to "All..."
  - [ ] Table shows all rows
  - [ ] Count updates to total rows

#### Search Integration
- [ ] Search box works independently
- [ ] Search + filters work together
- [ ] Searching updates the count correctly
- [ ] Clearing search shows filtered results (if filters active)

#### Edge Cases
- [ ] Empty result set shows appropriate message
- [ ] No tasks in database shows appropriate message
- [ ] Very long office names don't break layout
- [ ] Many staff members don't break dropdown
- [ ] Status names with special characters work correctly
- [ ] Rapidly clicking Filter/Reset doesn't cause errors

---

## Cross-Browser Testing

### Desktop Browsers
- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Edge (latest)
- [ ] Safari (latest, if available)

### Mobile Browsers
- [ ] Chrome Mobile
- [ ] Safari iOS
- [ ] Samsung Internet

---

## Responsive Testing

### Desktop (1920x1080)
- [ ] All filters visible in one row
- [ ] Buttons aligned properly
- [ ] No horizontal scroll

### Laptop (1366x768)
- [ ] Filters may wrap to second row (acceptable)
- [ ] All filters accessible
- [ ] No layout issues

### Tablet (768px)
- [ ] Filters stack vertically or wrap
- [ ] All controls accessible
- [ ] Touch-friendly button sizes

### Mobile (375px)
- [ ] Filters stack vertically
- [ ] Dropdowns full width
- [ ] Buttons full width or properly sized
- [ ] Table scrolls horizontally

---

## Performance Testing

### Load Time
- [ ] Page loads in under 3 seconds
- [ ] No console errors
- [ ] No JavaScript errors

### Filter Performance
- [ ] Filtering 100 rows: instant
- [ ] Filtering 500 rows: < 100ms
- [ ] Filtering 1000 rows: < 200ms
- [ ] Multiple rapid filter changes: no lag

### Memory
- [ ] No memory leaks after repeated filtering
- [ ] No console warnings

---

## Accessibility Testing

### Keyboard Navigation
- [ ] Tab through all dropdowns
- [ ] Tab to Filter button
- [ ] Tab to Reset button
- [ ] Enter/Space activates buttons
- [ ] Arrow keys work in dropdowns

### Screen Reader
- [ ] Filter bar has proper aria-label
- [ ] Each filter has proper label
- [ ] Button actions are announced
- [ ] Count updates are announced

### Visual
- [ ] Sufficient color contrast
- [ ] Focus indicators visible
- [ ] Text readable at 200% zoom

---

## Integration Testing

### With Existing Features
- [ ] Print functionality works with filters active
- [ ] Filtered results print correctly
- [ ] Export (if available) respects filters
- [ ] Pagination (if added) works with filters

### With Other Pages
- [ ] Navigation to/from other pages works
- [ ] User session maintained
- [ ] No conflicts with other page filters

---

## Data Validation Testing

### Accomplished Reports
- [ ] Correct tasks shown (completed, rejected, released, cancelled)
- [ ] Task types match their badges
- [ ] Staff assignments accurate
- [ ] Dates display correctly
- [ ] Status badges display correctly

### Tasks Monitoring
- [ ] All active tasks shown by default
- [ ] Task types match their badges
- [ ] Staff assignments accurate
- [ ] Priority badges display correctly
- [ ] Status badges display correctly
- [ ] Dates display correctly

---

## Regression Testing

### Previous Functionality
- [ ] All table sorting still works (if implemented)
- [ ] Row selection still works (if implemented)
- [ ] Modal actions still work
- [ ] Links still work
- [ ] Badges and chips display correctly
- [ ] Empty states display correctly

---

## User Acceptance Testing Scenarios

### Scenario 1: Find Completed Tasks by Staff Member
1. Go to Accomplished Reports
2. Select staff member from "Assigned To"
3. Select "Completed" from Status
4. Click Filter
5. Verify only that staff member's completed tasks shown

### Scenario 2: Find High Priority ICT Service Tasks
1. Go to Tasks Monitoring
2. Select "ICT Service" from Type
3. Select "High Priority" from Priority
4. Click Filter
5. Verify only high priority ICT service tasks shown

### Scenario 3: Filter and Then Search
1. Apply some filters
2. Use search box to search within filtered results
3. Verify search works on filtered data only

### Scenario 4: Reset Everything
1. Apply multiple filters
2. Perform a search
3. Click Reset
4. Verify all filters cleared but search remains
5. Clear search separately

### Scenario 5: Print Filtered Results
1. Apply filters to show specific tasks
2. Click Print button
3. Verify print preview shows filtered results
4. Verify filter bar not shown in print

---

## Common Issues to Check

### JavaScript Issues
- [ ] No console errors
- [ ] Filters apply immediately
- [ ] No duplicate event listeners
- [ ] Count updates correctly

### CSS Issues
- [ ] No layout breaks
- [ ] Proper spacing
- [ ] Buttons aligned
- [ ] Dropdowns properly sized

### Data Issues
- [ ] All filter options populated
- [ ] No duplicate options
- [ ] No empty options
- [ ] Office names extracted correctly

### UX Issues
- [ ] Clear feedback when no results
- [ ] Count always visible
- [ ] Filter states clear
- [ ] Reset works as expected

---

## Reporting Issues

When reporting issues, include:
1. Page name (Accomplished Reports or Tasks Monitoring)
2. Filter combination used
3. Expected behavior
4. Actual behavior
5. Browser and version
6. Screenshots if applicable
7. Console errors if any

Example:
```
Page: Tasks Monitoring
Filters: Type = "ICT Service", Priority = "High Priority"
Expected: Shows 5 high priority ICT service tasks
Actual: Shows all ICT service tasks regardless of priority
Browser: Chrome 120.0.6099.109
Console: No errors
```

---

## Sign-Off Checklist

Before marking as complete:
- [ ] All basic tests passed
- [ ] All edge cases handled
- [ ] Cross-browser testing completed
- [ ] Responsive design verified
- [ ] Performance acceptable
- [ ] Accessibility verified
- [ ] No console errors
- [ ] Documentation updated
- [ ] Users trained (if necessary)
- [ ] Stakeholder approval received
