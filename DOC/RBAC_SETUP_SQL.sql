-- ========================================
-- RBAC Setup SQL Script
-- For MIT and MIS chief supervision assignments
-- ========================================

-- ========================================
-- 1. CHECK CURRENT STAFF PROFILES
-- ========================================
-- See staff and their supervising chief role
SELECT 
    sp.id,
    sp.user_id,
    u.username,
    sp.supervisor_user_id,
    supervisor_role.group as supervisor_role,
    sp.campus_id,
    agu.group as user_group
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
LEFT JOIN auth_groups_users supervisor_role ON supervisor_role.user_id = sp.supervisor_user_id
    AND supervisor_role.group IN ('chief_ict', 'chief_mis')
ORDER BY supervisor_role.group, u.username;

-- ========================================
-- 2. CHECK CHAIRPERSONS
-- ========================================
-- Verify active MIT and MIS chiefs
SELECT 
    u.id as user_id,
    u.username,
    agu.group as role
FROM users u
JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE agu.group IN ('chief_ict', 'chief_mis', 'ict_director')
ORDER BY agu.group;

-- ========================================
-- 3. CHECK TASK ASSIGNMENTS
-- ========================================
-- See current task assignments and the assignee's supervising chief role
SELECT 
    ta.request_type,
    ta.request_id,
    ta.assigned_to_user_id,
    u.username as assigned_to,
    supervisor_role.group as supervisor_role,
    ta.assigned_at
FROM task_assignments ta
JOIN users u ON u.id = ta.assigned_to_user_id
LEFT JOIN staff_profiles sp ON sp.user_id = u.id
LEFT JOIN auth_groups_users supervisor_role ON supervisor_role.user_id = sp.supervisor_user_id
    AND supervisor_role.group IN ('chief_ict', 'chief_mis')
WHERE ta.deleted_at IS NULL
ORDER BY supervisor_role.group, ta.request_type, ta.assigned_at DESC;

-- ========================================
-- 4. EXAMPLE: ASSIGN STAFF TO AN MIT CHIEF
-- ========================================
-- Replace the user_id values with actual staff member IDs

-- Replace <mit_chief_user_id> with an active user ID in the chief_ict group.
-- UPDATE staff_profiles SET supervisor_user_id = <mit_chief_user_id> WHERE user_id IN (5, 12, 18, 23);

-- Insert new staff profiles for MIT staff who don't have a profile yet
-- (Uncomment and modify as needed)
/*
INSERT INTO staff_profiles (user_id, supervisor_user_id, created_at, updated_at)
VALUES 
    (5, <mit_chief_user_id>, NOW(), NOW()),
    (12, <mit_chief_user_id>, NOW(), NOW()),
    (18, <mit_chief_user_id>, NOW(), NOW()),
    (23, <mit_chief_user_id>, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    supervisor_user_id = VALUES(supervisor_user_id),
    updated_at = NOW();
*/

-- ========================================
-- 5. EXAMPLE: ASSIGN STAFF TO AN MIS CHIEF
-- ========================================
-- Replace the user_id values with actual staff member IDs

-- UPDATE staff_profiles SET supervisor_user_id = <mis_chief_user_id> WHERE user_id IN (7, 9, 15, 20);

-- Insert new staff profiles for MIS staff who don't have a profile yet
-- (Uncomment and modify as needed)
/*
INSERT INTO staff_profiles (user_id, supervisor_user_id, created_at, updated_at)
VALUES 
    (7, <mis_chief_user_id>, NOW(), NOW()),
    (9, <mis_chief_user_id>, NOW(), NOW()),
    (15, <mis_chief_user_id>, NOW(), NOW()),
    (20, <mis_chief_user_id>, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    supervisor_user_id = VALUES(supervisor_user_id),
    updated_at = NOW();
*/

-- ========================================
-- 6. VERIFY TEAM ASSIGNMENTS
-- ========================================
-- Check MIT department staff
SELECT 
    sp.user_id,
    u.username,
    sp.supervisor_user_id,
    agu.group as role
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE EXISTS (
    SELECT 1 FROM auth_groups_users chief
    WHERE chief.user_id = sp.supervisor_user_id AND chief.group = 'chief_ict'
)
ORDER BY u.username;

-- Check MIS department staff
SELECT 
    sp.user_id,
    u.username,
    sp.supervisor_user_id,
    agu.group as role
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE EXISTS (
    SELECT 1 FROM auth_groups_users chief
    WHERE chief.user_id = sp.supervisor_user_id AND chief.group = 'chief_mis'
)
ORDER BY u.username;

-- ========================================
-- 7. TEST QUERY: MIT CHAIRPERSON VIEW
-- ========================================
-- This simulates what MIT chairperson will see in ID Queue
-- Shows unassigned + MIT staff assigned tasks

-- Get MIT staff user IDs (replace with actual IDs)
SET @mit_staff_ids = '5,12,18,23';

SELECT 
    ir.id,
    ir.reference_no,
    ir.status,
    ta.assigned_to_user_id,
    u.username as assigned_to
FROM id_requests ir
LEFT JOIN task_assignments ta ON ta.request_id = ir.id 
    AND (ta.request_type = 'id_request' OR ta.request_type = 'replacement')
    AND ta.deleted_at IS NULL
