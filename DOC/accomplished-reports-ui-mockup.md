# Accomplished Reports - UI Mockup Description

## Page Layout Overview

```
┌────────────────────────────────────────────────────────────────┐
│ NAVIGATION BAR (ICT Director logged in)                        │
│ ☰ SKSU-IOMS | Overview | ID Queue | ... | [Accomplished       │
│                                            Reports] | ...       │
└────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────┐
│ PAGE HEADER                                                     │
│                                                                 │
│ Accomplished Reports                                            │
│ View finished tasks by all ICT staff members with monthly      │
│ and yearly filters.                                            │
└────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────┐
│ FILTER SECTION                                                  │
│                                                                 │
│ MONTH               YEAR                                        │
│ [January    ▼]     [2024 ▼]                                   │
│                                                                 │
└────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────┐
│ STAFF TABS                                                      │
│                                                                 │
│ [All Staff 25] [John Doe 8] [Jane Smith 12] [Bob Lee 5]       │
│  ────────────                                                   │
│  (active tab underlined in green)                              │
└────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────┐
│ TABLE WORKSPACE                                                 │
│ ┌────────────────────────────────────────────────────────────┐│
│ │ Accomplished tasks                            [25]          ││
│ │                                      [🔍 Search tasks...]   ││
│ ├────────────────────────────────────────────────────────────┤│
│ │ Reference    Type      Assigned To    Client     Status    ││
│ │ ──────────────────────────────────────────────────────────││
│ │ REQ-2024-001 [ICT]     John Doe      Alice Wong  Completed││
│ │ Service: Hardware                    09<REDACTED_USE_SPARK_RESET_COMMAND>9           ││
│ │                                                             ││
│ │ ID-2024-0123 [ID Req]  Jane Smith    Bob Chen    Released ││
│ │ New ID: Student                      2024-12345            ││
│ │                                                             ││
│ │ REP-2024-045 [Repl]    Bob Lee       Charlie Tan Completed││
│ │ Lost ID: OR-12345                    09876543210           ││
│ │                                                             ││
│ │ ...more rows...                                             ││
│ └────────────────────────────────────────────────────────────┘│
└────────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────────────┐
│ SUMMARY STATISTICS                                              │
│                                                                 │
│ ┌──────────────┐ ┌──────────────┐ ┌──────────────┐           │
│ │      25      │ │      12      │ │       8      │           │
│ │    Total     │ │  ICT Service │ │  ID Requests │           │
│ │ Accomplished │ │   Requests   │ │              │           │
│ └──────────────┘ └──────────────┘ └──────────────┘           │
│                                                                 │
│ ┌──────────────┐                                               │
│ │       5      │                                               │
│ │      ID      │                                               │
│ │ Replacements │                                               │
│ └──────────────┘                                               │
└────────────────────────────────────────────────────────────────┘
```

## Component Descriptions

### 1. Page Header
- **Title:** "Accomplished Reports" (22px, bold)
- **Description:** Subtitle explaining the page purpose
- **Style:** Clean, minimal, matches existing pages

### 2. Filter Section
Located above the staff tabs:

**Month Dropdown:**
- Options: "All Months", January, February, ..., December
- Default: Current month
- Style: Standard select dropdown
- Auto-submits on change

**Year Dropdown:**
- Options: Last 5 years
- Default: Current year
- Style: Standard select dropdown
- Auto-submits on change

### 3. Staff Tabs
Horizontal tab navigation:

**Design:**
- Similar to account tabs in other pages
- Active tab: Green underline (3px), bold text
- Count badges: Circular, shows task count
- All tabs: Light gray background
- Active tab badge: Green background with white text

**Behavior:**
- Clicking a tab filters tasks to that staff member
- "All Staff" tab shows combined tasks
- Preserves month/year filters when switching tabs

### 4. Data Table

**Table Toolbar:**
- Left: "Accomplished tasks" title with count badge
- Right: Search input box

**Table Columns:**

