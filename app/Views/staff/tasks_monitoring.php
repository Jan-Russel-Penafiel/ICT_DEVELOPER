<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$tasks = $tasks ?? [];
$staffMembers = $staffMembers ?? [];
$staffCounts = $staffCounts ?? [];
$tasksByStaff = $tasksByStaff ?? [];
$staffFilter = $staffFilter ?? 'all';
$statusFilter = $statusFilter ?? 'active';
$monthFilter = $monthFilter ?? '';
$yearFilter = $yearFilter ?? date('Y');
$availableYears = $availableYears ?? [];
$totalCount = $totalCount ?? 0;
$activeCount = $activeCount ?? 0;
$completedCount = $completedCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>Tasks Monitoring</h1>
        <p class="muted">Monitor all tasks assigned to ICT staff members with real-time status tracking.</p>
    </div>
    <div class="row-actions">
        <button type="button" class="button" onclick="printTasksMonitoring()">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 4px;">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Print
        </button>
    </div>
</header>

<?= view('components/filter_bar', [
    'tableId' => 'tasks-monitoring-table',
    'ariaLabel' => 'Task filters',
    'summary' => 'Matching tasks',
    'count' => count($tasks),
    'filters' => [
        ['label' => 'Type', 'column' => 1, 'options' => [
            ['value' => '', 'label' => 'All types'],
            ['value' => 'ICT Service', 'label' => 'ICT Service'],
            ['value' => 'ID Request', 'label' => 'ID Request'],
            ['value' => 'ID Replacement', 'label' => 'ID Replacement'],
        ]],
        ['label' => 'Assigned To', 'column' => 2, 'options' => array_merge(
            [['value' => '', 'label' => 'All staff']], 
            array_map(static fn ($staff) => ['value' => $staff['username'], 'label' => $staff['username']], $staffMembers)
        )],
        ['label' => 'Office / Campus', 'column' => 4, 'options' => array_merge(
            [['value' => '', 'label' => 'All offices']], 
            array_values(array_unique(array_map(static fn ($task) => ['value' => $task['office'], 'label' => $task['office']], $tasks)))
        )],
        ['label' => 'Status', 'column' => 5, 'options' => [
            ['value' => '', 'label' => 'All statuses'],
            ['value' => 'Pending', 'label' => 'Pending'],
            ['value' => 'Received', 'label' => 'Received'],
            ['value' => 'In progress', 'label' => 'In Progress'],
            ['value' => 'For assessment', 'label' => 'For Assessment'],
            ['value' => 'For conforme', 'label' => 'For Conforme'],
            ['value' => 'Completed', 'label' => 'Completed'],
            ['value' => 'Rejected', 'label' => 'Rejected'],
            ['value' => 'Released', 'label' => 'Released'],
            ['value' => 'Cancelled', 'label' => 'Cancelled'],
            ['value' => 'For printing', 'label' => 'For Printing'],
            ['value' => 'Ready for release', 'label' => 'Ready for Release'],
        ]],
        ['label' => 'Priority', 'column' => 6, 'options' => [
            ['value' => '', 'label' => 'All priorities'],
            ['value' => 'High Priority', 'label' => 'High Priority'],
            ['value' => 'Normal', 'label' => 'Normal'],
        ]],
    ],
]) ?>



