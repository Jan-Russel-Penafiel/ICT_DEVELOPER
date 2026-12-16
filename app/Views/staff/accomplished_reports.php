<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$accomplishedTasks = $accomplishedTasks ?? [];
$staffMembers = $staffMembers ?? [];
$staffGroups = $staffGroups ?? [];
$teamCounts = $teamCounts ?? [];
$staffCounts = $staffCounts ?? [];
$tasksByStaff = $tasksByStaff ?? [];
$roleFilter = $roleFilter ?? '';
$staffFilter = $staffFilter ?? 'all';
$totalCount = $totalCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>Accomplishments</h1>
        <p class="muted">View finished tasks by all ICT staff members.</p>
    </div>
    <?php ob_start(); ?>
    <div class="filter-print-controls">
        <button type="button" class="button small outline print-btn" onclick="printAccomplishedReports()">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H9v4a2 2 0 002 2zm6-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print
        </button>
    </div>
    <?php $accomplishedToolbarActions = trim(ob_get_clean()); ?>
</header>

<nav class="account-tabs" aria-label="Select MIT or MIS staff">
    <a href="<?= site_url('staff/accomplished-reports') . '?role=chief_ict' ?>"
       class="account-tab <?= $roleFilter === 'chief_ict' ? 'is-active' : '' ?>">
        MIT
        <span><?= $teamCounts['chief_ict'] ?? 0 ?></span>
    </a>
    <a href="<?= site_url('staff/accomplished-reports') . '?role=chief_mis' ?>"
       class="account-tab <?= $roleFilter === 'chief_mis' ? 'is-active' : '' ?>">
        MIS
        <span><?= $teamCounts['chief_mis'] ?? 0 ?></span>
    </a>
</nav>
<?php if (isset($staffGroups[$roleFilter])): ?>
    <?php $teamLabel = $roleFilter === 'chief_ict' ? 'MIT' : 'MIS'; ?>
    <nav class="account-tabs" aria-label="Filter accomplishments by <?= esc($teamLabel) ?> staff">
        <a href="<?= site_url('staff/accomplished-reports') . '?role=' . rawurlencode($roleFilter) ?>"
           class="account-tab <?= $staffFilter === 'all' ? 'is-active' : '' ?>">
            All <?= esc($teamLabel) ?> Staff
            <span><?= $totalCount ?></span>
        </a>
        <?php foreach ($staffGroups[$roleFilter] as $staff): ?>
            <a href="<?= site_url('staff/accomplished-reports') . '?role=' . rawurlencode($roleFilter) . '&staff=' . rawurlencode($staff['username']) ?>"
               class="account-tab <?= $staffFilter === $staff['username'] ? 'is-active' : '' ?>">
                <?= esc(staff_account_label($staff)) ?>
                <span><?= $staffCounts[$staff['user_id']] ?? 0 ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>


<!-- Accomplished Tasks Table -->
<section class="table-workspace" id="printable-section">
    <?= view('components/table_toolbar', [
        'tableId' => 'accomplished-tasks-table', 
        'title' => 'Accomplished tasks', 
        'count' => count($accomplishedTasks), 
        'searchPlaceholder' => 'Search accomplished tasks',
        'leadingToolbar' => $accomplishedToolbarActions,
        'searchFixed' => true,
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
                } elseif ($task['request_type'] === 'institutional_email_request') {
                    $taskTypeLabel = 'Institutional Email Repair';
                    $taskDetail = $task['institutional_email'] ?? '';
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
                        <span class="row-main"><?= esc(! empty($task['assigned_to_username']) ? staff_account_label($task) : 'N/A') ?></span>
                        <?php if (!empty($task['assigned_by_username'])): ?>
                            <span class="row-detail">Assigned by: <?= esc(staff_account_label($task, 'assigned_by_')) ?></span>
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
                        <?= esc(format_manila_datetime($task['assigned_at'])) ?>
                    </td>
                    <td>
                        <?php if (!empty($task['completed_at'])): ?>
                            <?= esc(format_manila_datetime($task['completed_at'])) ?>
                        <?php else: ?>
                            <span class="muted">N/A</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
                <tr class="empty-row"<?= $accomplishedTasks !== [] ? ' hidden' : '' ?>>
                    <td colspan="8">
                        <?php if ($roleFilter === ''): ?>
                            Select MIT or MIS above to view their staff accomplishments.
                        <?php elseif ($staffFilter === 'all'): ?>
                            No accomplished tasks found for <?= esc($roleFilter === 'chief_ict' ? 'MIT' : 'MIS') ?> staff.
                        <?php else: ?>
                            No accomplished tasks found for this staff member.
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<style <?= csp_style_nonce() ?>>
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

.filter-print-controls {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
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
    .table-toolbar,
    .account-tabs,
    .filter-print-controls,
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
    .table-toolbar-actions .filter-print-controls {
        flex-wrap: nowrap;
    }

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

<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function() {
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
