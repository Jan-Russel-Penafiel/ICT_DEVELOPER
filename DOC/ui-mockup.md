# UI Mockup: Completed Tasks Filter & Print Feature

## Before (Original Completed Tasks Tab)

```
╔══════════════════════════════════════════════════════════════╗
║  My Tasks                                                    ║
║  Manage your assigned tasks and route them to fellow staff  ║
╠══════════════════════════════════════════════════════════════╣
║  All Tasks | ICT Service | ID Queue | Lost-ID | [Completed] ║
╠══════════════════════════════════════════════════════════════╣
║                                                              ║
║  [Search tasks...]                     [Completed Tasks: 25] ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │ Ref. | Type | Client | Office | Status | Date | Actions │ ║
║  ├────────────────────────────────────────────────────────┤ ║
║  │ REQ-001 | ICT | John  | Main   | Done  | Jan 15 | ...  │ ║
║  │ REQ-002 | ID  | Mary  | Branch | Done  | Jan 14 | ...  │ ║
║  └────────────────────────────────────────────────────────┘ ║
╚══════════════════════════════════════════════════════════════╝
```

## After (Enhanced Completed Tasks Tab)

```
╔══════════════════════════════════════════════════════════════╗
║  My Tasks                                                    ║
║  Manage your assigned tasks and route them to fellow staff  ║
╠══════════════════════════════════════════════════════════════╣
║  All Tasks | ICT Service | ID Queue | Lost-ID | [Completed] ║
╠══════════════════════════════════════════════════════════════╣
║                                                              ║
║  [Search tasks...]                     [Completed Tasks: 25] ║
║  ┌──────────────────────────────────────────────────────┐  ║
║  │ 🔍 [All Completed ▼]              [🖨️  Print]        │  ║ ← NEW!
║  └──────────────────────────────────────────────────────┘  ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │ Ref. | Type | Client | Office | Status | Date | Actions │ ║
║  ├────────────────────────────────────────────────────────┤ ║
║  │ REQ-001 | ICT | John  | Main   | Done  | Jan 15 | ...  │ ║
║  │ REQ-002 | ID  | Mary  | Branch | Done  | Jan 14 | ...  │ ║
║  └────────────────────────────────────────────────────────┘ ║
╚══════════════════════════════════════════════════════════════╝
```

## Filter Dropdown Options

```
┌──────────────────────┐
│ 🔍 All Completed  ▼  │ ← Click to open
└──────────────────────┘

When opened:
┌──────────────────────┐
│ ✓ All Completed      │ ← Currently selected (default)
│   This Week          │ ← Shows tasks from current week
│   This Month         │ ← Shows tasks from current month
└──────────────────────┘
```

## Filter Applied: "This Week"

```
╔══════════════════════════════════════════════════════════════╗
║  [Search tasks...]                     [Completed Tasks: 8]  ║ ← Count updated
║  ┌──────────────────────────────────────────────────────┐  ║
║  │ 🔍 [This Week ▼]                  [🖨️  Print]        │  ║ ← Filter active
║  └──────────────────────────────────────────────────────┘  ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │ Ref. | Type | Client | Office | Status | Date | Actions │ ║
║  ├────────────────────────────────────────────────────────┤ ║
║  │ REQ-008 | ICT | Alice | Main  | Done  | Jan 15 | ...   │ ║ ← This week
║  │ REQ-009 | ID  | Bob   | North | Done  | Jan 14 | ...   │ ║ ← This week
║  │ REQ-010 | ICT | Carol | South | Done  | Jan 13 | ...   │ ║ ← This week
║  └────────────────────────────────────────────────────────┘ ║
║                                                              ║
║  (Older tasks are hidden by the filter)                     ║
╚══════════════════════════════════════════════════════════════╝
```

## Print Preview (When Print Button Clicked)

```
╔══════════════════════════════════════════════════════════════╗
║                My Completed Tasks Report                     ║
║         Generated on January 15, 2025 02:30 PM               ║
║              Filter: This Week's Completed Tasks             ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │ Reference │ Type │ Client │ Office │ Status │ Date     │ ║
║  ├───────────┼──────┼────────┼────────┼────────┼──────────┤ ║
║  │ REQ-008   │ ICT  │ Alice  │ Main   │ Done   │ Jan 15   │ ║
║  │ REQ-009   │ ID   │ Bob    │ North  │ Done   │ Jan 14   │ ║
║  │ REQ-010   │ ICT  │ Carol  │ South  │ Done   │ Jan 13   │ ║
║  └───────────┴──────┴────────┴────────┴────────┴──────────┘ ║
║                                                              ║
║  (No navigation, tabs, or action buttons)                   ║
║  (Clean layout optimized for printing)                      ║
╚══════════════════════════════════════════════════════════════╝
```