<!-- Tasks Table -->
<section class="table-workspace" id="printable-section">
    <?= view('components/table_toolbar', [
        'tableId' => 'tasks-monitoring-table', 
        'title' => $statusFilter === 'active' ? 'Active tasks' : ($statusFilter === 'completed' ? 'Completed tasks' : 'All tasks'), 
        'count' => count($tasks), 
        'searchPlaceholder' => 'Search tasks'
    ]) ?>
    <div class="table-wrap">
        <table id="tasks-monitoring-table" class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Assigned To</th>
                    <th>Client / Student</th>
                    <th>Office / Campus</th>
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Assigned Date</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $task): 
                // Determine task type display
                $taskTypeLabel = 'Unknown';
                $taskDetail = '';
                if ($task['request_type'] === 'repair_request') {
                    $taskTypeLabel = 'ICT Service';
                    $serviceTypes = [];
                    if (!empty($task['service_type_network'])) $serviceTypes[] = 'Network';
                    if (!empty($task['service_type_hardware'])) $serviceTypes[] = 'Hardware';
                    if (!empty($task['service_type_software'])) $serviceTypes[] = 'Software';
                    if (!empty($task['service_type_it_assistance'])) $serviceTypes[] = 'IT Assistance';
                    if (!empty($task['service_type_others'])) $serviceTypes[] = 'Others';
                    $taskDetail = implode(', ', $serviceTypes);
                } elseif ($task['request_type'] === 'id_request') {
                    $taskTypeLabel = 'ID Request';
                    $taskDetail = 'New ID: ' . ($task['id_type'] ?? 'N/A');
                } elseif ($task['request_type'] === 'replacement') {
                    $taskTypeLabel = 'ID Replacement';
                    $taskDetail = 'Lost ID: ' . ($task['or_number'] ?? 'N/A');
                }
            ?>
                <tr>
                    <td>
                        <span class="row-main"><?= esc($task['request_no']) ?></span>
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
                        <span class="row-main"><?= esc($task['assigned_to_username'] ?? 'N/A') ?></span>
                        <?php if (!empty($task['assigned_by_username'])): ?>
                            <span class="row-detail">Assigned by: <?= esc($task['assigned_by_username']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="row-main"><?= esc($task['client_name']) ?></span>
                        <span class="row-detail"><?= esc($task['contact_number']) ?></span>
                    </td>
                    <td><?= esc($task['office']) ?></td>
                    <td>
                        <span class="chip chip-<?= esc(strtolower($task['status'])) ?>">
                            <?= esc(ucfirst($task['status'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if (!empty($task['is_priority']) && $task['is_priority'] == 1): ?>
                            <span class="priority-badge priority-high">High Priority</span>
                        <?php else: ?>
                            <span class="priority-badge priority-normal">Normal</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= date('M d, Y', strtotime($task['assigned_at'])) ?>
                        <span class="row-detail"><?= date('h:i A', strtotime($task['assigned_at'])) ?></span>
                    </td>
                    <td>
                        <?php if (!empty($task['updated_at'])): ?>
                            <?= date('M d, Y', strtotime($task['updated_at'])) ?>
                            <span class="row-detail"><?= date('h:i A', strtotime($task['updated_at'])) ?></span>
                        <?php else: ?>
                            <span class="muted">N/A</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($tasks === []): ?>
                <tr class="empty-row">
                    <td colspan="9">
                        <?php 
                        $monthName = $monthFilter ? date('F', mktime(0, 0, 0, (int)$monthFilter, 1)) : '';
                        $statusLabel = $statusFilter === 'active' ? 'active' : ($statusFilter === 'completed' ? 'completed' : '');
                        ?>
                        No <?= $statusLabel ?> tasks found
                        <?php if ($staffFilter !== 'all'): ?>
                            for the selected staff member
                        <?php endif; ?>
                        <?php if ($monthName): ?>
                            in <?= esc($monthName) ?> <?= esc($yearFilter) ?>
                        <?php elseif ($yearFilter): ?>
                            in <?= esc($yearFilter) ?>
                        <?php endif; ?>.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<style>
/* Account Tabs Style to Match Institutional Accounts Page */
.account-tabs {
    display: flex;
    gap: 4px;
    margin: 0 0 18px;
    border-bottom: 1px solid var(--line);
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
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
    display: inline-flex;
    min-width: 20px;
    justify-content: center;
    margin-left: 4px;
    padding: 2px 6px;
    border-radius: 999px;
    background: var(--mint);
    font-size: 10px;
}

.account-tab.is-active span {
    background: var(--forest);
    color: #fff;
}

/* Filter Panel Styling to Match Other Pages */
.panel.filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: flex-end;
    padding: 1rem;
    margin-bottom: 1.5rem;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 0.5rem;
}

.filter-form {
    display: flex;
    gap: 1rem;
    flex: 1;
    margin: 0;
}

.filter-form label {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.filter-form select {
    font-size: 14px;
    text-transform: none;
    font-weight: 400;
    color: var(--ink);
    letter-spacing: normal;
}

/* Task Type Badges */
.task-type-badge {
    display: inline-flex;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.task-type-repair_request {
    background: #dbeafe;
    color: #1e40af;
}

.task-type-id_request {
    background: #e0e7ff;
    color: #4338ca;
}

.task-type-replacement {
    background: #fef3c7;
    color: #92400e;
}

/* Status Chips */
.chip-pending {
    background: #fef3c7;
    color: #92400e;
}

.chip-received {
    background: #dbeafe;
    color: #1e40af;
}

.chip-in_progress,
.chip-in-progress {
    background: #e0e7ff;
    color: #4338ca;
}

.chip-for_assessment,
.chip-for-assessment {
    background: #fde68a;
    color: #78350f;
}

.chip-for_conforme,
.chip-for-conforme {
    background: #fed7aa;
    color: #9a3412;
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

.chip-for_printing,
.chip-for-printing {
    background: #e0e7ff;
    color: #4338ca;
}

.chip-ready_for_release,
.chip-ready-for-release {
    background: #bfdbfe;
    color: #1e3a8a;
}

/* Priority Badges */
.priority-badge {
    display: inline-flex;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}

.priority-high {
    background: #fee2e2;
    color: #991b1b;
}

.priority-normal {
    background: #f3f4f6;
    color: #6b7280;
}

/* Row details styling */
.row-main {
    display: block;
    font-weight: 600;
}

.row-detail {
    display: block;
    font-size: 11px;
    color: var(--muted);
    margin-top: 2px;
}

/* Empty row */
.empty-row td {
    text-align: center;
    padding: 3rem 1rem;
    color: var(--muted);
}

/* Print Styles */
@media print {
    body * {
        visibility: hidden;
    }
    
    #printable-section,
    #printable-section * {
        visibility: visible;
    }
    
    #printable-section {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    .table-toolbar,
    .page-heading,
    .account-tabs,
    .panel.filter-bar,
    .row-actions,
    .button {
        display: none !important;
    }
    
    .table-wrap {
        border: none;
        box-shadow: none;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        border: 1px solid #000;
        padding: 8px;
        text-align: left;
    }
    
    thead {
        background-color: #f0f0f0;
    }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .data-table {
        font-size: 12px;
    }
    
    .data-table th,
    .data-table td {
        padding: 8px;
    }
}

@media (max-width: 640px) {
    .table-wrap {
        overflow-x: auto;
    }
    
    .data-table {
        font-size: 12px;
    }
    
    .data-table th,
    .data-table td {
        padding: 8px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTable if available
    const table = document.getElementById('tasks-monitoring-table');
    if (table && typeof initDataTable === 'function') {
        initDataTable('tasks-monitoring-table');
    }
});

// Print function
function printTasksMonitoring() {
    window.print();
}
</script>

<?= $this->endSection() ?>
