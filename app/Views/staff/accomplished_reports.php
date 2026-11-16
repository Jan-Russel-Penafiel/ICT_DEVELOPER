<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$accomplishedTasks = $accomplishedTasks ?? [];
$staffMembers = $staffMembers ?? [];
$staffCounts = $staffCounts ?? [];
$tasksByStaff = $tasksByStaff ?? [];
$staffFilter = $staffFilter ?? 'all';
$monthFilter = $monthFilter ?? date('m');
$yearFilter = $yearFilter ?? date('Y');
$availableYears = $availableYears ?? [];
$totalCount = $totalCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>Accomplished Reports</h1>
        <p class="muted">View finished tasks by all ICT staff members with monthly and yearly filters.</p>
    </div>
    <div class="row-actions">
        <button type="button" class="button" onclick="printAccomplishedReports()">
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
    'tableId' => 'accomplished-tasks-table',
    'ariaLabel' => 'Accomplished report filters',
    'summary' => 'Matching tasks',
    'count' => count($accomplishedTasks),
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
            array_values(array_unique(array_map(static fn ($task) => ['value' => $task['office'], 'label' => $task['office']], $accomplishedTasks)))
        )],
        ['label' => 'Status', 'column' => 5, 'options' => [
            ['value' => '', 'label' => 'All statuses'],
            ['value' => 'Completed', 'label' => 'Completed'],
            ['value' => 'Rejected', 'label' => 'Rejected'],
            ['value' => 'Released', 'label' => 'Released'],
            ['value' => 'Cancelled', 'label' => 'Cancelled'],
        ]],
    ],
]) ?>



<!-- Accomplished Tasks Table -->
<section class="table-workspace" id="printable-section">
    <?= view('components/table_toolbar', [
        'tableId' => 'accomplished-tasks-table', 
        'title' => 'Accomplished tasks', 
        'count' => count($accomplishedTasks), 
        'searchPlaceholder' => 'Search accomplished tasks'
    ]) ?>
    <div class="table-wrap">
        <table id="accomplished-tasks-table" class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Assigned To</th>
                    <th>Client / Student</th>
                    <th>Office / Campus</th>
                    <th>Status</th>
                    <th>Assigned Date</th>
                    <th>Completed Date</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($accomplishedTasks as $task): 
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
                        <?= date('M d, Y', strtotime($task['assigned_at'])) ?>
                        <span class="row-detail"><?= date('h:i A', strtotime($task['assigned_at'])) ?></span>
                    </td>
                    <td>
                        <?php if (!empty($task['completed_at'])): ?>
                            <?= date('M d, Y', strtotime($task['completed_at'])) ?>
                            <span class="row-detail"><?= date('h:i A', strtotime($task['completed_at'])) ?></span>
                        <?php else: ?>
                            <span class="muted">N/A</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($accomplishedTasks === []): ?>
                <tr class="empty-row">
                    <td colspan="8">
                        <?php 
                        $monthName = $monthFilter ? date('F', mktime(0, 0, 0, (int)$monthFilter, 1)) : '';
                        ?>
                        No accomplished tasks found for 
                        <?php if ($staffFilter !== 'all'): ?>
                            the selected staff member in 
                        <?php endif; ?>
                        <?= $monthName ? esc($monthName) . ' ' : '' ?><?= esc($yearFilter) ?>.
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
    const table = document.getElementById('accomplished-tasks-table');
    if (table && typeof initDataTable === 'function') {
        initDataTable('accomplished-tasks-table');
    }
});

// Print function
function printAccomplishedReports() {
    window.print();
}
</script>

<?= $this->endSection() ?>
