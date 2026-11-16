# Tasks Monitoring Page - Setup & Usage Guide

## Quick Start

The Tasks Monitoring page has been successfully implemented! Here's how to access and use it:

### 1. Access the Page
1. Start your XAMPP server (Apache and MySQL)
2. Log in to the portal as an ICT Director user
3. Look for "Tasks Monitoring" in the navigation menu
4. Click to open the monitoring dashboard

### 2. Navigation Location
The "Tasks Monitoring" link appears in the main navigation:
```
Dashboard → ID queue → ... → My Tasks → Tasks Monitoring → Accomplished Reports
```

**Note**: This link is only visible to users in the `ict_director` group.

## Features Overview

### Staff Tabs
At the top of the page, you'll see tabs for:
- **All Staff** - Shows tasks for all ICT staff members
- **Individual Staff Names** - Click any username to filter tasks for that person

Each tab shows a badge with the task count.

### Filter Options
Use the filter panel to narrow down tasks:
- **Status**: All Tasks | Active Tasks | Completed Tasks
- **Month**: Select a specific month or "All Months"
- **Year**: Choose from the last 5 years

### Task Information Displayed
Each task row shows:
1. **Reference** - Request number with service type details
2. **Type** - Badge indicating ICT Service, ID Request, or ID Replacement
3. **Assigned To** - Staff member and who assigned it
4. **Client/Student** - Name and contact information
5. **Office/Campus** - Location
6. **Status** - Current status with colored indicator
7. **Priority** - High Priority (red) or Normal (gray)
8. **Assigned Date** - When the task was assigned
9. **Last Updated** - Most recent activity timestamp

### Print Feature
Click the **Print** button in the top-right to:
- Generate a printer-friendly version
- Hide filters and navigation
- Format the table for paper output

### Search Functionality
Use the search box above the table to quickly find:
- Reference numbers
- Client names
- Task types
- Locations

## How to Use

### Scenario 1: Monitor All Active Tasks
1. Navigate to Tasks Monitoring
2. Keep "All Staff" tab selected
3. Set Status to "Active Tasks"
4. View all in-progress work

### Scenario 2: Check a Specific Staff Member's Workload
1. Click the staff member's name tab
2. Review their assigned tasks
3. Check priority indicators
4. Monitor task ages

### Scenario 3: Review Completed Tasks for a Month
1. Select "Completed Tasks" from Status filter
2. Choose the month from the Month dropdown
3. Select the year
4. Click any staff tab to see their completions

### Scenario 4: Generate a Report
1. Apply your desired filters (staff, status, date)
2. Click the "Print" button
3. Use your browser's print dialog to save as PDF or print

## Status Indicators

### Active Task Statuses (Colored Chips)
- **Pending** (Yellow) - Awaiting action
- **Received** (Blue) - Acknowledged by staff
- **In Progress** (Indigo) - Currently being worked on
- **For Assessment** (Amber) - Needs evaluation
- **For Conforme** (Orange) - Awaiting client confirmation
- **For Printing** (Indigo) - ID printing stage
- **Ready for Release** (Blue) - Ready to complete

### Completed Task Statuses
- **Completed** (Green) - Successfully finished
- **Released** (Green) - ID released to student
- **Rejected** (Red) - Request declined
- **Cancelled** (Red) - Request cancelled

## Task Type Badges

### ICT Service (Blue)
Repair requests with service types:
- Network
- Hardware
- Software
- IT Assistance
- Others

### ID Request (Indigo)
New ID creation requests with ID type shown

### ID Replacement (Amber)
Lost ID replacements with OR number shown

## Tips & Best Practices

### For Daily Monitoring
- Start with "All Staff" → "Active Tasks" view
- Check for high-priority items
- Monitor task ages by assigned date
- Look for tasks stuck in one status

### For Weekly Reviews
- Switch to each staff member's tab
- Review their completed tasks for the week
- Check workload distribution
- Identify any bottlenecks

### For Monthly Reports
- Set Month and Year filters
- View "Completed Tasks"
- Print or export the report
- Compare staff performance

### For Performance Analysis
- Use "All Staff" tab for overview
- Filter by "Completed Tasks" for a month
- Count tasks per staff member
- Review completion times

## Troubleshooting

### Can't See the Page
- **Issue**: Navigation link not visible
- **Solution**: Ensure you're logged in as ICT Director group member
- **Check**: Contact admin to verify your user group

### No Tasks Showing
- **Issue**: Empty table
- **Possible Causes**:
  - No tasks assigned for selected filters
  - Selected month has no activity
  - Staff member has no assignments
- **Solution**: Try "All Tasks" status with "All Months"

### Counts Don't Match
- **Issue**: Tab badges show different numbers than table
- **Explanation**: Tab badges show total tasks, table respects current status filter
- **Example**: Tab shows 10 tasks, but only 3 are "Active"

### Print Not Working
- **Issue**: Print button doesn't work
- **Solution**: 
  1. Check browser pop-up blocker
  2. Ensure JavaScript is enabled
  3. Try keyboard shortcut (Ctrl+P / Cmd+P)

## Technical Support

### Database Requirements
- Ensure these tables exist and have data:
  - `task_assignments`
  - `repair_requests`
  - `id_requests`
  - `staff_profiles`
  - `students`
  - `campuses`

### Required Permissions
- User must be in `ict_director` auth group
- Database user needs SELECT permissions on above tables

### Browser Compatibility
- Chrome/Edge: ✓ Full support
- Firefox: ✓ Full support
- Safari: ✓ Full support
- IE11: ✗ Not supported

## Differences from Accomplished Reports

| Feature | Tasks Monitoring | Accomplished Reports |
|---------|-----------------|---------------------|
| **Shows** | All tasks | Only completed tasks |
| **Status Filter** | Yes (All/Active/Completed) | No (always completed) |
| **Priority Column** | Yes | No |
| **Time Column** | Last Updated | Completed Date |
| **Use Case** | Real-time monitoring | Historical review |
| **Update Frequency** | Live data | Static completed records |

## Getting Help

If you encounter issues:
1. Check your user group permissions
2. Verify database connectivity
3. Review browser console for JavaScript errors
4. Contact your system administrator

## Related Pages
- **My Tasks**: Individual staff member's task list
- **Accomplished Reports**: Historical completed tasks report
- **Repairs**: ICT service request queue
- **ID Queue**: ID request processing queue

---

**Implementation Date**: 2024
**Version**: 1.0
**Access Level**: ICT Director only
