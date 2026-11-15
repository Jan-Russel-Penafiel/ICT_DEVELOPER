<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$assignments = $assignments ?? [];
$statusCounts = $statusCounts ?? [];
$currentStatus = $currentStatus ?? '';
$search = $search ?? '';
$unreadCount = $unreadCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>My Tasks</h1>
        <p class="muted">View and manage your assigned tasks</p>
    </div>
    <div class="heading-actions">
        <button type="button" id="notifications-btn" class="btn-secondary">
            <svg class="icon"><use href="/assets/icons.svg#bell"/></svg>
            <?php if ($unreadCount > 0): ?>
                <span class="badge"><?= min($unreadCount, 99) ?><?= $unreadCount > 99 ? '+' : '' ?></span>
            <?php endif; ?>
        </button>
    </div>
</header>

<!-- Status Summary Cards -->
<div class="status-cards">
    <?php
    $statuses = [
        ['key' => 'pending', 'label' => 'Pending', 'color' => '#fef3c7'],
        ['key' => 'assigned', 'label' => 'Assigned', 'color' => '#dbeafe'],
        ['key' => 'in_progress', 'label' => 'In Progress', 'color' => '#ccfbf1'],
        ['key' => 'completed', 'label' => 'Completed', 'color' => '#d1fae5'],
    ];
    ?>
    <?php foreach ($statuses as $status): ?>
        <div class="status-card" style="border-left: 4px solid <?= $status['color'] ?>">
            <div class="status-count"><?= $statusCounts[$status['key']] ?? 0 ?></div>
            <div class="status-label"><?= $status['label'] ?></div>
        </div>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel-filters">
        <form method="get" action="<?= base_url('staff/my-tasks') ?>" class="filter-form">
            <input type="search" name="search" value="<?= esc($search) ?>" placeholder="Search tasks..." class="search-input">
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="pending" <?= $currentStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="assigned" <?= $currentStatus === 'assigned' ? 'selected' : '' ?>>Assigned</option>
                <option value="in_progress" <?= $currentStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="completed" <?= $currentStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </form>
    </div>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Requester</th>
                    <th>Equipment</th>
                    <th>Issue</th>
                    <th>Status</th>
                    <th>Assigned</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($assignments)): ?>
                    <tr>
                        <td colspan="8" class="text-center muted">No tasks assigned to you</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($assignments as $task): ?>
                        <tr>
                            <td><strong><?= esc($task['request_no']) ?></strong></td>
                            <td><?= esc($task['requester']) ?></td>
                            <td><?= esc($task['equipment']) ?></td>
                            <td class="text-ellipsis" title="<?= esc($task['issue']) ?>">
                                <?= esc(mb_substr($task['issue'], 0, 40)) ?><?= mb_strlen($task['issue']) > 40 ? '...' : '' ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= esc($task['status']) ?>">
                                    <?= esc(ucfirst(str_replace('_', ' ', $task['status']))) ?>
                                </span>
                            </td>
                            <td>
                                <small><?= date('M d, Y', strtotime($task['assigned_at'])) ?></small>
                            </td>
                            <td>
                                <?php if (!empty($task['assignment_notes'])): ?>
                                    <button type="button" class="btn-link view-notes-btn" data-notes="<?= esc($task['assignment_notes']) ?>">
                                        View Notes
                                    </button>
                                <?php else: ?>
                                    <span class="muted">No notes</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn-sm btn-primary update-status-btn" 
                                    data-request-id="<?= esc($task['request_id']) ?>" 
                                    data-current-status="<?= esc($task['status']) ?>"
                                    data-request-no="<?= esc($task['request_no']) ?>">
                                    Update Status
                                </button>
                                <a href="<?= base_url('staff/my-tasks/' . $task['request_id']) ?>" class="btn-sm btn-secondary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Update Status Modal -->
<div id="status-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="status-modal-title">Update Task Status</h2>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="status-form">
            <input type="hidden" id="status-request-id" name="request_id">
            <div class="form-group">
                <label for="new-status">New Status *</label>
                <select id="new-status" name="status" required class="form-control">
                    <option value="">Select new status...</option>
                </select>
            </div>
            <div class="form-group">
                <label for="status-notes">Status Update Notes * (min. 10 characters)</label>
                <textarea id="status-notes" name="notes" rows="4" minlength="10" maxlength="1000" required class="form-control" placeholder="Describe the work done or current progress..."></textarea>
                <small class="muted"><span id="status-note-count">0</span>/1000 characters (minimum 10)</small>
                <small class="error" id="status-notes-error" style="display:none;"></small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary cancel-status-btn">Cancel</button>
                <button type="submit" class="btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- Notes Modal -->
