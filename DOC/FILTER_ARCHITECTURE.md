# Filter UI Architecture

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    USER INTERFACE                            │
│  ┌───────────────────────────────────────────────────────┐  │
│  │         Accomplished Reports / Tasks Monitoring        │  │
│  │                                                        │  │
│  │  ┌──────────────────────────────────────────────┐    │  │
│  │  │        Filter Bar Component                   │    │  │
│  │  │  ┌────────┐ ┌────────┐ ┌────────┐ ┌──────┐ │    │  │
│  │  │  │ Type ▼ │ │Assign▼ │ │Office▼ │ │Status│ │    │  │
│  │  │  └────────┘ └────────┘ └────────┘ └──────┘ │    │  │
│  │  │  [Filter] [Reset]    X shown               │    │  │
│  │  └──────────────────────────────────────────────┘    │  │
│  │                                                        │  │
│  │  ┌──────────────────────────────────────────────┐    │  │
│  │  │        Table Toolbar                          │    │  │
│  │  │  🔍 Search...                     X records   │    │  │
│  │  └──────────────────────────────────────────────┘    │  │
│  │                                                        │  │
│  │  ┌──────────────────────────────────────────────┐    │  │
│  │  │        Data Table                             │    │  │
│  │  │  Reference | Type | Assigned | Client | ...  │    │  │
│  │  │  ────────────────────────────────────────────│    │  │
│  │  │  Row 1 data...                               │    │  │
│  │  │  Row 2 data...                               │    │  │
│  │  │  Row 3 data...                               │    │  │
│  │  └──────────────────────────────────────────────┘    │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Interactions
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    JAVASCRIPT LAYER                          │
│  ┌───────────────────────────────────────────────────────┐  │
│  │              ui-components.js                          │  │
│  │                                                        │  │
│  │  applyTableFilters(table)                            │  │
│  │    ├─ Get filter values from dropdowns              │  │
│  │    ├─ Get search value                              │  │
│  │    ├─ Loop through table rows                       │  │
│  │    ├─ Check each row against filters                │  │
│  │    ├─ Hide/show rows based on match                 │  │
│  │    └─ Update count display                          │  │
│  │                                                        │  │
│  │  Event Listeners:                                     │  │
│  │    • [data-apply-filters] button click              │  │
│  │    • [data-reset-filters] button click              │  │
│  │    • [data-table-search] input change               │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Renders
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    VIEW COMPONENTS                           │
│  ┌───────────────────────────────────────────────────────┐  │
│  │      components/filter_bar.php                        │  │
│  │                                                        │  │
│  │  Receives:                                            │  │
│  │    • tableId                                          │  │
│  │    • ariaLabel                                        │  │
│  │    • summary text                                     │  │
│  │    • count                                            │  │
│  │    • filters array                                    │  │
│  │                                                        │  │
│  │  Renders:                                             │  │
│  │    • <select> for each filter                        │  │
│  │    • data-table-filter="{tableId}"                   │  │
│  │    • data-column="{columnIndex}"                     │  │
│  │    • Filter button (data-apply-filters)              │  │
│  │    • Reset button (data-reset-filters)               │  │
│  │    • Count display (data-filter-count)               │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                              │
│  ┌───────────────────────────────────────────────────────┐  │
│  │      components/table_toolbar.php                     │  │
│  │                                                        │  │
│  │  Renders:                                             │  │
│  │    • Search input (data-table-search)                │  │
│  │    • Count display (data-table-count)                │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Called by
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    VIEW PAGES                                │
│  ┌───────────────────────────────────────────────────────┐  │
│  │    staff/accomplished_reports.php                     │  │
│  │                                                        │  │
│  │  <?= view('components/filter_bar', [                 │  │
│  │      'tableId' => 'accomplished-tasks-table',        │  │
│  │      'filters' => [                                  │  │
│  │          ['label' => 'Type', 'column' => 1, ...],   │  │
│  │          ['label' => 'Assigned To', 'column' => 2,  │  │
│  │          ...                                         │  │
│  │      ]                                               │  │
│  │  ]) ?>                                               │  │
│  │                                                        │  │
│  │  <table id="accomplished-tasks-table">               │  │
│  │      <tr>...</tr>                                    │  │
│  │  </table>                                            │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                              │
│  ┌───────────────────────────────────────────────────────┐  │
│  │    staff/tasks_monitoring.php                         │  │
│  │                                                        │  │
│  │  <?= view('components/filter_bar', [                 │  │
│  │      'tableId' => 'tasks-monitoring-table',          │  │
│  │      'filters' => [                                  │  │
│  │          ['label' => 'Type', 'column' => 1, ...],   │  │
│  │          ['label' => 'Priority', 'column' => 6, ...] │  │
│  │          ...                                         │  │
│  │      ]                                               │  │
│  │  ]) ?>                                               │  │
│  │                                                        │  │
│  │  <table id="tasks-monitoring-table">                 │  │
│  │      <tr>...</tr>                                    │  │
│  │  </table>                                            │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Data from
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                    CONTROLLER LAYER                          │
│  ┌───────────────────────────────────────────────────────┐  │
│  │    AccomplishedReportsController.php                  │  │
│  │                                                        │  │
│  │  public function index()                              │  │
│  │  {                                                    │  │
│  │      $data = [                                        │  │
│  │          'accomplishedTasks' => $tasks,              │  │
│  │          'staffMembers' => $staff,                   │  │
│  │      ];                                               │  │
│  │      return view('staff/accomplished_reports', $data);│  │
│  │  }                                                    │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                              │
│  ┌───────────────────────────────────────────────────────┐  │
│  │    TasksMonitoringController.php                      │  │
│  │                                                        │  │
│  │  public function index()                              │  │
│  │  {                                                    │  │
│  │      $data = [                                        │  │
│  │          'tasks' => $tasks,                          │  │
│  │          'staffMembers' => $staff,                   │  │
│  │      ];                                               │  │
│  │      return view('staff/tasks_monitoring', $data);   │  │
│  │  }                                                    │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

## Data Flow

```
User Action → JavaScript → DOM Manipulation → Visual Update
     │
     ├─ Select Filter       → No action yet
     ├─ Select Another      → No action yet
     ├─ Click [Filter]      → applyTableFilters() → Rows hidden/shown
     └─ Click [Reset]       → Clear all → applyTableFilters() → All shown
```

## Filter Processing Logic

```
applyTableFilters(table):
    1. Get search value from [data-table-search]
    2. Get all filter values from [data-table-filter] selects
    3. For each table row:
        a. Check if row text includes search term (if search active)
        b. Check if row matches all active filters
        c. Hide row if no match, show if match
    4. Count visible rows
    5. Update count displays
```

## Component Communication

```
┌────────────────┐
│  Filter Bar    │
│  Component     │
└────────┬───────┘
         │ Renders with data attributes
         │ • data-table-filter="{tableId}"
         │ • data-column="{index}"
         │ • data-apply-filters="{tableId}"
         │ • data-reset-filters="{tableId}"
         │
         ▼
┌────────────────┐      ┌──────────────┐
│  ui-components │◄─────┤  Table       │
│  .js           │      │  <table>     │
└────────┬───────┘      └──────────────┘
         │ Queries DOM for:
         │ • Filter selects
         │ • Table rows
         │ • Count elements
         │
         ▼
    DOM Updates
    (Rows hidden/shown)
```

## Column Index Mapping

### Accomplished Reports Table
```
Column 0: Reference
Column 1: Type              ← Type filter targets this
Column 2: Assigned To       ← Assigned To filter targets this
Column 3: Client / Student
Column 4: Office / Campus   ← Office filter targets this
Column 5: Status            ← Status filter targets this
Column 6: Assigned Date
Column 7: Completed Date
```

### Tasks Monitoring Table
```
Column 0: Reference
Column 1: Type              ← Type filter targets this
Column 2: Assigned To       ← Assigned To filter targets this
Column 3: Client / Student
Column 4: Office / Campus   ← Office filter targets this
Column 5: Status            ← Status filter targets this
Column 6: Priority          ← Priority filter targets this
Column 7: Assigned Date
Column 8: Last Updated
```

## Filter Configuration Structure

```php
[
    'label' => 'Filter Label',          // Display name
    'column' => 2,                       // Table column index
    'exact' => false,                    // Optional: exact match vs contains
    'options' => [                       // Dropdown options
        ['value' => '', 'label' => 'All...'],
        ['value' => 'option1', 'label' => 'Option 1'],
        ['value' => 'option2', 'label' => 'Option 2'],
    ]
]
```

## Event Flow Diagram

```
User Interaction
        │
        ├─ Change Filter Dropdown
        │       │
        │       └─ (No action, waiting for Filter click)
        │
        ├─ Click [Filter] Button
        │       │
        │       ├─ Trigger click event
        │       ├─ Find button[data-apply-filters="{tableId}"]
        │       ├─ Call applyTableFilters(table)
        │       ├─ Loop through rows
        │       ├─ Check each filter condition
        │       ├─ Update row.hidden property
        │       └─ Update count displays
        │
        ├─ Click [Reset] Button
        │       │
        │       ├─ Trigger click event
        │       ├─ Find button[data-reset-filters="{tableId}"]
        │       ├─ Set all filter selects to ""
        │       ├─ Clear search input (if exists)
        │       ├─ Call applyTableFilters(table)
        │       └─ Show all rows
        │
        └─ Type in Search Box
                │
                ├─ Trigger input event
                ├─ Find input[data-table-search="{tableId}"]
                ├─ Call applyTableFilters(table)
                ├─ Check search + filters together
                └─ Update visible rows
```

## State Management

```
Filter State (Client-side only):
    • No URL parameters
    • No session storage
    • No cookies
    • Pure DOM state
    
    State = Select element values + Search input value
    
    Reset = Set all select.value = "" and input.value = ""
```

## Advantages of This Architecture

1. **Separation of Concerns**
   - Views define structure and data
   - Components handle rendering
   - JavaScript handles behavior
   - Controllers provide data

2. **Reusability**
   - filter_bar component used by multiple pages
   - ui-components.js works with all tables
   - Same pattern for all list views

3. **Maintainability**
   - One place to update filter logic
   - One place to update filter UI
   - Clear data flow
   - Easy to debug

4. **Performance**
   - Client-side filtering (no server roundtrip)
   - DOM queries cached
   - Minimal reflows
   - Instant feedback

5. **Scalability**
   - Easy to add new filters
   - Easy to add new pages
   - Works with any table size
   - No server load

## Dependencies

```
User Pages
    └── filter_bar Component
    └── table_toolbar Component
    └── ui-components.js
            └── Modern JavaScript (ES6+)
            └── DOM APIs
            └── Event Delegation
```

## Browser Compatibility

- Modern browsers (Chrome, Firefox, Edge, Safari)
- ES6+ JavaScript features
- CSS Grid/Flexbox
- No IE11 support required

## Future Enhancements

Possible architecture additions:
- State persistence (localStorage)
- URL parameter sync
- Advanced filter operators (>, <, between)
- Filter presets
- Export filtered data
- Filter analytics