LEFT JOIN users u ON u.id = ta.assigned_to_user_id
WHERE ir.deleted_at IS NULL
  AND (
    ta.assigned_to_user_id IS NULL                           -- Unassigned
    OR FIND_IN_SET(ta.assigned_to_user_id, @mit_staff_ids)  -- MIT staff
  )
ORDER BY ir.created_at DESC
LIMIT 20;

-- ========================================
-- 8. TEST QUERY: MIS CHAIRPERSON VIEW
-- ========================================
-- This simulates what MIS chairperson will see in Repairs
-- Shows unassigned + MIS staff assigned tasks

-- Get MIS staff user IDs (replace with actual IDs)
SET @mis_staff_ids = '7,9,15,20';

SELECT 
    rr.id,
    rr.request_no,
    rr.status,
    ta.assigned_to_user_id,
    u.username as assigned_to
FROM repair_requests rr
LEFT JOIN task_assignments ta ON ta.request_id = rr.id 
    AND ta.request_type = 'repair_request'
    AND ta.deleted_at IS NULL
LEFT JOIN users u ON u.id = ta.assigned_to_user_id
WHERE rr.deleted_at IS NULL
  AND (
    ta.assigned_to_user_id IS NULL                           -- Unassigned
    OR FIND_IN_SET(ta.assigned_to_user_id, @mis_staff_ids)  -- MIS staff
  )
ORDER BY rr.created_at DESC
LIMIT 20;

-- ========================================
-- 9. CHECK FOR UNASSIGNED TASKS
-- ========================================
-- See all unassigned tasks across all request types

-- Unassigned ID Requests
SELECT 
    'ID Request' as type,
    ir.id,
    ir.reference_no as reference,
    ir.status,
    ir.created_at
FROM id_requests ir
LEFT JOIN task_assignments ta ON ta.request_id = ir.id 
    AND ta.request_type IN ('id_request', 'replacement')
    AND ta.deleted_at IS NULL
WHERE ir.deleted_at IS NULL
  AND ta.assigned_to_user_id IS NULL
ORDER BY ir.created_at DESC;

-- Unassigned Reset Requests
SELECT 
    'Reset Request' as type,
    rr.id,
    rr.ref_no as reference,
    rr.status,
    rr.created_at
FROM reset_requests rr
LEFT JOIN task_assignments ta ON ta.request_id = rr.id 
    AND ta.request_type = 'reset'
    AND ta.deleted_at IS NULL
WHERE rr.deleted_at IS NULL
  AND ta.assigned_to_user_id IS NULL
ORDER BY rr.created_at DESC;

-- Unassigned Repair Requests
SELECT 
    'Repair Request' as type,
    rr.id,
    rr.request_no as reference,
    rr.status,
    rr.created_at
FROM repair_requests rr
LEFT JOIN task_assignments ta ON ta.request_id = rr.id 
    AND ta.request_type = 'repair_request'
    AND ta.deleted_at IS NULL
WHERE rr.deleted_at IS NULL
  AND ta.assigned_to_user_id IS NULL
ORDER BY rr.created_at DESC;

-- ========================================
-- 10. PERFORMANCE CHECK
-- ========================================
-- Check if indexes exist for optimal performance

SHOW INDEX FROM staff_profiles WHERE Key_name = 'idx_staff_profiles_supervisor';
SHOW INDEX FROM task_assignments;

-- If the index doesn't exist, create it:
/*
CREATE INDEX idx_staff_profiles_supervisor
ON staff_profiles (supervisor_user_id);

CREATE INDEX idx_task_assignments_request 
ON task_assignments (request_id, request_type, deleted_at);

CREATE INDEX idx_task_assignments_assigned 
ON task_assignments (assigned_to_user_id, deleted_at);
*/

-- ========================================
-- ========================================
-- 12. SUMMARY REPORT
-- ========================================
-- Get a quick overview of the system setup

SELECT 
    'Total Staff' as metric,
    COUNT(*) as count
FROM staff_profiles
WHERE deleted_at IS NULL

UNION ALL

SELECT 
    'MIT Chief-Supervised Staff' as metric,
    COUNT(*) as count
FROM staff_profiles sp
JOIN auth_groups_users chief ON chief.user_id = sp.supervisor_user_id AND chief.group = 'chief_ict'
WHERE sp.deleted_at IS NULL

UNION ALL

SELECT 
    'MIS Chief-Supervised Staff' as metric,
    COUNT(*) as count
FROM staff_profiles sp
JOIN auth_groups_users chief ON chief.user_id = sp.supervisor_user_id AND chief.group = 'chief_mis'
WHERE sp.deleted_at IS NULL

UNION ALL

SELECT 
    'Staff Without Chief Supervisor' as metric,
    COUNT(*) as count
FROM staff_profiles
WHERE supervisor_user_id IS NULL AND deleted_at IS NULL

UNION ALL

SELECT 
    'Total Active Tasks' as metric,
    COUNT(*) as count
FROM task_assignments
WHERE deleted_at IS NULL

UNION ALL

SELECT 
    'Unassigned Tasks' as metric,
    COUNT(DISTINCT CONCAT(request_type, '-', request_id)) as count
FROM id_requests ir
LEFT JOIN task_assignments ta ON ta.request_id = ir.id 
    AND ta.request_type IN ('id_request', 'replacement')
    AND ta.deleted_at IS NULL
WHERE ir.deleted_at IS NULL AND ta.assigned_to_user_id IS NULL;

-- ========================================
-- END OF SCRIPT
-- ========================================
