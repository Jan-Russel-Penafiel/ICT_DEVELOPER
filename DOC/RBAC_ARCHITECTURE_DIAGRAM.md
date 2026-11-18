# RBAC Architecture Diagram

## System Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                         User Interface                           │
│  (ID Queue, Replacements, Resets, Repairs pages)                │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                       Controllers                                │
│  IdController, RepairsController, AccountsController            │
│                                                                   │
│  • Check if user is chairperson (is_chairperson())              │
│  • Get department staff IDs (staff_get_department_staff_ids())  │
│  • Pass filtering params to services                             │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                         Services                                 │
│  IdManagementService, RepairRequestService, ResetTicketService  │
│                                                                   │
│  • Accept department staff IDs parameter                         │
│  • Pass to models for data retrieval                             │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                          Models                                  │
│  IdRequestModel, RepairRequestModel, ResetRequestModel          │
│                                                                   │
│  • Build SQL query with department filtering                     │
│  • Apply WHERE clause based on user role                         │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                        Database                                  │
│  • id_requests         • repair_requests                         │
│  • reset_requests      • task_assignments                        │
│  • staff_profiles      • users                                   │
└─────────────────────────────────────────────────────────────────┘
```

## Request Flow by Role

### MIT Chairperson Request Flow

```
MIT Chairperson Login
         ↓
    Controller
         ↓
    is_chairperson() → true
         ↓
    staff_get_department_staff_ids() 
         ↓
    Returns: [5, 12, 18, 23] ← MIT staff user IDs
         ↓
    Pass to Service
         ↓
    Pass to Model
         ↓
    SQL Query:
    WHERE assigned_to_user_id IS NULL 
       OR assigned_to_user_id IN (5, 12, 18, 23)
         ↓
    Returns:
    ┌─────────────────────────────────┐
    │ • Unassigned Request 1          │
    │ • Unassigned Request 2          │
    │ • Alice's Task (MIT)            │
    │ • Bob's Task (MIT)              │
    │ • Charlie's Task (MIT)          │
    └─────────────────────────────────┘
         ↓
    Display to MIT Chairperson
```

### MIS Chairperson Request Flow

```
MIS Chairperson Login
         ↓
    Controller
         ↓
    is_chairperson() → true
         ↓
    staff_get_department_staff_ids() 
         ↓
    Returns: [7, 9, 15, 20] ← MIS staff user IDs
         ↓
    Pass to Service
         ↓
    Pass to Model
         ↓
    SQL Query:
    WHERE assigned_to_user_id IS NULL 
       OR assigned_to_user_id IN (7, 9, 15, 20)
         ↓
    Returns:
    ┌─────────────────────────────────┐
    │ • Unassigned Request 1          │
    │ • Unassigned Request 2          │
    │ • Diana's Task (MIS)            │
    │ • Edward's Task (MIS)           │
    └─────────────────────────────────┘
         ↓
    Display to MIS Chairperson