## Mobile View (Responsive Design)

```
┌─────────────────────────────┐
│ My Tasks                    │
│ ▼ Tabs (scroll)             │
├─────────────────────────────┤
│ [Search...]    [Count: 25]  │
├─────────────────────────────┤
│ 🔍 [All Completed ▼]        │ ← Full width
├─────────────────────────────┤
│         [🖨️  Print]         │ ← Full width
├─────────────────────────────┤
│ ┌─────────────────────────┐ │
│ │ REQ-001                 │ │
│ │ ICT Service             │ │
│ │ John Doe                │ │
│ │ Done - Jan 15           │ │
│ │ [View] [History]        │ │
│ └─────────────────────────┘ │
│ ┌─────────────────────────┐ │
│ │ REQ-002                 │ │
│ │ ID Request              │ │
│ │ Mary Smith              │ │
│ │ Done - Jan 14           │ │
│ │ [View] [History]        │ │
│ └─────────────────────────┘ │
└─────────────────────────────┘
```

## Interaction Flow

### Filter Interaction
```
1. User Action:          Click dropdown
                              ↓
2. Dropdown Opens:       Shows 3 options
                              ↓
3. User Selects:         "This Week"
                              ↓
4. JavaScript Runs:      Parse dates, filter rows
                              ↓
5. UI Updates:           - Rows show/hide instantly
                         - Count updates (e.g., 25 → 8)
                         - No page reload
```

### Print Interaction
```
1. User Action:          Click Print button
                              ↓
2. JavaScript Updates:   Print header info
                              ↓
3. Browser Opens:        Print dialog
                              ↓
4. CSS Applies:          - Hide UI controls
                         - Show print header
                         - Format table
                              ↓
5. User Prints:          Save as PDF or print to printer
```

## Visual Elements Detail

### Filter Dropdown
```
Style:
- Border: 1px solid #e5e7eb
- Border-radius: 6px
- Padding: 6px 12px
- Font: 13px, semi-bold
- Icon: Filter/funnel icon
- Hover: Border changes to green (#047857)
```

### Print Button
```
Style:
- Border: 1px solid #e5e7eb
- Border-radius: 6px
- Padding: 6px 12px
- Icon: Printer icon (16x16)
- Text: "Print"
- Hover: Background lightens
- Type: Outline button style
```

## Empty States

### No Tasks in Filter
```
╔══════════════════════════════════════════════════════════════╗
║  🔍 [This Week ▼]                  [🖨️  Print]               ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │                                                          │ ║
║  │           No tasks found for the selected period.       │ ║
║  │                                                          │ ║
║  └────────────────────────────────────────────────────────┘ ║
╚══════════════════════════════════════════════════════════════╝
```

### No Completed Tasks at All
```
╔══════════════════════════════════════════════════════════════╗
║  🔍 [All Completed ▼]              [🖨️  Print]               ║
║                                                              ║
║  ┌────────────────────────────────────────────────────────┐ ║
║  │                                                          │ ║
║  │              No completed tasks found.                  │ ║
║  │                                                          │ ║
║  └────────────────────────────────────────────────────────┘ ║
╚══════════════════════════════════════════════════════════════╝
```

## Accessibility Features

1. **Keyboard Navigation**
   - Tab to filter dropdown
   - Arrow keys to navigate options
   - Enter to select
   - Tab to Print button
   - Enter/Space to activate

2. **Screen Reader Support**
   - Proper labels for controls
   - ARIA attributes for dropdown
   - Descriptive button text

3. **Visual Indicators**
   - Focus states on controls
   - Clear selected option
   - Visible count updates

## Color Scheme

```
Primary Green:    #047857 (forest)
Light Green:      #d1fae5 (mint)
Border:           #e5e7eb (line)
Text:             #1f2937 (ink)
Muted Text:       #6b7280 (muted)
Background:       #ffffff (white)
Print Border:     #dddddd (light gray)
```
