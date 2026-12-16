<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$tasks = $tasks ?? [];
$typeCounts = $typeCounts ?? [];
$completedCount = $completedCount ?? 0;
$visibleTypeCounts = $visibleTypeCounts ?? [];
$requestTypeFilter = $requestTypeFilter ?? 'all';
$pageView = $pageView ?? 'tasks';
$canViewVisibleRequests = $canViewVisibleRequests ?? true;
$canAssignVisibleRequests = $canAssignVisibleRequests ?? false;
$visibleRequestTypeFilter = $visibleRequestTypeFilter ?? 'all';
$dateFilter = $dateFilter ?? 'all';
$availableStaff = $availableStaff ?? [];
$taskRequestPages = [
    'repair_request' => 'staff/repairs',
    'institutional_email_request' => 'staff/accounts',
    'id_request' => 'staff/ids',
    'replacement' => 'staff/replacements',
    'reset' => 'staff/resets',
];
?>
<header class="page-heading">
    <div>
        <h1>
            <?php if ($canViewVisibleRequests): ?>
            <a class="task-page-toggle"
               href="<?= site_url($pageView === 'visible' ? 'staff/my-task' : 'staff/my-task?view=visible') ?>"
               aria-label="<?= $pageView === 'visible' ? 'Switch to My Tasks' : 'Switch to Visible Requests' ?>">
                <?= $pageView === 'visible' ? 'Visible Requests' : 'My Tasks' ?>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none">
                    <path d="M7 7h11l-2.5-2.5M17 17H6l2.5 2.5M18 7l-2.5 2.5M6 17l2.5-2.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <?php else: ?>
                My Tasks
            <?php endif ?>
        </h1>
        <p class="muted"><?= $pageView === 'visible'
            ? ($canAssignVisibleRequests
                ? 'Review low-risk unassigned requests and assign them to your staff.'
                : 'Browse and take requests visible to staff members.')
            : 'Manage your assigned tasks and reroute them to other staff members.' ?></p>
    </div>
    <?php if ($pageView === 'tasks' && $requestTypeFilter === 'completed'): ?>
    <div class="filter-print-controls">
        <label for="completed-filter" class="filter-label">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
            </svg>
            <select id="completed-filter" class="filter-dropdown">
                <option value="all" <?= $dateFilter === 'all' ? 'selected' : '' ?>>All Completed</option>
                <option value="weekly" <?= $dateFilter === 'weekly' ? 'selected' : '' ?>>By Week</option>
                <option value="monthly" <?= $dateFilter === 'monthly' ? 'selected' : '' ?>>By Month</option>
            </select>
        </label>
        
        <!-- Week Picker (shown when 'By Week' is selected) -->
        <div id="week-picker-container" class="date-picker-container" style="display: none;">
            <label for="week-picker" class="filter-label">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <input type="week" id="week-picker" class="date-picker-input" />
            </label>
        </div>
        
        <!-- Month Picker (shown when 'By Month' is selected) -->
        <div id="month-picker-container" class="date-picker-container" style="display: none;">
            <label for="month-picker" class="filter-label">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <input type="month" id="month-picker" class="date-picker-input" />
            </label>
        </div>
        
        <button type="button" id="print-completed-tasks" class="button small outline print-btn">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print
        </button>
    </div>
    <?php endif; ?>
</header>