```

### Regular Staff Request Flow

```
Staff Member Login (Alice)
         ↓
    Controller
         ↓
    is_chairperson() → false
         ↓
    staff_filter_user_id() → 5 (Alice's ID)
         ↓
    departmentStaffIds → null
         ↓
    Pass to Service
         ↓
    Pass to Model
         ↓
    SQL Query:
    WHERE assigned_to_user_id = 5
         ↓
    Returns:
    ┌─────────────────────────────────┐
    │ • Alice's Task 1                │
    │ • Alice's Task 2                │
    └─────────────────────────────────┘
         ↓
    Display to Alice
```

### Admin/Director Request Flow

```
Admin Login
         ↓
    Controller
         ↓
    is_chairperson() → false
         ↓
    staff_filter_user_id() → null
         ↓
    departmentStaffIds → null
         ↓
    Pass to Service
         ↓
    Pass to Model
         ↓
    SQL Query:
    (No WHERE clause - see all)
         ↓
    Returns:
    ┌─────────────────────────────────┐
    │ • All Unassigned Requests       │
    │ • All MIT Staff Tasks           │
    │ • All MIS Staff Tasks           │
    │ • All Other Tasks               │
    └─────────────────────────────────┘
         ↓
    Display to Admin
```

## Database Relationship Diagram

```
┌──────────────┐         ┌──────────────────┐         ┌───────────────┐
│    users     │         │  staff_profiles  │         │  id_requests  │
├──────────────┤         ├──────────────────┤         ├───────────────┤
│ id (PK)      │◄────────│ user_id (FK)     │         │ id (PK)       │
│ username     │         │ department       │         │ reference_no  │
│ email        │         │   - MIT          │         │ student_id    │
└──────────────┘         │   - MIS          │         │ status        │
       │                 │ campus_id        │         └───────┬───────┘
       │                 │ supervisor_id    │                 │
       │                 └──────────────────┘                 │
       │                                                      │
       │                                                      │
       │                 ┌──────────────────┐                │
       │                 │ task_assignments │                │
       │                 ├──────────────────┤                │
       └─────────────────┤ assigned_to_user │                │
                         │   _id (FK)       │◄───────────────┘
                         │ request_id (FK)  │
                         │ request_type     │
                         │ assigned_at      │
                         └──────────────────┘
```

## RBAC Filter Logic Flow

```
┌─────────────────────────────────────────────────────────────┐
│                   Request Filtering Logic                    │
└─────────────────────────────────────────────────────────────┘
                            │
                            ▼
                    ┌───────────────┐
                    │   Get User    │
                    │     Role      │
                    └───────┬───────┘
                            │
        ┌───────────────────┼───────────────────┐
        │                   │                   │
        ▼                   ▼                   ▼
┌───────────────┐   ┌──────────────┐   ┌──────────────┐
│ Chairperson?  │   │   Staff?     │   │Admin/Director│
└───────┬───────┘   └──────┬───────┘   └──────┬───────┘
        │                  │                   │
        ▼                  ▼                   ▼
┌───────────────┐   ┌──────────────┐   ┌──────────────┐
│Get Department │   │Get User's Own│   │   No Filter  │
│  Staff IDs    │   │      ID      │   │  (See All)   │
└───────┬───────┘   └──────┬───────┘   └──────┬───────┘
        │                  │                   │
        ▼                  ▼                   ▼
┌───────────────┐   ┌──────────────┐   ┌──────────────┐
│ Filter:       │   │ Filter:      │   │ Filter:      │
│ Unassigned OR │   │ Assigned to  │   │ None         │
│ Dept Staff    │   │ User ID      │   │ (All tasks)  │
└───────┬───────┘   └──────┬───────┘   └──────┬───────┘
        │                  │                   │
        └──────────────────┴───────────────────┘
                            │
                            ▼
                ┌───────────────────────┐
                │  Apply SQL WHERE      │
                │  Clause and Execute   │
                └───────────────────────┘
```

## Department Separation Visual

```
┌─────────────────────────────────────────────────────────────────┐
│                         All Requests                             │
│                                                                   │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐             │
│  │ Unassigned  │  │ Unassigned  │  │ Unassigned  │             │
│  │  Request 1  │  │  Request 2  │  │  Request 3  │             │
│  └─────────────┘  └─────────────┘  └─────────────┘             │
│                                                                   │
│  ┌─────────────────────────────┐  ┌─────────────────────────┐  │
│  │      MIT Department         │  │     MIS Department      │  │
│  ├─────────────────────────────┤  ├─────────────────────────┤  │
│  │ Alice's Task    (User ID 5) │  │ Diana's Task (User ID 7)│  │
│  │ Bob's Task      (User ID 12)│  │ Edward's Task (User ID 9│  │
│  │ Charlie's Task  (User ID 18)│  │ Frank's Task (User ID 15│  │
│  └─────────────────────────────┘  └─────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

### MIT Chairperson View

```
┌─────────────────────────────────────────────────────────────────┐
│                   MIT Chairperson Sees:                          │
│                                                                   │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐             │
│  │ Unassigned  │  │ Unassigned  │  │ Unassigned  │             │
│  │  Request 1  │  │  Request 2  │  │  Request 3  │             │
│  └─────────────┘  └─────────────┘  └─────────────┘             │
│                                                                   │
│  ┌─────────────────────────────┐  ╔═════════════════════════╗  │
│  │      MIT Department         │  ║    MIS Department       ║  │
│  ├─────────────────────────────┤  ║    (HIDDEN)             ║  │
│  │ Alice's Task    (User ID 5) │  ║                         ║  │
│  │ Bob's Task      (User ID 12)│  ║                         ║  │
│  │ Charlie's Task  (User ID 18)│  ║                         ║  │
│  └─────────────────────────────┘  ╚═════════════════════════╝  │
└─────────────────────────────────────────────────────────────────┘
```

### MIS Chairperson View

```
┌─────────────────────────────────────────────────────────────────┐
│                   MIS Chairperson Sees:                          │
│                                                                   │
│  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐             │
│  │ Unassigned  │  │ Unassigned  │  │ Unassigned  │             │
│  │  Request 1  │  │  Request 2  │  │  Request 3  │             │
│  └─────────────┘  └─────────────┘  └─────────────┘             │
│                                                                   │
│  ╔═════════════════════════════╗  ┌─────────────────────────┐  │
│  ║     MIT Department          ║  │     MIS Department      │  │
│  ║     (HIDDEN)                ║  ├─────────────────────────┤  │
│  ║                             ║  │ Diana's Task (User ID 7)│  │
│  ║                             ║  │ Edward's Task (User ID 9│  │
│  ║                             ║  │ Frank's Task (User ID 15│  │
│  ╚═════════════════════════════╝  └─────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

### Staff Member (Alice) View

```
┌─────────────────────────────────────────────────────────────────┐
│                      Alice (Staff) Sees:                         │
│                                                                   │
│  ╔═════════════╗  ╔═════════════╗  ╔═════════════╗             │
│  ║ Unassigned  ║  ║ Unassigned  ║  ║ Unassigned  ║             │
│  ║  (HIDDEN)   ║  ║  (HIDDEN)   ║  ║  (HIDDEN)   ║             │
│  ╚═════════════╝  ╚═════════════╝  ╚═════════════╝             │
│                                                                   │
│  ╔═════════════════════════════╗  ╔═════════════════════════╗  │
│  ║     MIT Department          ║  ║    MIS Department       ║  │
│  ║                             ║  ║    (HIDDEN)             ║  │
│  ║ ┌─────────────────────────┐ ║  ║                         ║  │
│  ║ │ Alice's Task (VISIBLE)  │ ║  ║                         ║  │
│  ║ └─────────────────────────┘ ║  ║                         ║  │
│  ║ Bob's Task    (HIDDEN)      ║  ║                         ║  │
│  ║ Charlie's Task (HIDDEN)     ║  ║                         ║  │
│  ╚═════════════════════════════╝  ╚═════════════════════════╝  │
└─────────────────────────────────────────────────────────────────┘
```

## Code Flow Sequence Diagram

```
User          Controller        Helper           Model          Database
 │                │                │                │                │
 │   Login        │                │                │                │
 ├───────────────>│                │                │                │
 │                │                │                │                │
 │                │  Check Role    │                │                │
 │                ├───────────────>│                │                │
 │                │                │                │                │
 │                │ is_chairperson()                │                │
 │                │<───────────────┤                │                │
 │                │   Returns true │                │                │
 │                │                │                │                │
 │                │ get_dept_staff_ids()            │                │
 │                ├───────────────>│                │                │
 │                │                │   Query        │                │
 │                │                ├───────────────>│                │
 │                │                │                │   SELECT *     │
 │                │                │                ├───────────────>│
 │                │                │                │   staff_IDs    │
 │                │                │                │<───────────────┤
 │                │                │   [5,12,18]    │                │
 │                │                │<───────────────┤                │
 │                │   [5,12,18]    │                │                │
 │                │<───────────────┤                │                │
 │                │                │                │                │
 │                │   Call Service │                │                │
 │                │   with IDs     │                │                │
 │                ├───────────────────────────────>│                │
 │                │                │                │                │
 │                │                │                │ Build Query:   │
 │                │                │                │ WHERE          │
 │                │                │                │   unassigned   │
 │                │                │                │   OR IN(...)   │
 │                │                │                ├───────────────>│
 │                │                │                │   Results      │
 │                │                │                │<───────────────┤
 │                │   Filtered     │                │                │
 │                │   Results      │                │                │
 │                │<───────────────────────────────┤                │
 │                │                │                │                │
 │   Display Page │                │                │                │
 │<───────────────┤                │                │                │
 │                │                │                │                │
```

## Helper Function Decision Tree

```
                    staff_filter_user_id()
                            │
                            ▼
                ┌───────────────────────┐
                │ Check if user should  │
                │ filter by assignment  │
                └───────────┬───────────┘
                            │
        ┌───────────────────┼───────────────────┐
        │                   │                   │
        ▼                   ▼                   ▼
    ┌───────┐         ┌─────────┐        ┌─────────┐
    │ Admin │         │ Director│        │Chairpers│
    └───┬───┘         └────┬────┘        └────┬────┘
        │                  │                  │
        │                  │                  │
        └──────────────────┴──────────────────┘
                            │
                            ▼
                        Return NULL
                (No filtering - see all)

                           VS

                 staff_get_department_staff_ids()
                            │
                            ▼
                ┌───────────────────────┐
                │  Is user chairperson? │
                └───────────┬───────────┘
                            │
                    ┌───────┴───────┐
                    │               │
                    ▼               ▼
                ┌──────┐        ┌──────┐
                │ MIT  │        │ MIS  │
                │Chair │        │Chair │
                └──┬───┘        └───┬──┘
                   │                │
                   ▼                ▼
            ┌──────────┐      ┌──────────┐
            │Query MIT │      │Query MIS │
            │Staff IDs │      │Staff IDs │
            └────┬─────┘      └────┬─────┘
                 │                 │
                 ▼                 ▼
         [5, 12, 18, 23]   [7, 9, 15, 20]
```

## Summary Visual

```
╔════════════════════════════════════════════════════════════════╗
║                    RBAC IMPLEMENTATION                          ║
╠════════════════════════════════════════════════════════════════╣
║                                                                 ║
║  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐        ║
║  │ MIT Chair    │  │ MIS Chair    │  │ ICT Staff    │        ║
║  ├──────────────┤  ├──────────────┤  ├──────────────┤        ║
║  │ ✅ Unassigned│  │ ✅ Unassigned│  │ ❌ Unassigned│        ║
║  │ ✅ MIT Tasks │  │ ✅ MIS Tasks │  │ ✅ Own Tasks │        ║
║  │ ❌ MIS Tasks │  │ ❌ MIT Tasks │  │ ❌ Others    │        ║
║  └──────────────┘  └──────────────┘  └──────────────┘        ║
║                                                                 ║
║  ┌──────────────────────────────────────────────────┐         ║
║  │              Admin / ICT Director                 │         ║
║  ├──────────────────────────────────────────────────┤         ║
║  │           ✅ See Everything (No Filter)          │         ║
║  └──────────────────────────────────────────────────┘         ║
║                                                                 ║
╚════════════════════════════════════════════════════════════════╝
```

---

**Status**: Implementation Complete  
**Version**: 1.0  
**Last Updated**: January 2025

