# Filter UI User Guide

## Quick Start

### How to Use the New Filters

The Accomplished Reports and Tasks Monitoring pages now use a standardized filter system that makes it easy to find exactly what you're looking for.

---

## Basic Usage

### Step 1: Select Your Filters
Choose the criteria you want to filter by from the dropdown menus.

**Example:**
```
Type:         [ICT Service ▼]
Assigned To:  [All staff ▼]
Office:       [Main Campus ▼]
Status:       [Completed ▼]
```

### Step 2: Apply Filters
Click the **[Filter]** button to apply your selections.

### Step 3: View Results
The table updates instantly to show only the rows that match your criteria.

### Step 4: Reset (Optional)
Click the **[Reset]** button to clear all filters and see all records again.

---

## Available Filters

### Accomplished Reports Page

#### Type Filter
Filter by the type of request:
- **All types** - Show everything
- **ICT Service** - Network, hardware, software, IT assistance
- **ID Request** - New ID requests
- **ID Replacement** - Lost/damaged ID replacements

#### Assigned To Filter
Filter by which staff member handled the task:
- **All staff** - Show tasks from all staff members
- **Individual staff** - Show tasks from a specific person

#### Office / Campus Filter
Filter by the client's office or campus:
- **All offices** - Show all offices
- **Specific office** - Show only that office's tasks

#### Status Filter
Filter by completion status:
- **All statuses** - Show everything
- **Completed** - Successfully finished tasks
- **Rejected** - Tasks that were rejected
- **Released** - ID requests that were released
- **Cancelled** - Tasks that were cancelled

### Tasks Monitoring Page

#### Type Filter
Same as Accomplished Reports (ICT Service, ID Request, ID Replacement)

#### Assigned To Filter
Same as Accomplished Reports (filter by staff member)

#### Office / Campus Filter
Same as Accomplished Reports (filter by office)

#### Status Filter
Filter by current task status:
- **All statuses** - Show everything
- **Pending** - Newly submitted
- **Received** - Acknowledged by staff
- **In Progress** - Currently being worked on
- **For Assessment** - Awaiting evaluation
- **For Conforme** - Awaiting client approval
- **Completed** - Finished
- **Rejected** - Not approved
- **Released** - Delivered to client
- **Cancelled** - No longer active
- **For Printing** - ID being printed
- **Ready for Release** - Ready for pickup

#### Priority Filter
Filter by urgency level:
- **All priorities** - Show everything
- **High Priority** - Urgent tasks
- **Normal** - Regular priority

---

## Common Use Cases

### Finding Your Own Tasks

**Accomplished Reports:**
1. Select your name from "Assigned To"
2. Click [Filter]
3. All your completed tasks appear

**Tasks Monitoring:**
1. Select your name from "Assigned To"
2. Click [Filter]
3. All tasks assigned to you appear

### Finding Tasks by Office

1. Select the office from "Office / Campus"
2. Click [Filter]
3. All tasks for that office appear

### Finding Urgent Tasks

**Tasks Monitoring only:**
1. Select "High Priority" from Priority
2. Click [Filter]
3. All urgent tasks appear

### Finding Specific Task Types

1. Select task type from "Type"
2. Click [Filter]
3. Only that type of task appears

---

## Advanced Usage

### Combining Multiple Filters

You can use multiple filters at once for very specific searches.

**Example 1: Your completed ICT service tasks**
```
Type:        ICT Service
Assigned To: Your name
Status:      Completed
```
Click [Filter] → Shows only your completed ICT service tasks

**Example 2: High priority tasks for Main Campus**
```
Type:          All types
Assigned To:   All staff
Office:        Main Campus
Status:        All statuses
Priority:      High Priority
```
Click [Filter] → Shows all high priority tasks for Main Campus

**Example 3: In-progress tasks assigned to a specific staff member**
```
Type:        All types
Assigned To: Staff name
Status:      In Progress
```
Click [Filter] → Shows that staff member's in-progress tasks

### Using Filters with Search

The filters work together with the search box:

1. Apply your filters
2. Use the search box to search within filtered results
3. Results match BOTH your filters AND your search term

**Example:**
```
Filters: Type = ICT Service, Status = Completed
Search:  "projector"
Result:  Only completed ICT service tasks about projectors
```

---

## Tips & Tricks

### Tip 1: Start Broad, Then Narrow
1. First apply one or two main filters
2. See how many results you get
3. Add more filters if needed to narrow down

### Tip 2: Use Reset to Start Over
- If you've applied many filters and want to try something different
- Click [Reset] instead of manually changing each dropdown
- Faster and ensures you don't miss any

