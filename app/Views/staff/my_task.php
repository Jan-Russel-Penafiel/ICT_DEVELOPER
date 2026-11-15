<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$tasks = $tasks ?? [];
$typeCounts = $typeCounts ?? [];
$completedCount = $completedCount ?? 0;
$requestTypeFilter = $requestTypeFilter ?? 'all';
$availableStaff = $availableStaff ?? [];
?>
<header class="page-heading">
    <div>
        <h1>My Tasks</h1>
        <p class="muted">Manage your assigned tasks and route them to fellow staff members.</p>
    </div>
</header>

<!-- Request Type Filter Tabs -->
<nav class="account-tabs" aria-label="Task type views">
    <a href="<?= site_url('staff/my-task') ?>" 
       class="account-tab <?= $requestTypeFilter === 'all' || !$requestTypeFilter ? 'is-active' : '' ?>">
        All Tasks <span><?= array_sum($typeCounts) ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=repair_request') ?>" 
       class="account-tab <?= $requestTypeFilter === 'repair_request' ? 'is-active' : '' ?>">
        ICT Service Requests <span><?= $typeCounts['repair_request'] ?? 0 ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=id_request') ?>" 
       class="account-tab <?= $requestTypeFilter === 'id_request' ? 'is-active' : '' ?>">
        ID Queue <span><?= $typeCounts['id_request'] ?? 0 ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=replacement') ?>" 
       class="account-tab <?= $requestTypeFilter === 'replacement' ? 'is-active' : '' ?>">
        Lost-ID Replacements <span><?= $typeCounts['replacement'] ?? 0 ?></span>
    </a>
    <a href="<?= site_url('staff/my-task?type=completed') ?>" 
       class="account-tab <?= $requestTypeFilter === 'completed' ? 'is-active' : '' ?>">
        Completed Tasks <span><?= $completedCount ?></span>
    </a>
</nav>

<!-- Tasks Table -->
<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'my-tasks-table', 
        'title' => $requestTypeFilter && $requestTypeFilter !== 'all' 
            ? ($requestTypeFilter === 'repair_request' ? 'ICT Service Requests' 
                : ($requestTypeFilter === 'id_request' ? 'ID Queue' 
                    : ($requestTypeFilter === 'replacement' ? 'Lost-ID Replacements' 
                        : 'Completed Tasks')))
            : 'All tasks', 
        'count' => count($tasks), 
        'searchPlaceholder' => 'Search tasks'
    ]) ?>
    <div class="table-wrap">
        <table id="my-tasks-table" class="data-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Client / Student</th>
                    <th>Office / Campus</th>
                    <th>Status</th>
                    <th>Assigned Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $task): 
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
                        <span class="row-main"><?= esc($task['client_name']) ?></span>
                        <span class="row-detail"><?= esc($task['contact_number']) ?></span>
                    </td>
                    <td><?= esc($task['office']) ?></td>
                    <td><span class="chip chip-<?= esc(strtolower($task['status'])) ?>"><?= esc(ucfirst($task['status'])) ?></span></td>
                    <td>
                        <?= date('M d, Y', strtotime($task['assigned_at'])) ?>
                        <?php if (!empty($task['assigned_by_username'])): ?>
                            <span class="row-detail">By: <?= esc($task['assigned_by_username']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <?php if ($task['request_type'] === 'repair_request'): ?>
                                <a href="<?= site_url('staff/repairs') ?>" class="button small outline">View Details</a>
                            <?php elseif ($task['request_type'] === 'id_request'): ?>
                                <a href="<?= site_url('staff/ids') ?>" class="button small outline">View Details</a>
                            <?php elseif ($task['request_type'] === 'replacement'): ?>
                                <a href="<?= site_url('staff/replacements') ?>" class="button small outline">View Details</a>
                            <?php endif; ?>
                            
                            <?php 
                            // Check if task is completed/closed
                            $isCompleted = in_array(strtolower($task['status']), ['completed', 'rejected', 'released', 'cancelled'], true);
                            ?>
                            
                            <?php if (!$isCompleted): ?>
                                <button type="button" 
                                        class="button small" 
                                        data-modal-open="route-task-<?= $task['id'] ?>">
                                    Route Task
                                </button>
                            <?php endif; ?>
                            
                            <button type="button" 
                                    class="button small outline" 
                                    data-modal-open="routing-history-<?= $task['request_id'] ?>-<?= $task['request_type'] ?>">
                                History
                            </button>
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
                                : ($requestTypeFilter === 'id_request' ? 'ID Queue tasks' : 'Lost-ID Replacement tasks') ?> assigned to you.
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

<!-- Route Task Modals -->
<?php foreach ($tasks as $task): ?>
<dialog id="route-task-<?= $task['id'] ?>" class="modal">
    <header class="modal-header">
        <h2>Route Task — <?= esc($task['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close>×</button>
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
                            <?php elseif ($task['request_type'] === 'id_request'): ?>
                                ID Request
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
            
            <label class="full">Route to Staff Member
                <select name="route_to_user_id" required>
                    <option value="">-- Select staff member --</option>
                    <?php foreach ($availableStaff as $staff): ?>
                        <option value="<?= $staff['user_id'] ?>">
                            <?= esc($staff['username']) ?> (<?= esc($staff['department']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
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
                <button type="submit" class="button">Route Task</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Routing History Modal -->
<dialog id="routing-history-<?= $task['request_id'] ?>-<?= $task['request_type'] ?>" class="modal modal-large">
    <header class="modal-header">
        <h2>Routing History — <?= esc($task['request_no']) ?></h2>
        <button type="button" class="modal-close" data-modal-close>×</button>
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
<?php endforeach; ?>

<style>
/* Account Tabs Style (matching institutional accounts page) */
.account-tabs {
    display: flex;
    gap: 4px;
    margin: 0 0 18px;
    border-bottom: 1px solid var(--line);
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
    max-width: 800px;
}

@media (max-width: 640px) {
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
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const csrfHeader = document.querySelector('meta[name="csrf-header"]')?.content;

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
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please select a staff member and provide routing notes.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    customClass: { popup: 'ict-toast' }
                });
                return;
            }
            
            submitButton.disabled = true;
            submitButton.textContent = 'Routing...';
            
            try {
                const response = await fetch('<?= site_url('staff/my-task/route') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        [csrfHeader]: csrfToken
                    },
                    body: JSON.stringify({
                        task_assignment_id: parseInt(taskId),
                        request_id: parseInt(requestId),
                        route_to_user_id: parseInt(routeToUserId),
                        routing_notes: routingNotes,
                        request_type: requestType
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Task Routed',
                        text: result.message,
                        toast: true,
                        position: 'top-end',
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
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Failed to route task. Please try again.',
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 4000,
                    customClass: { popup: 'ict-toast' }
                });
                
                submitButton.disabled = false;
                submitButton.textContent = 'Route Task';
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
                const response = await fetch(`<?= site_url('staff/my-task/routing-history/') ?>${requestId}?request_type=${requestType}`);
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
                                    <strong>From:</strong> ${item.from_username || 'Unknown'} 
                                    <strong>→ To:</strong> ${item.to_username || 'Unknown'}
                                </div>
                                ${item.notes ? `<div class="history-item-notes">${item.notes}</div>` : ''}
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
});
</script>

<?= $this->endSection() ?>
