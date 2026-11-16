# Email Notification Flow Diagram

## System Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    USER ACTIONS (Triggers)                       │
└─────────────────────────────────────────────────────────────────┘
                               │
                ┌──────────────┼──────────────┐
                │              │              │
                ▼              ▼              ▼
         ┌──────────┐   ┌──────────┐   ┌──────────┐
         │ Assign   │   │  Update  │   │  Route   │
         │  Task    │   │  Status  │   │   Task   │
         └──────────┘   └──────────┘   └──────────┘
                │              │              │
                └──────────────┼──────────────┘
                               ▼
         ┌─────────────────────────────────────────┐
         │      NotificationModel Methods          │
         │  - createAssignmentNotification()       │
         │  - createStatusUpdateNotification()     │
         └─────────────────────────────────────────┘
                               │
                    ┌──────────┴──────────┐
                    ▼                     ▼
         ┌─────────────────┐   ┌──────────────────────┐
         │   Database      │   │  sendEmailNotification() │
         │   INSERT        │   │  (private method)     │
         │  notifications  │   └──────────────────────┘
         └─────────────────┘              │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │   Get User Email     │
                    │          │   from Shield        │
                    │          └──────────────────────┘
                    │                     │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │    EmailService      │
                    │          │  - sendAssignment    │
                    │          │  - sendStatusUpdate  │
                    │          │  - sendTaskRouted    │
                    │          └──────────────────────┘
                    │                     │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │  Build HTML Email    │
                    │          │  Template            │
                    │          └──────────────────────┘
                    │                     │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │  CodeIgniter Email   │
                    │          │  Library             │
                    │          └──────────────────────┘
                    │                     │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │   SMTP Server        │
                    │          │   (Gmail, etc.)      │
                    │          └──────────────────────┘
                    │                     │
                    │                     ▼
                    │          ┌──────────────────────┐
                    │          │   User's Email       │
                    │          │   Inbox              │
                    │          └──────────────────────┘
                    │                     │
                    ▼                     ▼
         ┌──────────────────────────────────────────┐
         │           USER RECEIVES                   │
         │  ✓ In-App Notification (Bell Icon)       │
         │  ✓ Email Notification (Inbox)            │
         └──────────────────────────────────────────┘
```

## Flow 1: Task Assignment (Superuser → Staff)

```
Chairperson (MIS/MIT)
         │
         │ 1. Assigns task via queue page
         ▼
┌────────────────────────┐
│ TaskManagerService     │
│ assignTask()           │
└────────────────────────┘
         │
         │ 2. Creates assignment record
         ▼
┌────────────────────────┐
│ NotificationModel      │
│ createAssignment       │
│ Notification()         │
└────────────────────────┘
         │
    ┌────┴────┐
    │         │
    ▼         ▼
┌────────┐ ┌──────────────────────┐
│Database│ │ sendEmailNotification()│
│ INSERT │ │ - Get staff email    │
└────────┘ │ - EmailService       │
           │ - sendAssignment()   │
           └──────────────────────┘
                    │
                    ▼
           ┌──────────────────┐
           │ SMTP → Staff     │
           │ Email Inbox      │
           └──────────────────┘
                    │
                    ▼
           Staff Member Notified:
           ✉ Email: "New Task Assigned"
           🔔 In-app: Bell badge +1
```

## Flow 2: Status Update (Staff → Superuser)

```
Staff Member
         │
         │ 1. Updates task status
         ▼
┌────────────────────────┐
│ StatusTransitionService│
│ transition()           │
└────────────────────────┘
         │
         │ 2. Updates status in DB
         ▼
┌────────────────────────┐
│ notifySupervisorOn     │
│ StatusUpdate()         │
└────────────────────────┘
         │
         │ 3. Gets assignment & supervisor
         ▼
┌────────────────────────┐
│ NotificationModel      │
│ createStatusUpdate     │
│ Notification()         │
└────────────────────────┘
         │
    ┌────┴────┐
    │         │
    ▼         ▼
