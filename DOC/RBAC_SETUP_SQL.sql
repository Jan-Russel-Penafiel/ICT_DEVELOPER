-- ========================================
-- RBAC Setup SQL Script
-- For MIT and MIS Chairperson Department Assignment
-- ========================================

-- ========================================
-- 1. CHECK CURRENT STAFF PROFILES
-- ========================================
-- See all staff members and their current department assignments
SELECT 
    sp.id,
    sp.user_id,
    u.username,
    sp.department,
    sp.campus_id,
    agu.group as user_group
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
ORDER BY sp.department, u.username;

-- ========================================
-- 2. CHECK CHAIRPERSONS
-- ========================================
-- Verify who is assigned as chairperson
SELECT 
    u.id as user_id,
    u.username,
    agu.group as role,
    sp.department
FROM users u
JOIN auth_groups_users agu ON agu.user_id = u.id
LEFT JOIN staff_profiles sp ON sp.user_id = u.id
WHERE agu.group IN ('mit_chairperson', 'mis_chairperson', 'ict_director')
ORDER BY agu.group;

-- ========================================
-- 3. CHECK TASK ASSIGNMENTS
-- ========================================
-- See current task assignments by department
SELECT 
    ta.request_type,
    ta.request_id,
    ta.assigned_to_user_id,
    u.username as assigned_to,
    sp.department,
    ta.assigned_at
FROM task_assignments ta
JOIN users u ON u.id = ta.assigned_to_user_id
LEFT JOIN staff_profiles sp ON sp.user_id = u.id
WHERE ta.deleted_at IS NULL
ORDER BY sp.department, ta.request_type, ta.assigned_at DESC;

-- ========================================
-- 4. EXAMPLE: ASSIGN STAFF TO MIT DEPARTMENT
-- ========================================
-- Replace the user_id values with actual staff member IDs

-- Update existing staff profiles
UPDATE staff_profiles 
SET department = 'MIT' 
WHERE user_id IN (
    -- Replace these with actual MIT staff user IDs
    5, 12, 18, 23
);

-- Insert new staff profiles for MIT staff who don't have a profile yet
-- (Uncomment and modify as needed)
/*
INSERT INTO staff_profiles (user_id, department, created_at, updated_at)
VALUES 
    (5, 'MIT', NOW(), NOW()),
    (12, 'MIT', NOW(), NOW()),
    (18, 'MIT', NOW(), NOW()),
    (23, 'MIT', NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    department = VALUES(department),
    updated_at = NOW();
*/

-- ========================================
-- 5. EXAMPLE: ASSIGN STAFF TO MIS DEPARTMENT
-- ========================================
-- Replace the user_id values with actual staff member IDs

UPDATE staff_profiles 
SET department = 'MIS' 
WHERE user_id IN (
    -- Replace these with actual MIS staff user IDs
    7, 9, 15, 20
);

-- Insert new staff profiles for MIS staff who don't have a profile yet
-- (Uncomment and modify as needed)
/*
INSERT INTO staff_profiles (user_id, department, created_at, updated_at)
VALUES 
    (7, 'MIS', NOW(), NOW()),
    (9, 'MIS', NOW(), NOW()),
    (15, 'MIS', NOW(), NOW()),
    (20, 'MIS', NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    department = VALUES(department),
    updated_at = NOW();
*/

-- ========================================
-- 6. VERIFY DEPARTMENT ASSIGNMENTS
-- ========================================
-- Check MIT department staff
SELECT 
    sp.user_id,
    u.username,
    sp.department,
    agu.group as role
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE sp.department = 'MIT'
ORDER BY u.username;

-- Check MIS department staff
SELECT 
    sp.user_id,
    u.username,
    sp.department,
    agu.group as role
FROM staff_profiles sp
JOIN users u ON u.id = sp.user_id
LEFT JOIN auth_groups_users agu ON agu.user_id = u.id
WHERE sp.department = 'MIS'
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

SHOW INDEX FROM staff_profiles WHERE Key_name = 'idx_staff_profiles_supervisor_dept';
SHOW INDEX FROM task_assignments;

-- If the index doesn't exist, create it:
/*
CREATE INDEX idx_staff_profiles_supervisor_dept 
ON staff_profiles (supervisor_user_id, department);

CREATE INDEX idx_task_assignments_request 
ON task_assignments (request_id, request_type, deleted_at);

CREATE INDEX idx_task_assignments_assigned 
ON task_assignments (assigned_to_user_id, deleted_at);
*/

-- ========================================
-- 11. CLEAN UP NULL DEPARTMENTS (Optional)
-- ========================================
-- If you want to assign a default department to staff without one
/*
UPDATE staff_profiles 
SET department = 'MIT' 
WHERE department IS NULL 
  AND user_id IN (
    SELECT user_id FROM auth_groups_users WHERE group = 'ict_staff'
  )
LIMIT 10;
*/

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
    'MIT Staff' as metric,
    COUNT(*) as count
FROM staff_profiles
WHERE department = 'MIT' AND deleted_at IS NULL

UNION ALL

SELECT 
    'MIS Staff' as metric,
    COUNT(*) as count
FROM staff_profiles
WHERE department = 'MIS' AND deleted_at IS NULL

UNION ALL

SELECT 
    'Unassigned Department' as metric,
    COUNT(*) as count
FROM staff_profiles
WHERE department IS NULL AND deleted_at IS NULL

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