<?php if ($pageView === 'tasks'): ?>
<!-- Request Type Filter Tabs -->
<nav class="account-tabs" aria-label="Task type views">
    <a href="<?= site_url('staff/my-task') ?>" 
       class="account-tab <?= $requestTypeFilter === 'all' || !$requestTypeFilter ? 'is-active' : '' ?>">
       All Tasks <span><?= number_format(array_sum($typeCounts)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=repair_request') ?>" 
       class="account-tab <?= $requestTypeFilter === 'repair_request' ? 'is-active' : '' ?>">
        ICT Service Requests <span><?= number_format((int) ($typeCounts['repair_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=institutional_email_request') ?>"
       class="account-tab <?= $requestTypeFilter === 'institutional_email_request' ? 'is-active' : '' ?>">
        Institutional Email Repairs <span><?= number_format((int) ($typeCounts['institutional_email_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=id_request') ?>" 
       class="account-tab <?= $requestTypeFilter === 'id_request' ? 'is-active' : '' ?>">
        ID Queue <span><?= number_format((int) ($typeCounts['id_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=replacement') ?>" 
       class="account-tab <?= $requestTypeFilter === 'replacement' ? 'is-active' : '' ?>">
        Lost-ID Replacements <span><?= number_format((int) ($typeCounts['replacement'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=reset') ?>"
       class="account-tab <?= $requestTypeFilter === 'reset' ? 'is-active' : '' ?>">
        Password Resets <span><?= number_format((int) ($typeCounts['reset'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=completed') ?>" 
       class="account-tab <?= $requestTypeFilter === 'completed' ? 'is-active' : '' ?>">
        Completed Tasks <span><?= number_format((int) $completedCount) ?></span>
    </a>
</nav>

<!-- Tasks Table -->
<section class="table-workspace">
    <?php if ($requestTypeFilter === 'completed'): ?>
    <!-- Completed Tasks Filter and Print Controls -->
    <div class="completed-tasks-controls">
        <?= view('components/table_toolbar', [
            'tableId' => 'my-tasks-table', 
            'title' => 'Completed Tasks', 
            'count' => count($tasks), 
            'searchPlaceholder' => 'Search completed tasks'
        ]) ?>
    </div>
    <?php else: ?>
    <?= view('components/table_toolbar', [
        'tableId' => 'my-tasks-table', 
        'title' => $requestTypeFilter && $requestTypeFilter !== 'all' 
            ? ($requestTypeFilter === 'repair_request' ? 'ICT Service Requests' 
                : ($requestTypeFilter === 'institutional_email_request' ? 'Institutional Email Repairs'
                    : ($requestTypeFilter === 'id_request' ? 'ID Queue'
                        : ($requestTypeFilter === 'replacement' ? 'Lost-ID Replacements' : 'Password Resets'))))
            : 'All tasks', 
        'count' => count($tasks), 
        'searchPlaceholder' => 'Search tasks'
    ]) ?>
    <?php endif; ?>
    
    <!-- Print Header (hidden on screen, shown on print) -->
    <div class="print-header">
        <h1>My Completed Tasks Report</h1>
        <p>Generated on <?= date('F d, Y h:i A') ?></p>
        <p id="print-filter-info">Filter: All Completed Tasks</p>
    </div>
    
    <div class="table-wrap">
        <table id="my-tasks-table" class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Client / Student</th>
                    <th>Office / Campus</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $task): 
                $taskAssignedDate = date('Y-m-d', strtotime($task['assigned_at']));
                $requestUrl = site_url(
                    ($taskRequestPages[$task['request_type']] ?? 'staff/my-task')
                    . '?highlight=' . rawurlencode((string) $task['request_id'])
                );
                $taskDetail = '';
                // Determine task type display
                $taskTypeLabel = 'Unknown';
                if ($task['request_type'] === 'repair_request') {
                    $taskTypeLabel = 'ICT Service';
                    $serviceTypes = [];
                    if (!empty($task['service_type_network'])) $serviceTypes[] = 'Network';
                    if (!empty($task['service_type_hardware'])) $serviceTypes[] = 'Hardware';
                    if (!empty($task['service_type_software'])) $serviceTypes[] = 'Software';
                    if (!empty($task['service_type_it_assistance'])) $serviceTypes[] = 'IT Assistance';
                    if (!empty($task['service_type_others'])) $serviceTypes[] = 'Others';
                    $taskDetail = implode(', ', $serviceTypes);
                } elseif ($task['request_type'] === 'institutional_email_request') {
                    $taskTypeLabel = 'Institutional Email Repair';
                    $taskDetail = $task['institutional_email'] ?? '';
                } elseif ($task['request_type'] === 'id_request') {
                    $taskTypeLabel = 'ID Request';
                    $taskDetail = 'New ID: ' . ($task['id_type'] ?? 'N/A');
                } elseif ($task['request_type'] === 'replacement') {
                    $taskTypeLabel = 'ID Replacement';
                    $taskDetail = 'Lost ID: ' . ($task['or_number'] ?? 'N/A');
                } elseif ($task['request_type'] === 'reset') {
                    $taskTypeLabel = 'Password Reset';
                    $taskDetail = 'Channel: ' . ($task['office'] ?? 'N/A');
                }
            ?>
                <tr data-date="<?= esc($taskAssignedDate) ?>">
                    <td>
                        <a class="row-main" href="<?= esc($requestUrl) ?>"><?= esc($task['request_no']) ?></a>
                        <?php if (!empty($taskDetail)): ?>
                            <span class="row-detail"><?= esc($taskDetail) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="task-type-badge task-type-<?= esc($task['request_type']) ?>">
                            <?= esc($taskTypeLabel) ?>
                        </span>
                    </td>
                    <td>
                        <span class="row-main"><?= esc($task['client_name']) ?></span>
                        <span class="row-detail"><?= esc($task['contact_number']) ?></span>
                    </td>
                    <td><?= esc($task['office']) ?></td>
                    <td><span class="chip chip-<?= esc(strtolower($task['status'])) ?>"><?= esc(ucfirst($task['status'])) ?></span></td>
                    <td>
                        <?= esc(format_manila_datetime($task['assigned_at'])) ?>
                        <?php if (!empty($task['assigned_by_username'])): ?>
                            <span class="row-detail">By: <?= esc(staff_account_label($task, 'assigned_by_')) ?><?= $task['assignment_stage'] === 'supervisor' ? ' (Triads - ICT In-charge)' : '' ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <?php if ($task['assignment_stage'] === 'staff'): ?>
                            <?php if ($task['request_type'] !== 'reset'): ?>
                            <button type="button"
                                    class="button small outline view-details-btn" 
                                    data-task-id="<?= $task['id'] ?>"
                                    data-modal-open="task-details-<?= $task['id'] ?>">
                                View Details
                            </button>
                            <?php endif; ?>

                            <?php if (! in_array(strtolower(trim((string) $task['status'])), ['completed', 'closed', 'rejected', 'released', 'cancelled'], true)): ?>
                                <button type="button" 
                                        class="button small" 
                                        data-modal-open="route-task-<?= $task['id'] ?>">
                                    Reroute Task
                                </button>
                            <?php endif; ?>

                            <button type="button" 
                                    class="button small outline" 
                                    data-modal-open="routing-history-<?= $task['request_id'] ?>-<?= $task['request_type'] ?>">
                                History
                            </button>
                            <?php else: ?>
                                <span class="muted small"><?= $task['assignment_stage'] === 'supervisor' ? 'Supervisor assignment' : 'Password reset assignment' ?></span>
                                <button type="button"
                                        class="button small outline"
                                        data-modal-open="routing-history-<?= $task['request_id'] ?>-<?= $task['request_type'] ?>">
                                    History
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($tasks === []): ?>
                <tr class="empty-row">
                    <td colspan="7">
                        <?php if ($requestTypeFilter === 'completed'): ?>
                            No completed tasks found.
                        <?php elseif ($requestTypeFilter && $requestTypeFilter !== 'all'): ?>
                            No <?= $requestTypeFilter === 'repair_request' ? 'ICT Service Requests'
                                : ($requestTypeFilter === 'institutional_email_request' ? 'Institutional Email Repair tasks'
                                    : ($requestTypeFilter === 'id_request' ? 'ID Queue tasks'
                                        : ($requestTypeFilter === 'replacement' ? 'Lost-ID Replacement tasks' : 'Password Reset tasks'))) ?> assigned to you.
                        <?php else: ?>
                            No tasks assigned to you yet.
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php else: ?>
<nav class="account-tabs" aria-label="Visible request type views">
    <a href="<?= site_url('staff/my-task?view=visible') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'all' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'all' ? 'aria-current="page"' : '' ?>>
        All Requests <span><?= number_format((int) ($visibleTypeCounts['all'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?view=visible&visible_type=repair_request') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'repair_request' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'repair_request' ? 'aria-current="page"' : '' ?>>
        ICT Service Requests <span><?= number_format((int) ($visibleTypeCounts['repair_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?view=visible&visible_type=institutional_email_request') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'institutional_email_request' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'institutional_email_request' ? 'aria-current="page"' : '' ?>>
        Institutional Email Repairs <span><?= number_format((int) ($visibleTypeCounts['institutional_email_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?view=visible&visible_type=id_request') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'id_request' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'id_request' ? 'aria-current="page"' : '' ?>>
        ID Queue <span><?= number_format((int) ($visibleTypeCounts['id_request'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?view=visible&visible_type=replacement') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'replacement' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'replacement' ? 'aria-current="page"' : '' ?>>
        Lost-ID Replacements <span><?= number_format((int) ($visibleTypeCounts['replacement'] ?? 0)) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?view=visible&visible_type=reset') ?>"
       class="account-tab <?= $visibleRequestTypeFilter === 'reset' ? 'is-active' : '' ?>"
       <?= $visibleRequestTypeFilter === 'reset' ? 'aria-current="page"' : '' ?>>
        Password Resets <span><?= number_format((int) ($visibleTypeCounts['reset'] ?? 0)) ?></span>
    </a>
</nav>

<!-- Requests visible for the current role -->
<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'visible-tasks-table',
        'title' => 'Visible Requests',
        'count' => count($unassignedRequests ?? []),
        'searchPlaceholder' => 'Search visible requests'
    ]) ?>
    <div class="table-wrap">
        <table id="visible-tasks-table" class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Client / Student</th>
                    <th>Office / Campus</th>
                    <th>Risk</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($unassignedRequests ?? [] as $request): 
                $taskTypeLabel = $request['type_label'] ?? 'Unknown';
                $riskBadge = '';
                if (!empty($request['risk_level'])) {
                    $riskBadge = '<span class="risk-chip risk-' . esc($request['risk_level']) . '">' .
                        ucfirst($request['risk_level']) . ' Risk</span>';
                }
            ?>
                <tr>
                    <td>
                        <span class="row-main"><?= esc($request['request_no']) ?></span>
                        <?php if (!empty($taskDetail = ($request['request_type'] === 'id_request' ? 'New ID' : ($request['request_type'] === 'replacement' ? 'Lost ID' : '')))): ?>
                            <span class="row-detail"><?= esc($taskDetail) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="task-type-badge task-type-<?= esc($request['request_type']) ?>">
                            <?= esc($taskTypeLabel) ?>
                        </span>
                    </td>
                    <td>
                        <span class="row-main"><?= esc($request['client_name']) ?></span>
                        <span class="row-detail"><?= esc($request['contact_number']) ?></span>
                        <?php if ($request['request_type'] === 'institutional_email_request' && ! empty($request['institutional_email'])): ?>
                            <span class="row-detail"><?= esc($request['institutional_email']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($request['office']) ?></td>
                    <td><?= $riskBadge ?: '<span class="muted">Not set</span>' ?></td>
                    <td><span class="chip chip-<?= esc(strtolower($request['status'])) ?>"><?= esc(ucfirst($request['status'])) ?></span></td>
                    <td>
                        <?php if ($request['is_assigned'] && !empty($request['assigned_to_username'])): ?>
                            <span class="muted small">Assigned to <?= esc(staff_account_label($request)) ?></span>
                        <?php else: ?>
                            <span class="muted small">Unassigned</span>
                        <?php endif; ?>
                    </td>
                    <td><?= esc(format_manila_datetime($request['created_at'] ?? null)) ?></td>
                    <td>
                        <?php if (! empty($request['can_assign'])): ?>
                            <?= view('components/assign_button', [
                                'requestId' => $request['request_id'],
                                'requestNo' => $request['request_no'],
                                'requestType' => $request['request_type'],
                                'isAssigned' => false,
                                'assignmentLabel' => 'Staff',
                                'riskLevel' => $request['risk_level'] ?? null,
                                'staffAssignmentAction' => 'assign_visible_staff',
                            ]) ?>
                        <?php elseif ($request['can_take']): ?>
                            <button type="button" 
                                    class="button small take-task-btn" 
                                    data-request-id="<?= esc($request['request_id']) ?>"
                                    data-request-type="<?= esc($request['request_type']) ?>"
                                    data-request-no="<?= esc($request['request_no']) ?>">
                                Take Request
                            </button>
                        <?php else: ?>
                            <button type="button" class="button small outline" disabled>
                                Already Assigned
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($unassignedRequests)): ?>
                <tr class="empty-row"><td colspan="9">No visible requests available in this category.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<style <?= csp_style_nonce() ?>>
/* Staff-Visible Requests - Take button emphasis */
.take-task-btn{
    background:var(--forest);
    border-color:var(--forest);
    color:#fff;
}
.take-task-btn:hover{
    background:var(--forest-dark);
    border-color:var(--forest-dark);
}
.risk-chip{display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:999px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.03em;border:1px solid var(--line)}
.risk-chip.high{background:#fecaca;color:#991b1b;border-color:#fca5a5}
.risk-chip.low{background:#dcfce7;color:#15803d;border-color:#86efac}
.risk-chip.unset{background:#e5e7eb;color:#6b7280;border-color:#cbd5e1}
.small{font-size:12px}
</style>

<!-- Route Task Modals -->
<?php foreach ($tasks as $task): ?>
<?php if ($task['assignment_stage'] === 'staff' && ! in_array(strtolower(trim((string) $task['status'])), ['completed', 'closed', 'rejected', 'released', 'cancelled'], true)): ?>
<dialog id="route-task-<?= $task['id'] ?>" class="modal modal-wide">
    <header class="modal-header">
        <h2>Reroute Task — <?= esc($task['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid route-task-form" data-task-id="<?= $task['id'] ?>" data-request-id="<?= $task['request_id'] ?>" data-request-type="<?= esc($task['request_type']) ?>">
            <?= csrf_field() ?>
            
            <div class="full task-info-box">
                <h3>Task Information</h3>
                <dl class="task-info-details">
                    <dt>Type:</dt>
                    <dd>
                        <span class="task-type-badge task-type-<?= esc($task['request_type']) ?>">
                            <?php if ($task['request_type'] === 'repair_request'): ?>
                                ICT Service Request
                            <?php elseif ($task['request_type'] === 'institutional_email_request'): ?>
                                Institutional Email Repair
                            <?php elseif ($task['request_type'] === 'id_request'): ?>
                                ID Request
                            <?php elseif ($task['request_type'] === 'reset'): ?>
                                Password Reset
                            <?php else: ?>
                                ID Replacement
                            <?php endif; ?>
                        </span>
                    </dd>
                    <dt>Client:</dt>
                    <dd><?= esc($task['client_name']) ?></dd>
                    <dt>Office/Campus:</dt>
                    <dd><?= esc($task['office']) ?></dd>
                    <dt>Status:</dt>
                    <dd><span class="chip chip-<?= esc(strtolower($task['status'])) ?>"><?= esc($task['status']) ?></span></dd>
                </dl>
            </div>
            
            <label class="full">Fellow Staff Member Under Your Supervisor
                <select name="route_to_user_id" required data-select2>
                    <option value="">-- Select staff member --</option>
                    <?php foreach ($availableStaff as $staff): ?>
                        <option value="<?= $staff['user_id'] ?>">
                            <?= esc(staff_account_label($staff)) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if ($availableStaff === []): ?>
                        <option value="" disabled>No active staff available under your supervisor</option>
                    <?php endif; ?>
                </select>
                <small class="muted">Only active staff assigned to your supervisor are listed.</small>
            </label>
            
            <label class="full">Routing Notes (Required)
                <textarea name="routing_notes" 
                          rows="5" 
                          required 
                          placeholder="Provide context, reason for routing, or any important information for the next staff member..."><?php echo isset($task['assignment_notes']) ? esc($task['assignment_notes']) : '' ?></textarea>
                <small class="muted">Explain why you're routing this task and what the next person should know.</small>
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button" <?= $availableStaff === [] ? 'disabled' : '' ?>>Reroute Task</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif; ?>

<!-- Routing History Modal -->
<dialog id="routing-history-<?= $task['request_id'] ?>-<?= $task['request_type'] ?>" class="modal modal-large">
    <header class="modal-header">
        <h2>Routing History — <?= esc($task['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <div class="routing-history-container" data-request-id="<?= $task['request_id'] ?>" data-request-type="<?= esc($task['request_type']) ?>">
            <p class="muted">Loading routing history...</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button secondary" data-modal-close>Close</button>
        </div>
    </div>
</dialog>

<?php if ($task['assignment_stage'] === 'staff' && $task['request_type'] !== 'reset'): ?>
<!-- Task Details Modal -->
<dialog id="task-details-<?= $task['id'] ?>" class="modal modal-large">
    <header class="modal-header">
        <h2>Task Details — <?= esc($task['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <div class="task-details-container" data-task-id="<?= $task['id'] ?>">
            <p class="muted">Loading task details...</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button secondary" data-modal-close>Close</button>
        </div>
    </div>
</dialog>
<?php endif; ?>
<?php endforeach; ?>

<style <?= csp_style_nonce() ?>>
/* Completed Tasks Controls */
.completed-tasks-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

.completed-tasks-controls .table-toolbar {
    width: 100%;
}

.completed-tasks-controls .table-tools {
    margin-left: auto;
}

.filter-print-controls {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
}

.date-picker-container {
    display: flex;
    align-items: center;
}

.filter-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink);
    margin: 0;
}

.filter-label svg {
    color: var(--muted);
    flex-shrink: 0;
}

.filter-dropdown,
.date-picker-input {
    min-height: 34px;
    padding: 7px 12px;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: white;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
    transition: all 0.2s;
}

.filter-dropdown:hover,
.filter-dropdown:focus,
.date-picker-input:hover,
.date-picker-input:focus {
    border-color: var(--forest);
    outline: none;
}

.date-picker-input {
    min-width: 160px;
}

.print-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
}

.print-btn svg {
    flex-shrink: 0;
}

/* Print Styles */
@media print {
    /* Hide non-printable elements */
    .page-heading,
    .account-tabs,
    .filter-print-controls,
    .table-toolbar,
    .row-actions,
    nav,
    footer,
    .modal,
    button {
        display: none !important;
    }
    
    .table-workspace {
        margin: 0 !important;
        padding: 0 !important;
    }
    
    .data-table {
        width: 100% !important;
        border-collapse: collapse;
    }
    
    .data-table th,
    .data-table td {
        border: 1px solid #ddd !important;
        padding: 8px !important;
        font-size: 8pt !important;
    }

    #my-tasks-table th:last-child,
    #my-tasks-table td:last-child {
        display: none !important;
    }
    
    .data-table th {
        background-color: #f3f4f6 !important;
        font-weight: 700 !important;
        text-align: left;
    }
    
    /* Show print header */
    .print-header {
        display: block !important;
        margin-bottom: 20px;
        text-align: center;
    }
    
    .print-header h1 {
        font-size: 12pt;
        margin: 0 0 5px 0;
    }
    
    .print-header p {
        font-size: 8pt;
        margin: 0;
        color: #666;
    }
    
    /* Ensure badges and chips are visible */
    .task-type-badge,
    .chip {
        border: 1px solid #000 !important;
        padding: 2px 6px !important;
    }
    
    /* Page break control */
    tr {
        page-break-inside: avoid;
    }
}

/* Print header - hidden by default */
.print-header {
    display: none;
}

/* Account Tabs Style (matching institutional accounts page) */
.account-tabs {
    display: flex;
    gap: 4px;
    margin: 0 0 18px;
    border-bottom: 1px solid var(--line);
}

.task-page-toggle {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: inherit;
    text-decoration: none;
}

.task-page-toggle svg {
    width: 17px;
    height: 17px;
    flex: 0 0 17px;
    color: var(--forest);
    opacity: .7;
}

.task-page-toggle:hover {
    color: var(--forest);
}

.task-page-toggle:focus-visible {
    color: var(--forest);
    outline: 3px solid #b9e4d1;
    outline-offset: 3px;
    border-radius: 3px;
}

.task-page-toggle:hover svg {
    opacity: 1;
}

.account-tab {
    padding: 10px 14px;
    border-bottom: 3px solid transparent;
    color: var(--muted);
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    white-space: nowrap;
}

.account-tab:hover,
.account-tab:focus-visible {
    color: var(--forest);
    outline: 0;
}

.account-tab.is-active {
    border-bottom-color: var(--forest);
    color: var(--forest-dark);
}

.account-tab span {
    display: inline-block;
    margin-left: 6px;
    padding: 2px 6px;
    border-radius: 999px;
    background: var(--line);
    color: var(--muted);
    font-size: 11px;
}

.account-tab.is-active span {
    background: var(--forest);
    color: #fff;
}

/* Task Type Badges */
.task-type-badge {
    display: inline-flex;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: normal;
}

.task-type-repair_request {
    background: #dbeafe;
    color: #1e40af;
}

.task-type-institutional_email_request {
    background: #ccfbf1;
    color: #115e59;
}

.task-type-id_request {
    background: #e0e7ff;
    color: #4338ca;
}

.task-type-replacement {
    background: #fef3c7;
    color: #92400e;
}

/* Priority Badge */
.priority-badge {
    display: inline-flex;
    padding: 3px 8px;
    border-radius: 999px;
    background: #fee2e2;
    color: #dc2626;
    font-size: 11px;
    font-weight: 800;
}

/* Task Info Box */
.task-info-box {
    background: #f8fafc;
    padding: 1rem;
    border-radius: 0.5rem;
    border: 1px solid var(--line);
}

.task-info-box h3 {
    margin: 0 0 0.75rem 0;
    font-size: 0.875rem;
    color: var(--forest);
}

.task-info-details {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 0.5rem 1rem;
    margin: 0;
}

.task-info-details dt {
    font-weight: 700;
    color: var(--muted);
    font-size: 12px;
}

.task-info-details dd {
    margin: 0;
    font-size: 13px;
}

/* Task Details Modal - Matching Service Request Details style */
.task-details-container {
    min-height: 300px;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

.detail-section {
    background: #f8fafc;
    padding: 1rem;
    border-radius: 0.5rem;
}

.detail-section.full {
    grid-column: 1 / -1;
}

.detail-section h3 {
    margin: 0 0 1rem 0;
    font-size: 1rem;
    color: #047857;
    border-bottom: 2px solid #047857;
    padding-bottom: 0.5rem;
}

.detail-section dl {
    margin: 0;
}

.detail-section dt {
    font-weight: 600;
    margin-top: 0.75rem;
}

.detail-section dt:first-child {
    margin-top: 0;
}

.detail-section dd {
    margin: 0.25rem 0 0 0;
}

.detail-section p {
    margin: 0;
    white-space: pre-wrap;
    word-break: break-word;
}

.service-type-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.service-type-list li {
    background: #047857;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 0.25rem;
    font-size: 0.875rem;
}

/* Routing History */
.routing-history-container {
    min-height: 200px;
}

.routing-history-timeline {
    position: relative;
    padding-left: 30px;
}

.routing-history-timeline::before {
    content: '';
    position: absolute;
    left: 8px;
    top: 8px;
    bottom: 8px;
    width: 2px;
    background: var(--line);
}

.history-item {
    position: relative;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 0.5rem;
    border-left: 3px solid var(--forest);
}

.history-item::before {
    content: '';
    position: absolute;
    left: -27px;
    top: 1.25rem;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--forest);
    border: 2px solid #fff;
}

.history-item-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}

.history-item-title {
    font-weight: 700;
    font-size: 13px;
    color: var(--ink);
}

.history-item-date {
    font-size: 11px;
    color: var(--muted);
}

.history-item-users {
    margin-bottom: 0.5rem;
    font-size: 12px;
    color: var(--muted);
}

.history-item-notes {
    margin: 0.75rem 0 0;
    padding: 0.75rem;
    background: #fff;
    border-radius: 0.375rem;
    font-size: 12px;
    line-height: 1.5;
}

.history-empty {
    padding: 2rem;
    text-align: center;
    color: var(--muted);
}

/* Status Chips */
.chip-received {
    background: #dbeafe;
    color: #1e40af;
}

.chip-diagnosed {
    background: #fef3c7;
    color: #92400e;
}

.chip-assessed {
    background: #e0e7ff;
    color: #4338ca;
}

.chip-completed {
    background: var(--mint);
    color: var(--forest-dark);
}

.chip-rejected {
    background: #fee2e2;
    color: #991b1b;
}

.chip-released {
    background: var(--mint);
    color: var(--forest-dark);
}

.chip-cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.chip-submitted,
.chip-verified,
.chip-printed,
.chip-active {
    background: #dbeafe;
    color: #1e40af;
}

/* Modal adjustments */
.modal-large {
    max-width: 900px;
}

.modal-large .modal-body {
    max-height: calc(100dvh - 160px);
    overflow-y: auto;
}

.modal-wide .modal-body {
    max-height: calc(100dvh - 160px);
    overflow-y: auto;
}

@media (max-width: 640px) {
    .completed-tasks-controls {
        flex-direction: column;
        align-items: stretch;
    }
    
    .completed-tasks-controls .table-toolbar {
        justify-content: space-between;
    }
    
    .filter-print-controls {
        width: 100%;
        justify-content: space-between;
        flex-wrap: nowrap;
    }
    
    .filter-label {
        flex: 1;
        min-width: 0;
    }
    
    .filter-dropdown {
        width: 100%;
        min-width: 120px;
    }
    
    .date-picker-container {
        width: 100%;
        margin-top: 0.5rem;
    }
    
    .date-picker-container .filter-label {
        width: 100%;
    }
    
    .date-picker-input {
        width: 100%;
        min-width: auto;
    }
    
    .print-btn {
        flex-shrink: 0;
    }
    
    .account-tabs {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .account-tab {
        padding: 8px 10px;
        font-size: 11px;
    }
    
    .task-info-details {
        grid-template-columns: 1fr;
        gap: 0.25rem;
    }
    
    .task-info-details dt {
        margin-top: 0.5rem;
    }
    
    .task-info-details dt:first-child {
        margin-top: 0;
    }
    
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .row-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .row-actions .button {
        width: 100%;
    }
}
</style>

<script <?= csp_script_nonce() ?>>
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
}[character]));

document.addEventListener('DOMContentLoaded', function() {
    // Completed Tasks Filter Functionality
    const completedFilter = document.getElementById('completed-filter');
    const weekPickerContainer = document.getElementById('week-picker-container');
    const monthPickerContainer = document.getElementById('month-picker-container');
    const weekPicker = document.getElementById('week-picker');
    const monthPicker = document.getElementById('month-picker');
    const tasksTable = document.getElementById('my-tasks-table');
    
    if (completedFilter && tasksTable) {
        // Store original rows
        const tbody = tasksTable.querySelector('tbody');
        const allRows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));
        
        // Initialize date pickers with current date
        const now = new Date();
        const currentYear = now.getFullYear();
        const currentMonth = String(now.getMonth() + 1).padStart(2, '0');
        
        // Set month picker default
        if (monthPicker) {
            monthPicker.value = `${currentYear}-${currentMonth}`;
        }
        
        // Set week picker default (format: YYYY-Www)
        if (weekPicker) {
            const weekNumber = getWeekNumber(now);
            weekPicker.value = `${currentYear}-W${String(weekNumber).padStart(2, '0')}`;
        }
        
        // Function to get ISO week number
        function getWeekNumber(date) {
            const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
            const dayNum = d.getUTCDay() || 7;
            d.setUTCDate(d.getUTCDate() + 4 - dayNum);
            const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
            return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
        }
        
        // Toggle date picker visibility based on filter type
        function updateDatePickerVisibility() {
            const filterValue = completedFilter.value;
            
            if (weekPickerContainer && monthPickerContainer) {
                weekPickerContainer.style.display = filterValue === 'weekly' ? 'flex' : 'none';
                monthPickerContainer.style.display = filterValue === 'monthly' ? 'flex' : 'none';
            }
            
            // Apply filter when changing filter type
            applyCompletedFilter();
        }
        
        function applyCompletedFilter() {
            const filterValue = completedFilter.value;
            let visibleCount = 0;
            let filterText = 'All Completed Tasks';
            
            // Get selected week or month
            let selectedWeek = weekPicker ? weekPicker.value : null;
            let selectedMonth = monthPicker ? monthPicker.value : null;
    
            allRows.forEach(row => {
                const rowDateStr = row.dataset.date || '';
                if (!rowDateStr) {
                    row.style.display = 'none';
                    return;
                }
                
                // Parse date string (format: YYYY-MM-DD)
                const rowDate = new Date(rowDateStr + 'T00:00:00');
                let shouldShow = false;
    
                if (filterValue === 'all') {
                    shouldShow = true;
                    filterText = 'All Completed Tasks';
                } else if (filterValue === 'weekly' && selectedWeek) {
                    // Parse week: YYYY-Www (e.g., 2025-W03)
                    const [year, week] = selectedWeek.split('-W').map(Number);
                    
                    // Get the start and end of the selected week
                    const weekStart = getDateOfISOWeek(week, year);
                    const weekEnd = new Date(weekStart);
                    weekEnd.setDate(weekEnd.getDate() + 6);
                    weekEnd.setHours(23, 59, 59, 999);
                    
                    shouldShow = rowDate >= weekStart && rowDate <= weekEnd;
                    
                    // Format filter text
                    const startStr = weekStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    const endStr = weekEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                    filterText = `Week ${week}, ${year} (${startStr} - ${endStr})`;
                } else if (filterValue === 'monthly' && selectedMonth) {
                    // Parse month: YYYY-MM
                    const [year, month] = selectedMonth.split('-').map(Number);
                    const rowYear = rowDate.getFullYear();
                    const rowMonth = rowDate.getMonth() + 1;
                    
                    shouldShow = rowYear === year && rowMonth === month;
                    
                    // Format filter text
                    const monthDate = new Date(year, month - 1, 1);
                    filterText = monthDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                }
    
                if (shouldShow) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
    
            // Update count in toolbar
            const countElement = document.querySelector('[data-table-count="my-tasks-table"]');
            if (countElement) {
                countElement.textContent = visibleCount + ' shown';
            }
    
            // Show/hide empty row
            const emptyRow = tbody.querySelector('.empty-row');
            if (emptyRow) {
                if (visibleCount === 0) {
                    emptyRow.style.display = '';
                    emptyRow.querySelector('td').textContent = 'No tasks found for the selected period.';
                } else {
                    emptyRow.style.display = 'none';
                }
            }
    
            // Update print filter info
            const printFilterInfo = document.getElementById('print-filter-info');
            if (printFilterInfo) {
                printFilterInfo.textContent = 'Filter: ' + filterText;
            }
        }
        
        // Helper function to get the start date of an ISO week
        function getDateOfISOWeek(week, year) {
            const simple = new Date(year, 0, 1 + (week - 1) * 7);
            const dow = simple.getDay();
            const ISOweekStart = simple;
            if (dow <= 4) {
                ISOweekStart.setDate(simple.getDate() - simple.getDay() + 1);
            } else {
                ISOweekStart.setDate(simple.getDate() + 8 - simple.getDay());
            }
            ISOweekStart.setHours(0, 0, 0, 0);
            return ISOweekStart;
        }
    
        // Event listeners
        completedFilter.addEventListener('change', updateDatePickerVisibility);
        
        if (weekPicker) {
            weekPicker.addEventListener('change', applyCompletedFilter);
        }
        
        if (monthPicker) {
            monthPicker.addEventListener('change', applyCompletedFilter);
        }
    
        // Initialize on page load
        updateDatePickerVisibility();
    }
    
    // Print Functionality
    const printButton = document.getElementById('print-completed-tasks');
    if (printButton) {
        printButton.addEventListener('click', function() {
            // Print dialog will use the updated filter info from applyCompletedFilter
            window.print();
        });
    }
    
    // Handle route task form submission
    document.querySelectorAll('.route-task-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const taskId = this.dataset.taskId;
            const requestId = this.dataset.requestId;
            const requestType = this.dataset.requestType;
            const routeToUserId = this.querySelector('[name="route_to_user_id"]').value;
            const routingNotes = this.querySelector('[name="routing_notes"]').value;
            const submitButton = this.querySelector('button[type="submit"]');
            
            if (!routeToUserId || !routingNotes) {
                window.ictNotify({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select a staff member and provide routing notes.',
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 3000,
                    customClass: { popup: 'ict-toast' }
                });
                return;
            }
            
            submitButton.disabled = true;
            submitButton.textContent = 'Rerouting...';
            
            try {
                const requestData = {
                    task_assignment_id: parseInt(taskId),
                    request_id: parseInt(requestId),
                    route_to_user_id: parseInt(routeToUserId),
                    routing_notes: routingNotes,
                    request_type: requestType
                };
                
                const response = await fetch('<?= site_url('staff/my-task/route') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(requestData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    window.ictNotify({
                        icon: 'success',
                        title: 'Task Rerouted',
                        text: result.message,
                        toast: true,
                        position: 'bottom-end',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'ict-toast' }
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    throw new Error(result.message || 'Failed to route task');
                }
            } catch (error) {
                window.ictNotify({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Failed to route task. Please try again.',
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 4000,
                    customClass: { popup: 'ict-toast' }
                });
                
                submitButton.disabled = false;
                submitButton.textContent = 'Reroute Task';
            }
        });
    });

    // Handle Take Request (claim an unassigned request)
    document.querySelectorAll('.take-task-btn').forEach(button => {
        button.addEventListener('click', async function() {
            const requestId = this.dataset.requestId;
            const requestType = this.dataset.requestType;
            const requestNo = this.dataset.requestNo;
            const btn = this;

            const confirmed = window.ictConfirm
                ? (await window.ictConfirm({
                    title: 'Take Request',
                    text: 'Take "' + requestNo + '" and assign it to yourself?',
                    icon: 'question',
                    confirmButtonText: 'Take It',
                    confirmButtonColor: '#087b43',
                })).isConfirmed
                : confirm('Take "' + requestNo + '" and assign it to yourself?');

            if (!confirmed) return;

            btn.disabled = true;
            btn.textContent = 'Taking...';

            try {
                const response = await fetch('<?= site_url('staff/my-task/take') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        request_id: parseInt(requestId),
                        request_type: requestType,
                    }),
                });

                const result = await response.json();

                if (result.success) {
                    window.ictNotify({
                        icon: 'success',
                        title: 'Request Taken',
                        text: result.message,
                        toast: true,
                        position: 'bottom-end',
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'ict-toast' },
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    throw new Error(result.message || 'Failed to take request');
                }
            } catch (error) {
                window.ictNotify({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Failed to take request. Please try again.',
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 4000,
                    customClass: { popup: 'ict-toast' },
                });
                btn.disabled = false;
                btn.textContent = 'Take Request';
            }
        });
    });

    // Load routing history when modal opens
    document.querySelectorAll('[data-modal-open^="routing-history-"]').forEach(button => {
        button.addEventListener('click', async function() {
            const modalId = this.dataset.modalOpen;
            const modal = document.getElementById(modalId);
            const container = modal.querySelector('.routing-history-container');
            const requestId = container.dataset.requestId;
            const requestType = container.dataset.requestType;
            
            try {
                const response = await fetch(`<?= site_url('staff/my-task/routing-history/') ?>${requestId}?request_type=${encodeURIComponent(requestType)}`);
                const result = await response.json();
                
                if (result.success && result.history && result.history.length > 0) {
                    let html = '<div class="routing-history-timeline">';
                    
                    result.history.forEach(item => {
                        const metadata = item.metadata ? JSON.parse(item.metadata) : {};
                        const date = new Date(item.created_at);
                        
                        html += `
                            <div class="history-item">
                                <div class="history-item-header">
                                    <span class="history-item-title">Task Routed</span>
                                    <span class="history-item-date">${date.toLocaleString()}</span>
                                </div>
                                <div class="history-item-users">
                                    <strong>From:</strong> ${escapeHtml(item.from_display_name || 'Unknown')}
                                    <strong>→ To:</strong> ${escapeHtml(item.to_display_name || 'Unknown')}
                                </div>
                                ${item.notes ? `<div class="history-item-notes">${escapeHtml(item.notes)}</div>` : ''}
                            </div>
                        `;
                    });
                    
                    html += '</div>';
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="history-empty">No routing history available for this task.</div>';
                }
            } catch (error) {
                container.innerHTML = '<div class="history-empty" style="color: var(--danger);">Failed to load routing history.</div>';
            }
        });
    });

    // Load task details when View Details button is clicked
    document.querySelectorAll('.view-details-btn').forEach(button => {
        button.addEventListener('click', async function() {
            const taskId = this.dataset.taskId;
            const modalId = this.dataset.modalOpen;
            const modal = document.getElementById(modalId);
            const container = modal.querySelector('.task-details-container');
            
            // Show loading state
            container.innerHTML = '<p class="muted">Loading task details...</p>';
            
            try {
                const response = await fetch(`<?= site_url('staff/my-task/task-details/') ?>${taskId}`);
                const result = await response.json();
                
                if (result.success && result.request && result.task) {
                    const request = result.request;
                    const task = result.task;
                    
                    let html = '<div class="detail-grid">';
                    
                    // Request Information Section
                    html += '<div class="detail-section">';
                    html += '<h3>Request Information</h3>';
                    html += '<dl>';
                    html += `<dt>Reference No:</dt>`;
                    html += `<dd>${escapeHtml(request.request_no)}</dd>`;
                    html += `<dt>Type:</dt>`;
                    html += `<dd><span class="task-type-badge task-type-${escapeHtml(task.request_type)}">${escapeHtml(request.type_label)}</span></dd>`;
                    html += `<dt>Status:</dt>`;
                    html += `<dd><span class="chip chip-${escapeHtml(request.status.toLowerCase())}">${escapeHtml(request.status)}</span></dd>`;
                    html += `<dt>Date Created:</dt>`;
                    html += `<dd>${new Date(request.created_at).toLocaleString()}</dd>`;
                    if (request.is_priority) {
                        html += `<dt>Priority:</dt>`;
                        html += `<dd><span style="color: #dc2626; font-weight: 600;">YES</span></dd>`;
                    }
                    html += '</dl>';
                    html += '</div>';
                    
                    // Client Information Section
                    html += '<div class="detail-section">';
                    html += '<h3>Client Information</h3>';
                    html += '<dl>';
                    html += `<dt>Name:</dt>`;
                    html += `<dd>${escapeHtml(request.client_name)}</dd>`;
                    html += `<dt>Contact:</dt>`;
                    html += `<dd>${escapeHtml(request.contact_number)}</dd>`;
                    html += `<dt>Email:</dt>`;
                    html += `<dd>${escapeHtml(request.email || 'N/A')}</dd>`;
                    html += `<dt>Office/Campus:</dt>`;
                    html += `<dd>${escapeHtml(request.office)}</dd>`;
                    
                    // Add program/course and year level for ID requests
                    if (task.request_type === 'id_request' || task.request_type === 'replacement') {
                        html += `<dt>Program/Strand:</dt>`;
                        html += `<dd>${escapeHtml(request.program_strand || 'N/A')}</dd>`;
                        html += `<dt>Year Level:</dt>`;
                        html += `<dd>${escapeHtml(request.year_level || 'N/A')}</dd>`;
                        html += `<dt>Section:</dt>`;
                        html += `<dd>${escapeHtml(request.section || 'N/A')}</dd>`;
                    }
                    
                    html += '</dl>';
                    html += '</div>';
                    
                    // Service Details Section (for ICT Service Requests) - Full width
                    if (task.request_type === 'repair_request') {
                        html += '<div class="detail-section full">';
                        html += '<h3>Service Type</h3>';
                        
                        if (request.service_types) {
                            html += '<ul class="service-type-list">';
                            if (request.service_types.network) html += '<li>Network</li>';
                            if (request.service_types.hardware) html += '<li>Hardware</li>';
                            if (request.service_types.software) html += '<li>Software</li>';
                            if (request.service_types.it_assistance) html += '<li>IT Assistance</li>';
                            if (request.service_types.others) html += '<li>Others</li>';
                            html += '</ul>';
                        }

                        html += '</div>';
                        
                        if (request.service_description) {
                            html += '<div class="detail-section full">';
                            html += '<h3>Service Description</h3>';
                            html += `<p>${escapeHtml(request.service_description)}</p>`;
                            html += '</div>';
                        }
                    }

                    if (task.request_type === 'institutional_email_request') {
                        html += '<div class="detail-section full">';
                        html += '<h3>Issue Description</h3>';
                        html += `<p>${escapeHtml(request.service_description || 'N/A')}</p>`;
                        html += '</div>';
                    }
                    
                    // ID Type Section for ID requests - Full width
                    if (task.request_type === 'id_request' || task.request_type === 'replacement') {
                        html += '<div class="detail-section full">';
                        html += '<h3>ID Request Details</h3>';
                        html += '<dl>';
                        if (task.request_type === 'id_request') {
                            html += `<dt>ID Type:</dt>`;
                            html += `<dd>${escapeHtml(request.id_type || 'N/A')}</dd>`;
                        } else {
                            html += `<dt>OR Number:</dt>`;
                            html += `<dd>${escapeHtml(request.or_number || 'N/A')}</dd>`;
                        }
                        html += '</dl>';
                        html += '</div>';
                    }
                    
                    // Assignment Notes Section - Full width
                    if (task.assignment_notes && task.assignment_notes.trim() !== '') {
                        html += '<div class="detail-section full">';
                        html += '<h3>Assignment Information</h3>';
                        html += '<dl>';
                        html += `<dt>Assigned By:</dt>`;
                        html += `<dd>${escapeHtml(request.assigned_by || 'Unknown')} on ${new Date(task.assigned_at).toLocaleString()}</dd>`;
                        html += `<dt>Assignment Notes:</dt>`;
                        html += `<dd>${escapeHtml(task.assignment_notes)}</dd>`;
                        html += '</dl>';
                        html += '</div>';
                    } else {
                        html += '<div class="detail-section full">';
                        html += '<h3>Assignment Information</h3>';
                        html += '<dl>';
                        html += `<dt>Assigned By:</dt>`;
                        html += `<dd>${escapeHtml(request.assigned_by || 'Unknown')} on ${new Date(task.assigned_at).toLocaleString()}</dd>`;
                        html += '</dl>';
                        html += '</div>';
                    }
                    
                    html += '</div>'; // Close detail-grid
                    
                    container.innerHTML = html;
                } else {
                    throw new Error(result.message || 'Failed to load task details');
                }
            } catch (error) {
                container.innerHTML = '<div style="color: var(--danger); padding: 2rem; text-align: center;">Failed to load task details. Please try again.</div>';
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