┌────────┐ ┌──────────────────────┐
│Database│ │ sendEmailNotification()│
│ INSERT │ │ - Get supervisor email│
└────────┘ │ - EmailService        │
           │ - sendStatusUpdate()  │
           └───────────────────────┘
                    │
                    ▼
           ┌──────────────────┐
           │ SMTP → Supervisor│
           │ Email Inbox      │
           └──────────────────┘
                    │
                    ▼
           Chairperson Notified:
           ✉ Email: "Task Status Updated"
           🔔 In-app: Bell badge +1
```

## Flow 3: Task Routing (Staff → Staff)

```
Staff Member A
         │
         │ 1. Routes task to Staff B
         ▼
┌────────────────────────┐
│ MyTaskController       │
│ routeTask()            │
└────────────────────────┘
         │
         │ 2. Creates new assignment
         ▼
┌────────────────────────┐
│ TaskManagerService     │
│ assignTask()           │
└────────────────────────┘
         │
         │ 3. With routing flag
         ▼
┌────────────────────────┐
│ NotificationModel      │
│ createAssignment       │
│ Notification()         │
└────────────────────────┘
         │
    ┌────┴────┐
    │         │
    ▼         ▼
┌────────┐ ┌──────────────────────┐
│Database│ │ sendEmailNotification()│
│ INSERT │ │ - Get Staff B email  │
└────────┘ │ - EmailService       │
           │ - sendTaskRouted()   │
           └──────────────────────┘
                    │
                    ▼
           ┌──────────────────┐
           │ SMTP → Staff B   │
           │ Email Inbox      │
           └──────────────────┘
                    │
                    ▼
           Staff Member B Notified:
           ✉ Email: "Task Routed to You"
           🔔 In-app: Bell badge +1
```

## Error Handling Flow

```
┌──────────────────────┐
│ User Action Trigger  │
└──────────────────────┘
           │
           ▼
┌──────────────────────┐
│ NotificationModel    │
│ try {                │
│   sendEmail()        │
│ }                    │
└──────────────────────┘
           │
      ┌────┴────┐
      │         │
 SUCCESS?    FAILURE?
      │         │
      ▼         ▼
┌─────────┐ ┌──────────────────┐
│ Email   │ │ catch Exception  │
│ Sent ✓  │ │ - Log error      │
└─────────┘ │ - Continue       │
            │ - No crash       │
            └──────────────────┘
                    │
                    ▼
            ┌───────────────────┐
            │ In-app notification│
            │ STILL WORKS ✓      │
            └───────────────────┘
```

## Email Service Internal Flow

```
┌──────────────────────────────────┐
│ EmailService                     │
│ sendXXXNotification()            │
└──────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────┐
│ buildXXXEmailBody()              │
│ - HTML template                  │
│ - Insert data                    │
│ - Format content                 │
└──────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────┐
│ sendEmail()                      │
│ - Set recipient                  │
│ - Set subject                    │
│ - Set message                    │
└──────────────────────────────────┘
            │
            ▼
┌──────────────────────────────────┐
│ CodeIgniter Email Library        │
│ - Connect to SMTP                │
│ - Authenticate                   │
│ - Send via TLS                   │
└──────────────────────────────────┘
            │
       ┌────┴────┐
  SUCCESS     FAILURE
       │         │
       ▼         ▼
┌─────────┐ ┌──────────┐
│ Log     │ │ Log      │
│ Success │ │ Error    │
└─────────┘ └──────────┘
```

## Data Flow

```
┌─────────────────────────────────────────────────────┐
│                  User Action                        │
└─────────────────────────────────────────────────────┘
                        │
                        ▼
┌─────────────────────────────────────────────────────┐
│              Gather Notification Data                │
│  - Request No, Client Name, Office, Status, etc.    │
└─────────────────────────────────────────────────────┘
                        │
            ┌───────────┴───────────┐
            ▼                       ▼
