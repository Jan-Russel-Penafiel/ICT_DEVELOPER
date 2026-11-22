# Testing Guide: My Tasks Date Filter

## Quick Start

### Test Environment Setup
1. Ensure your development server is running:
   ```bash
   cd c:\xampp\htdocs\ict
   php spark serve
   ```

2. Access the application at: `http://localhost:8080`

## Test Scenarios

### Scenario 1: Weekly Filter
**Objective**: Verify that "This Week" shows only tasks from Sunday to today

**Steps:**
1. Log in as a staff member
2. Navigate to **My Tasks** page
3. Click on **Completed Tasks** tab
4. Select **"This Week"** from the filter dropdown

**Expected Results:**
- ✅ Tasks from current week (Sunday onwards) are visible
- ✅ Tasks from previous weeks are hidden
- ✅ Task count updates correctly
- ✅ If no tasks this week, shows "No tasks found for the selected period."

**Test Data:**
- Today's date: ___________
- Start of week (Sunday): ___________
- Number of visible tasks: ___________

---

### Scenario 2: Monthly Filter
**Objective**: Verify that "This Month" shows only tasks from the 1st to today

**Steps:**
1. From the Completed Tasks tab
2. Select **"This Month"** from the filter dropdown

**Expected Results:**
- ✅ Tasks from current month (1st onwards) are visible
- ✅ Tasks from previous months are hidden
- ✅ Task count updates correctly
- ✅ If no tasks this month, shows "No tasks found for the selected period."

**Test Data:**
- Today's date: ___________
- Start of month: ___________
- Number of visible tasks: ___________

---

### Scenario 3: All Completed Filter
**Objective**: Verify that "All Completed" shows all completed tasks

**Steps:**
1. From the Completed Tasks tab
2. Select **"All Completed"** from the filter dropdown

**Expected Results:**
- ✅ All completed tasks are visible
- ✅ No filtering applied
- ✅ Task count shows total completed tasks

**Test Data:**
- Total completed tasks: ___________

---

### Scenario 4: Filter Switching
**Objective**: Verify smooth transitions between filters

**Steps:**
1. Start with "All Completed" selected
2. Switch to "This Week"
3. Switch to "This Month"
4. Switch back to "All Completed"

**Expected Results:**
- ✅ Each filter switch happens instantly
- ✅ No page reload occurs
- ✅ Correct tasks shown for each filter
- ✅ Task count updates immediately

---

### Scenario 5: Print Functionality
**Objective**: Verify print output reflects active filter

**Steps:**
1. Select "This Week" filter
2. Click the **Print** button
3. Review print preview

**Expected Results:**
- ✅ Print header shows "This Week's Completed Tasks"
- ✅ Only visible (filtered) tasks appear in print
- ✅ UI elements (buttons, filters) are hidden in print

**Repeat for:**
- "This Month" filter
- "All Completed" filter

---

### Scenario 6: Edge Cases

#### Test 6.1: Sunday Edge Case
**When**: Test on a Sunday
**Expected**: Weekly filter should include today (Sunday) as the start of the week

#### Test 6.2: First Day of Month
**When**: Test on the 1st of any month
**Expected**: Monthly filter should include today

#### Test 6.3: No Completed Tasks
**Setup**: Test with a staff account that has no completed tasks
**Expected**: Shows "No completed tasks found." message

#### Test 6.4: All Tasks Filtered Out
**Setup**: Select "This Week" when no tasks exist this week
**Expected**: Shows "No tasks found for the selected period." message

---

## Browser Compatibility Testing

Test in the following browsers:

### Chrome/Edge (Chromium)
- [ ] Filter dropdown works
- [ ] Date filtering accurate
- [ ] Print preview correct

### Firefox
- [ ] Filter dropdown works
- [ ] Date filtering accurate
- [ ] Print preview correct

### Safari (if available)
- [ ] Filter dropdown works
- [ ] Date filtering accurate
- [ ] Print preview correct

---

## Automated Test File

### Using test-filter.html
1. Open `http://localhost/ict/test-filter.html` in a browser
2. Observe the sample data with various dates
3. Test each filter option
4. Check the debug info section for:
   - Current date/time
   - Filter range calculations
   - Which tasks are shown/hidden

**Expected Behavior:**
- Sample tasks span from 60 days ago to today
- Weekly filter shows last ~7 days
- Monthly filter shows last ~30 days
- All filter shows all tasks

---

## Performance Testing

### Load Test
1. Navigate to Completed Tasks with 50+ completed tasks
2. Switch between filters rapidly
3. Observe performance

**Expected:**
- ✅ Filtering is instant (< 100ms)
- ✅ No UI lag or freezing
- ✅ Smooth transitions

---

## Issue Reporting Template

If you find an issue, report using this format:

**Issue Title**: [Brief description]

**Steps to Reproduce:**
1. 
2. 
3. 

**Expected Result:**

**Actual Result:**

**Browser:** [Chrome/Firefox/Safari]
**Date Tested:** [Date]
**Filter Selected:** [All/Weekly/Monthly]

**Screenshots:**
[Attach if applicable]

---

## Sign-Off Checklist

Testing completed by: ___________
Date: ___________

- [ ] All 6 test scenarios passed
- [ ] Tested in at least 2 browsers
- [ ] Print functionality verified
- [ ] Edge cases tested
- [ ] Performance is acceptable
- [ ] No console errors observed

**Status**: ✅ Approved for Production / ⚠️ Issues Found

**Notes:**
_______________________________________
_______________________________________
_______________________________________