1. **Reference**
   - Main: Request number (bold)
   - Detail: Service type or ID type (smaller, gray)

2. **Type**
   - Badge format
   - Blue: ICT Service
   - Purple: ID Request
   - Yellow: ID Replacement

3. **Assigned To**
   - Main: Staff username
   - Detail: "Assigned by: [username]"

4. **Client/Student**
   - Main: Name
   - Detail: Contact number or student number

5. **Office/Campus**
   - Single line

6. **Status**
   - Chip format
   - Green: Completed, Released
   - Red: Rejected, Cancelled

7. **Assigned Date**
   - Main: Date (MMM DD, YYYY)
   - Detail: Time (HH:MM AM/PM)

8. **Completed Date**
   - Main: Date (MMM DD, YYYY)
   - Detail: Time (HH:MM AM/PM)

**Table Features:**
- Sortable columns
- Searchable (instant filter)
- Hover effect on rows
- Responsive: Horizontal scroll on mobile
- Empty state: Shows message when no data

### 5. Summary Statistics

**Layout:**
- Grid of 4 cards (responsive to 1 column on mobile)
- Gradient background (green theme)
- White text

**Each Card Shows:**
- Large number (2rem, bold)
- Label below (0.875rem)

**Card Types:**
1. Total Accomplished Tasks
2. ICT Service Requests count
3. ID Requests count
4. ID Replacements count

### 6. Color Coding System

**Task Type Badges:**
```
ICT Service    → Blue background (#dbeafe) with dark blue text (#1e40af)
ID Request     → Purple background (#e0e7ff) with dark purple text (#4338ca)
ID Replacement → Yellow background (#fef3c7) with dark yellow text (#92400e)
```

**Status Chips:**
```
Completed → Green (mint background, forest text)
Released  → Green (mint background, forest text)
Rejected  → Red (light red background, dark red text)
Cancelled → Red (light red background, dark red text)
```

## Responsive Behavior

### Desktop (> 900px)
- Full width layout (max 1320px)
- All columns visible
- Side-by-side filters
- Multi-column statistics grid

### Tablet (641px - 900px)
- Adjusted column widths
- Horizontal scroll for table if needed
- 2-column statistics grid

### Mobile (≤ 640px)
- Horizontal scroll for tabs
- Stacked filters
- Full horizontal scroll for table
- Single column statistics
- Reduced padding and font sizes

## Interaction Flow

### Initial Load
1. Page loads with:
   - All staff selected
   - Current month selected
   - Current year selected
2. Tasks for current month displayed
3. Statistics calculated and shown

### Changing Filters
1. User selects different month/year
2. Form auto-submits
3. Page reloads with filtered data
4. Selected staff tab preserved
5. Statistics recalculated

### Switching Staff Tabs
1. User clicks a staff tab
2. URL updates with staff parameter
3. Page reloads showing only that staff's tasks
4. Month and year filters preserved
5. Tab count badges remain the same

### Searching
1. User types in search box
2. Table filters instantly (client-side)
3. No page reload
4. Search works across all visible columns

## Empty States

### No Tasks Found
```
┌────────────────────────────────────────────────┐
│                                                 │
│        No accomplished tasks found for          │
│        [Staff Name] in [Month] [Year].         │
│                                                 │
└────────────────────────────────────────────────┘
```

### No Statistics (when no data)
- Statistics section hidden entirely
- Only table with empty message shown

## Animation & Transitions
- Smooth fade-in on page load
- Hover effects on tabs (opacity change)
- Smooth color transition on table row hover
- No heavy animations to maintain performance

## Accessibility Features
- Proper ARIA labels on navigation
- Semantic HTML structure
- Keyboard navigation support
- High contrast text for readability
- Screen reader friendly
- Focus indicators on interactive elements

## Print Layout
When printing (Ctrl+P):
- Navigation hidden
- Filters shown (selected values)
- Table optimized for paper
- Statistics visible
- Page breaks handled gracefully