### Tip 3: Filter Before Searching
- Apply filters first to narrow down the data
- Then use search for specific keywords
- Much faster than searching through everything

### Tip 4: Check the Count
- The "X shown" count tells you how many rows match
- If you see "0 shown", try removing some filters
- Helps you know if you're being too specific

### Tip 5: Filters Persist
- Your filter selections stay even if you search
- Click [Reset] to clear them completely
- Useful for applying the same filters repeatedly

---

## Differences from Old System

### What Changed

**Before:**
- ✗ Limited filters (Month, Year, Status)
- ✗ Filters auto-applied (page reload)
- ✗ Staff tabs for filtering by person
- ✗ Hard to combine multiple filters

**After:**
- ✓ More filter options (Type, Assigned To, Office, Status, Priority)
- ✓ Manual filter application (click Filter button)
- ✓ All options in dropdowns
- ✓ Easy to combine multiple filters

### Why It's Better

1. **Faster** - No page reloads, instant results
2. **More Control** - Choose exactly what you want before applying
3. **More Options** - Filter by type, staff, office, status, priority
4. **Easier to Reset** - One button clears everything
5. **Consistent** - Same pattern across all pages

---

## Troubleshooting

### No Results Showing

**Problem:** You applied filters but see "No tasks found"

**Solutions:**
1. Check if you've been too specific (too many filters)
2. Try removing one filter at a time
3. Click [Reset] and start over
4. Make sure the data exists in the database

### Wrong Results Showing

**Problem:** Results don't match your filters

**Solutions:**
1. Click [Filter] again (filters only apply when you click)
2. Check each dropdown to ensure correct selection
3. Clear browser cache and reload page
4. Check console for JavaScript errors

### Filters Not Working

**Problem:** Clicking [Filter] doesn't do anything

**Solutions:**
1. Check if JavaScript is enabled
2. Clear browser cache and reload
3. Try a different browser
4. Check browser console for errors
5. Contact IT support

### Dropdown Options Missing

**Problem:** Expected office/staff not in dropdown

**Solutions:**
1. Check if the data exists in the database
2. Reload the page
3. Check if you have permission to see that data
4. Contact administrator

---

## Keyboard Shortcuts

### Navigation
- **Tab** - Move to next dropdown/button
- **Shift+Tab** - Move to previous dropdown/button
- **Enter** or **Space** - Activate selected button
- **Arrow Keys** - Navigate within dropdowns
- **Esc** - Close dropdown (if open)

### Quick Actions
- Apply filters: Navigate to [Filter] button, press Enter
- Reset filters: Navigate to [Reset] button, press Enter
- Search: Navigate to search box, type keywords

---

## Print Filtered Results

Want to print only the filtered results?

1. Apply your filters
2. Click [Filter] to show only what you want
3. Click the **[Print]** button in the top right
4. The print preview shows only the filtered results
5. The filter bar is hidden in the print version

---

## Mobile Usage

On mobile devices, the filters adapt:

- Filters stack vertically
- Dropdowns expand to full width
- Easier to tap buttons
- Horizontal scrolling for wide tables

**Tip:** On mobile, use fewer filters at once for better performance.

---

## Getting Help

### Need Assistance?
- Check this guide first
- Try the [Reset] button
- Contact your supervisor
- Submit a support ticket
- Email IT support

### Reporting Issues
When reporting problems, please include:
- Which page (Accomplished Reports or Tasks Monitoring)
- What filters you applied
- What you expected to see
- What you actually saw
- Your browser and version

---

## Summary

✓ **Select** your filter criteria from the dropdowns  
✓ **Click** the [Filter] button to apply  
✓ **View** your results instantly  
✓ **Reset** when you want to start over  

It's that simple!

---

## Quick Reference Card

```
┌─────────────────────────────────────────────┐
│         FILTER QUICK REFERENCE              │
├─────────────────────────────────────────────┤
│ 1. Select dropdowns                         │
│ 2. Click [Filter]                           │
│ 3. View results                             │
│ 4. Click [Reset] to clear                   │
├─────────────────────────────────────────────┤
│ TIPS:                                       │
│ • Combine multiple filters                  │
│ • Use search within filtered results        │
│ • Check "X shown" count                     │
│ • [Reset] clears everything                 │
│ • Filters work with Print                   │
└─────────────────────────────────────────────┘
```

---

## Video Tutorials (Coming Soon)

- Basic Filter Usage (2 min)
- Advanced Filter Combinations (3 min)
- Filter Tips & Tricks (4 min)
- Mobile Filter Usage (2 min)

---

*Last updated: January 2025*
*For system version: 2.0*
