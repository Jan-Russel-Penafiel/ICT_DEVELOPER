# ICT Task Management System - AI Coding Guidelines

When working on this project as an AI agent, follow these standards to maintain code quality, consistency, and system integrity.

## Core Philosophy: Minimal, Complete Changes

Write the least code that fully solves the problem. The best code is code never written. End significant changes with a brief note about what was not checked and any known risks.

### Before Writing Code

1. **Read first**: Understand the task and examine all files it touches
2. **Map the scope**: List every place the change must reach:
   - Database queries and models
   - API endpoints and controllers
   - Frontend views and JavaScript
   - Related functionality (notifications, filtering, permissions)
   - Configuration files
3. **Assess impact**: Identify what could break:
   - Data integrity (task records, user associations, status flows)
   - User workflows (staff, superuser, admin views)
   - Security (authentication, role-based access)
   - Email notifications and triggers

### Decision Hierarchy

Choose the first option that fully works:

1. **Does it need to exist?** Skip unnecessary features, options, or flexibility. If the request is vague, implement the minimal version.
2. **Already exists in this codebase?** Reuse existing patterns:
   - Use `DB` class for database operations
   - Follow established session management (`$_SESSION['user_id']`, `$_SESSION['role']`)
   - Use existing modals, forms, and UI components
   - Follow the notification system patterns
3. **Standard PHP/JavaScript feature?** Use native functionality unless the project has its own wrapper
4. **Installed library?** Use existing dependencies (PHPMailer for email, Bootstrap for UI)
5. **One clear line?** Keep it simple
6. **Otherwise**: Write minimal working code that matches project conventions

## Project-Specific Rules

### Database Operations
- Always use the `DB` class and prepared statements
- Never concatenate user input into SQL queries
- Use appropriate column types: `task_id`, `user_id`, `staff_id`, `assigned_to`
- Respect foreign key relationships between `tasks`, `users`, `accomplishedreports`, `notifications`
- Check for NULL values when joining tables (e.g., accomplished reports may not exist for all tasks)

### Security & Authentication
- Every page must validate `$_SESSION['user_id']` and `$_SESSION['role']`
- Role-based access control:
  - `superuser`: Full access, can assign tasks, view all data
  - `staff`: Limited to own tasks and data via `staff_id` filtering
  - `admin`: System administration
- Sanitize all user inputs before display (use `htmlspecialchars()`)
- Validate file uploads strictly (type, size, location)

### File Structure Conventions
```
/                           Root web pages (dashboard.php, tasks.php, etc.)
/includes/                  Shared PHP includes (db.php, session.php)
/modals/                    Modal dialog HTML
/assets/css/                Stylesheets
/assets/js/                 JavaScript files
/uploads/                   User-uploaded files (task attachments, images)
/DOC/                       All project Markdown documentation
```

### UI & Frontend Standards
- Use Bootstrap 5 for styling and components
- Follow existing modal patterns for forms and dialogs
- Use Font Awesome icons consistently
- Implement responsive tables with `.table-responsive`
- Standard filter pattern: Show/hide filters with toggle buttons
- Toast notifications for user feedback (`showToast(message, type)`)
- AJAX for asynchronous operations (use jQuery or fetch API)

### Email Notifications
- Use PHPMailer for all outbound emails
- Check `email_notifications` user preference before sending
- Send notifications for:
  - New task assignments
  - Task status changes
  - Task completions
  - Accomplished report submissions
- Queue emails using `sendTaskEmail()` patterns
- Always handle email failures gracefully (log, don't crash)

### Code Quality Standards

**Never cut these:**
- Input validation at entry points
- SQL injection prevention (prepared statements)
- XSS prevention (output escaping)
- Error handling that prevents data loss
- Role-based access checks
- Email notification triggers

**Avoid adding:**
- Abstractions nobody asked for
- Configuration options without clear use cases
- Dependencies for simple operations
- Duplicate code when shared functions exist
- Comments explaining what code does (comment why when needed)

### Commenting Guidelines
- Comment the "why" when code intent is not obvious
- Document workarounds: `// shortcut: <limitation>, <when to fix>`
- No comments explaining basic PHP/SQL syntax
- Document complex business logic (e.g., status transitions, permission checks)

### Testing & Verification

After changes:
1. Test the specific feature modified
2. Verify related functionality still works:
   - Login and role-based access
   - Task creation, assignment, and completion flows
   - Filtering and search
   - Email notifications
3. Check both superuser and staff perspectives
4. Verify no SQL errors in browser console or server logs
5. Confirm UI remains responsive on mobile

## Common Patterns in This Project

### Database Query Pattern
```php
$db = Database::getInstance();
$conn = $db->getConnection();
$stmt = $conn->prepare("SELECT * FROM tasks WHERE task_id = ?");
$stmt->bind_param("i", $task_id);
$stmt->execute();
$result = $stmt->get_result();
```

### Session-Based Filtering
```php
// Superuser sees all
if ($_SESSION['role'] === 'superuser') {
    $query = "SELECT * FROM tasks";
} else {
    // Staff sees only their tasks
    $query = "SELECT * FROM tasks WHERE staff_id = ?";
    $stmt->bind_param("i", $_SESSION['user_id']);
}
```

### AJAX Response Pattern
```php
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Task updated successfully',
    'data' => $result
]);
```

### Modal Forms
- Use Bootstrap modals for create/edit operations
- Populate modals with existing data for edits
- Submit via AJAX with proper validation
- Close modal and refresh table on success

## What to Avoid

**Do not:**
- Add features without explicit request
- Change authentication/authorization logic without thorough testing
- Modify database schema without considering migration impact
- Introduce new dependencies for trivial functionality
- Refactor working code unless fixing a bug
- Remove error handling or validation
- Change UI patterns inconsistently across the app

**Red flags:**
- Concatenating strings into SQL queries
- Storing sensitive data in plain text
- Bypassing role checks
- Ignoring email notification settings
- Breaking existing task workflows

## Documentation Requirements

When making significant changes:
- Update relevant DOC/*.md files if architecture changes
- Document new features in user-facing documentation
- Note breaking changes clearly
- Keep README.md updated with setup requirements

## Quick Reference

**Key Files:**
- `includes/db.php` - Database connection and class
- `includes/session.php` - Authentication logic
- `fetch_tasks.php` - Main task data endpoint
- `dashboard.php` - Primary user interface
- `tasks.php` - Task management interface
- `superuser_dashboard.php` - Admin interface

**Key Database Tables:**
- `tasks` - Main task records
- `users` - User accounts and roles
- `accomplishedreports` - Task completion reports
- `notifications` - System notifications
- `categories` - Task categories

**Role Hierarchy:**
- superuser > staff
- Superusers can view/edit all data
- Staff filtered by `staff_id` = `user_id`

---

Follow these guidelines to maintain consistency and quality across the ICT Task Management System.

