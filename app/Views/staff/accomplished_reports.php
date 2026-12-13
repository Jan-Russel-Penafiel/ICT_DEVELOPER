<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$accomplishedTasks = $accomplishedTasks ?? [];
$staffMembers = $staffMembers ?? [];
$staffCounts = $staffCounts ?? [];
$tasksByStaff = $tasksByStaff ?? [];
$staffFilter = $staffFilter ?? 'all';
$totalCount = $totalCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>Accomplishments</h1>
        <p class="muted">View finished tasks by all ICT staff members with monthly and yearly filters.</p>
    </div>
    <?php ob_start(); ?>
    <div class="filter-print-controls">
        <label for="accomplished-filter" class="filter-label">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
            </svg>
            <select id="accomplished-filter" class="filter-dropdown">
                <option value="all">All Completed</option>
                <option value="weekly">By Week</option>
                <option value="monthly">By Month</option>
            </select>
        </label>
        <div id="accomplished-week-picker-container" class="date-picker-container" style="display: none;">
            <label for="accomplished-week-picker" class="filter-label">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5v12a2 2 0 002 2z"/>
                </svg>
                <input type="week" id="accomplished-week-picker" class="date-picker-input">
            </label>
        </div>
        <div id="accomplished-month-picker-container" class="date-picker-container" style="display: none;">
            <label for="accomplished-month-picker" class="filter-label">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5v12a2 2 0 002 2z"/>
                </svg>
                <input type="month" id="accomplished-month-picker" class="date-picker-input">
            </label>
        </div>
        <button type="button" class="button small outline print-btn" onclick="printAccomplishedReports()">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H9v4a2 2 0 002 2zm6-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print
        </button>
    </div>
    <?php $accomplishedToolbarActions = trim(ob_get_clean()); ?>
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
            array_map(static fn ($staff) => ['value' => $staff['username'], 'label' => staff_account_label($staff)], $staffMembers)
        )],
        ['label' => 'Office / Campus', 'column' => 4, 'options' => array_merge(
            [['value' => '', 'label' => 'All offices']],
            array_map(
                static fn ($office) => ['value' => $office, 'label' => $office],
                array_unique(array_column($accomplishedTasks, 'office'))
            )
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
                $taskAssignedDate = date('Y-m-d', strtotime($task['assigned_at']));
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
                <tr data-date="<?= esc($taskAssignedDate) ?>">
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
                    <td colspan="8">No accomplished tasks found for the selected filters.</td>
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

/* Keep filters in single row */
.filter-bar {
    flex-wrap: nowrap;
}

.filter-bar label {
    flex: 1 1 140px;
    min-width: 0;
}

.filter-print-controls {
    display: flex;
    gap: 0.75rem;
    align-items: center;
    flex-wrap: wrap;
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
}

.filter-dropdown:focus,
.date-picker-input:focus {
    border-color: var(--forest);
    outline: none;
}

.date-picker-container {
    display: flex;
    align-items: center;
}

.date-picker-input {
    min-width: 160px;
}

@media(max-width:1200px){
    .filter-bar {
        flex-wrap: wrap;
    }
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
    .panel.filter-bar,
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
    // Initialize DataTable if available
    const table = document.getElementById('accomplished-tasks-table');
    if (table && typeof initDataTable === 'function') {
        initDataTable('accomplished-tasks-table');
    }

    const filter = document.getElementById('accomplished-filter');
    const weekPickerContainer = document.getElementById('accomplished-week-picker-container');
    const weekPicker = document.getElementById('accomplished-week-picker');
    const monthPickerContainer = document.getElementById('accomplished-month-picker-container');
    const monthPicker = document.getElementById('accomplished-month-picker');
    const tbody = table ? table.querySelector('tbody') : null;

    if (filter && weekPickerContainer && weekPicker && monthPickerContainer && monthPicker && tbody) {
        const rows = Array.from(tbody.querySelectorAll('tr:not(.empty-row)'));
        const emptyRow = tbody.querySelector('.empty-row');
        const currentDate = new Date();
        monthPicker.value = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}`;
        weekPicker.value = getISOWeekValue(currentDate);

        function getISOWeekValue(date) {
            const thursday = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
            thursday.setUTCDate(thursday.getUTCDate() + 4 - (thursday.getUTCDay() || 7));
            const isoYear = thursday.getUTCFullYear();
            const yearStart = new Date(Date.UTC(isoYear, 0, 1));
            const week = Math.ceil((((thursday - yearStart) / 86400000) + 1) / 7);
            return `${isoYear}-W${String(week).padStart(2, '0')}`;
        }

        function getISOWeekRange(weekValue) {
            const match = weekValue.match(/^(\d{4})-W(\d{2})$/);
            if (!match) return null;

            const year = Number(match[1]);
            const week = Number(match[2]);
            if (week < 1 || week > 53) return null;

            const januaryFourth = new Date(Date.UTC(year, 0, 4));
            const weekStart = new Date(januaryFourth);
            weekStart.setUTCDate(januaryFourth.getUTCDate() - (januaryFourth.getUTCDay() || 7) + 1 + (week - 1) * 7);
            const weekThursday = new Date(weekStart);
            weekThursday.setUTCDate(weekThursday.getUTCDate() + 3);
            if (weekThursday.getUTCFullYear() !== year) return null;

            const weekEnd = new Date(weekStart);
            weekEnd.setUTCDate(weekEnd.getUTCDate() + 6);

            const toDateString = date => date.toISOString().slice(0, 10);
            return { start: toDateString(weekStart), end: toDateString(weekEnd) };
        }

        function applyDateFilter() {
            const selectedMonth = monthPicker.value;
            const selectedWeek = filter.value === 'weekly' ? getISOWeekRange(weekPicker.value) : null;
            const search = document.querySelector('[data-table-search="accomplished-tasks-table"]')?.value.toLowerCase().trim() ?? '';
            const tableFilters = [...document.querySelectorAll('[data-table-filter="accomplished-tasks-table"]')];
            let visibleCount = 0;

            rows.forEach(row => {
                const rowDate = row.dataset.date || '';
                let matchesDate = true;
                if (filter.value === 'monthly') {
                    matchesDate = selectedMonth !== '' && rowDate.slice(0, 7) === selectedMonth;
                } else if (filter.value === 'weekly') {
                    matchesDate = selectedWeek !== null && rowDate >= selectedWeek.start && rowDate <= selectedWeek.end;
                }
                const matchesSearch = search === '' || row.textContent.toLowerCase().includes(search);
                const matchesFilters = tableFilters.every(select => {
                    if (select.value === '') return true;
                    const cellValue = row.cells[Number(select.dataset.column)]?.textContent.toLowerCase().trim() ?? '';
                    const filterValue = select.value.toLowerCase();
                    return select.dataset.exact === 'true' ? cellValue === filterValue : cellValue.includes(filterValue);
                });
                row.hidden = !(matchesDate && matchesSearch && matchesFilters);
                if (!row.hidden) visibleCount++;
            });

            document.querySelectorAll('[data-table-count="accomplished-tasks-table"], [data-filter-count="accomplished-tasks-table"]')
                .forEach(count => count.textContent = `${visibleCount} shown`);

            if (emptyRow) {
                emptyRow.hidden = visibleCount > 0;
            }
        }

        function updateDateFilter() {
            weekPickerContainer.style.display = filter.value === 'weekly' ? 'flex' : 'none';
            monthPickerContainer.style.display = filter.value === 'monthly' ? 'flex' : 'none';
            applyDateFilter();
        }

        filter.addEventListener('change', updateDateFilter);
        weekPicker.addEventListener('change', applyDateFilter);
        monthPicker.addEventListener('change', applyDateFilter);
        document.querySelectorAll('[data-table-filter="accomplished-tasks-table"]').forEach(select => {
            select.addEventListener('change', applyDateFilter);
        });
        const searchInput = document.querySelector('[data-table-search="accomplished-tasks-table"]');
        if (searchInput) searchInput.addEventListener('input', applyDateFilter);
        const applyFiltersButton = document.querySelector('[data-apply-filters="accomplished-tasks-table"]');
        if (applyFiltersButton) applyFiltersButton.addEventListener('click', applyDateFilter);
        const resetFiltersButton = document.querySelector('[data-reset-filters="accomplished-tasks-table"]');
        if (resetFiltersButton) resetFiltersButton.addEventListener('click', applyDateFilter);
        updateDateFilter();
    }
});

// Print function
function printAccomplishedReports() {
    window.print();
}
</script>

<?= $this->endSection() ?>