┌────────────────────┐   ┌─────────────────────┐
│   notifications    │   │   auth_identities   │
│   table            │   │   table             │
│                    │   │                     │
│ - user_id          │   │ - user_id           │
│ - type             │   │ - secret (email)    │
│ - request_id       │   │                     │
│ - message          │   └─────────────────────┘
│ - data (JSON)      │              │
│ - is_read          │              │
└────────────────────┘              │
            │                       │
            │    Retrieve Email     │
            │◄──────────────────────┘
            │
            ▼
┌─────────────────────────────────────────────────────┐
│                 Build Email Content                  │
│  Template Type:                                     │
│  - Assignment → Blue header, task details          │
│  - Status Update → Green header, status badge      │
│  - Task Routed → Teal header, routing info         │
└─────────────────────────────────────────────────────┘
            │
            ▼
┌─────────────────────────────────────────────────────┐
│                   Send via SMTP                      │
│  smtp.gmail.com:587 with TLS                        │
└─────────────────────────────────────────────────────┘
            │
            ▼
┌─────────────────────────────────────────────────────┐
│                   User Receives                      │
│  📧 Email in inbox                                   │
│  🔔 In-app notification                              │
└─────────────────────────────────────────────────────┘
```

## Configuration Flow

```
┌──────────────────┐
│  .env file       │
│                  │
│ email.SMTPHost   │
│ email.SMTPUser   │
│ email.SMTPPass   │
│ email.SMTPPort   │
│ email.fromEmail  │
│ email.fromName   │
└──────────────────┘
         │
         │ Loaded at runtime
         ▼
┌──────────────────┐
│ Email Config     │
│ __construct()    │
│ - env('email.*') │
└──────────────────┘
         │
         │ Used by
         ▼
┌──────────────────┐
│ EmailService     │
│ - config('Email')│
└──────────────────┘
         │
         │ Sends via
         ▼
┌──────────────────┐
│ SMTP Server      │
│ (Gmail, etc.)    │
└──────────────────┘
```

## User Role Flow

```
┌─────────────────────────────────────────────────────┐
│                    SUPERUSER                         │
│              (Chairperson MIS/MIT)                   │
└─────────────────────────────────────────────────────┘
     │                                    ▲
     │ Assigns Task                       │ Receives Email
     │ (outgoing)                         │ (incoming)
     ▼                                    │
┌──────────────────┐              ┌─────────────────┐
│ STAFF MEMBER     │──────────────│ Updates Status  │
│                  │ (incoming)   │ (outgoing)      │
└──────────────────┘              └─────────────────┘
     │                                    
     │ Routes Task                        
     │ (outgoing)                         
     ▼                                    
┌──────────────────┐              
│ OTHER STAFF      │              
│ MEMBER           │              
└──────────────────┘              
```

## Complete Lifecycle

```
1. User Action
   │
   ├─► Create/Update Database Record
   │
   ├─► Log to status_log/assignment_history
   │
   ├─► Create In-App Notification
   │   └─► Insert into notifications table
   │       └─► User sees bell badge
   │
   └─► Send Email Notification
       ├─► Get user email from Shield
       ├─► Build HTML email template
       ├─► Send via SMTP
       └─► User receives email in inbox

Result: User notified via TWO channels
        ✓ In-app (immediate when logged in)
        ✓ Email (immediate even if logged out)
```

## Summary

- **3 Trigger Points:** Assign, Update Status, Route Task
- **2 Notification Channels:** In-app + Email
- **3 User Roles:** Superuser (Chairperson), Staff, Other Staff
- **4 Request Types:** Repair, ID Request, Replacement, Reset
- **100% Non-Blocking:** Email failures don't break the system
- **Complete Logging:** All actions logged for debugging

---

**Visual Key:**
- `│` = Sequential flow
- `┌─┐` = Component/Process box
- `▼` = Direction of flow
- `├─┤` = Branch/Split
- `✓` = Success indicator
- `✉` = Email notification
- `🔔` = In-app notification