<div id="notes-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Assignment Notes</h2>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div id="notes-content" class="notes-content"></div>
        <div class="modal-actions">
            <button type="button" class="btn-secondary close-notes-btn">Close</button>
        </div>
    </div>
</div>

<style>
.status-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}
.status-card {
    background: white;
    padding: 1.5rem;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.status-count {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}
.status-label {
    color: #6b7280;
    font-size: 0.875rem;
}
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}
.modal-content {
    background: white;
    padding: 2rem;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}
.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
}
.form-group {
    margin-bottom: 1rem;
}
.form-control {
    width: 100%;
    padding: 0.5rem;
    border: 1px solid #ccc;
    border-radius: 4px;
}
.modal-actions {
    display: flex;
    gap: 0.5rem;
    justify-content: flex-end;
    margin-top: 1.5rem;
}
.notes-content {
    padding: 1rem;
    background: #f9fafb;
    border-radius: 4px;
    white-space: pre-wrap;
}
.status-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.85rem;
    font-weight: 500;
}
.status-pending { background: #fef3c7; color: #92400e; }
.status-assigned { background: #dbeafe; color: #1e40af; }
.status-in_progress { background: #ccfbf1; color: #115e59; }
.status-completed { background: #d1fae5; color: #065f46; }
.error {
    color: #dc2626;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}
.btn-link {
    background: none;
    border: none;
    color: #2563eb;
    text-decoration: underline;
    cursor: pointer;
    padding: 0;
}
.badge {
    background: #dc2626;
    color: white;
    padding: 0.125rem 0.5rem;
    border-radius: 10px;
    font-size: 0.75rem;
    margin-left: 0.5rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusModal = document.getElementById('status-modal');
    const notesModal = document.getElementById('notes-modal');
    const statusForm = document.getElementById('status-form');
    const updateButtons = document.querySelectorAll('.update-status-btn');
    const viewNotesButtons = document.querySelectorAll('.view-notes-btn');
    const closeButtons = document.querySelectorAll('.modal-close, .cancel-status-btn, .close-notes-btn');
    const statusSelect = document.getElementById('new-status');
    const notesTextarea = document.getElementById('status-notes');
    const noteCount = document.getElementById('status-note-count');

    // Status transitions
    const transitions = {
        'pending': ['in_progress', 'cancelled'],
        'assigned': ['in_progress', 'cancelled'],
        'in_progress': ['completed', 'cancelled']
    };

    // Open status modal
    updateButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const requestId = this.dataset.requestId;
            const currentStatus = this.dataset.currentStatus;
            const requestNo = this.dataset.requestNo;

            document.getElementById('status-request-id').value = requestId;
            document.getElementById('status-modal-title').textContent = `Update Status - ${requestNo}`;

            // Populate status options based on current status
            statusSelect.innerHTML = '<option value="">Select new status...</option>';
            const validTransitions = transitions[currentStatus] || [];
            validTransitions.forEach(status => {
                const option = document.createElement('option');
                option.value = status;
                option.textContent = status.split('_').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
                statusSelect.appendChild(option);
            });

            if (validTransitions.length === 0) {
                statusSelect.innerHTML = '<option value="">No valid transitions available</option>';
            }

            statusModal.style.display = 'flex';
        });
    });

    // View notes modal
    viewNotesButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const notes = this.dataset.notes;
            document.getElementById('notes-content').textContent = notes;
            notesModal.style.display = 'flex';
        });
    });

    // Close modals
    closeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            statusModal.style.display = 'none';
            notesModal.style.display = 'none';
            statusForm.reset();
        });
    });

    // Character count
    notesTextarea.addEventListener('input', function() {
        noteCount.textContent = this.value.length;
        const error = document.getElementById('status-notes-error');

        if (this.value.length < 10 && this.value.length > 0) {
            error.textContent = `At least ${10 - this.value.length} more characters required`;
            error.style.display = 'block';
        } else if (this.value.length > 1000) {
            error.textContent = 'Notes cannot exceed 1000 characters';
            error.style.display = 'block';
        } else {
            error.style.display = 'none';
        }
    });

    // Submit status update
    statusForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);

        if (data.notes.length < 10) {
            alert('Status update notes must be at least 10 characters long');
            return;
        }

        fetch('<?= base_url('staff/my-tasks/status') ?>', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert(result.message || 'Status update failed');
            }
        })
        .catch(err => {
            console.error('Update error:', err);
            alert('An error occurred while updating the status');
        });
    });
});
</script>

<?= $this->endSection() ?>
