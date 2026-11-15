<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$requests = $requests ?? [];
$department = $department ?? null;
$viewType = $viewType ?? 'all';
$unreadCount = $unreadCount ?? 0;
?>
<header class="page-heading">
    <div>
        <h1>Task Manager - Requests</h1>
        <p class="muted">
            <?php if ($viewType === 'all'): ?>
                All requests across MIT and MIS departments
            <?php else: ?>
                <?= esc($department) ?> Department requests
            <?php endif; ?>
        </p>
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

<section class="panel">
    <div class="panel-filters">
        <input type="search" id="search-box" placeholder="Search by request #, requester, or equipment..." class="search-input">
        <select id="status-filter" class="filter-select">
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="assigned">Assigned</option>
            <option value="in_progress">In Progress</option>
            <option value="completed">Completed</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>

    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Request #</th>
                    <th>Requester</th>
                    <th>Contact</th>
                    <th>Equipment</th>
                    <th>Issue</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="9" class="text-center muted">No requests found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <tr data-request-id="<?= esc($request['id']) ?>" data-status="<?= esc($request['status']) ?>">
                            <td><strong><?= esc($request['request_no']) ?></strong></td>
                            <td><?= esc($request['requester']) ?></td>
                            <td><?= esc($request['contact']) ?></td>
                            <td><?= esc($request['equipment']) ?></td>
                            <td class="text-ellipsis" title="<?= esc($request['issue']) ?>">
                                <?= esc(mb_substr($request['issue'], 0, 50)) ?><?= mb_strlen($request['issue']) > 50 ? '...' : '' ?>
                            </td>
                            <td>
                                <span class="status-badge status-<?= esc($request['status']) ?>">
                                    <?= esc(ucfirst(str_replace('_', ' ', $request['status']))) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($request['assigned_to_username'])): ?>
                                    <?= esc($request['assigned_to_username']) ?>
                                    <br><small class="muted"><?= date('M d, Y', strtotime($request['assigned_at'])) ?></small>
                                <?php else: ?>
                                    <span class="muted">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('M d, Y', strtotime($request['created_at'])) ?></td>
                            <td>
                                <button type="button" class="btn-sm btn-primary assign-btn" data-request-id="<?= esc($request['id']) ?>" data-request-no="<?= esc($request['request_no']) ?>">
                                    <?= !empty($request['assigned_to_username']) ? 'Reassign' : 'Assign' ?>
                                </button>
                                <a href="<?= base_url('staff/tasks/' . $request['id']) ?>" class="btn-sm btn-secondary">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Assignment Modal -->
<div id="assign-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modal-title">Assign Task</h2>
            <button type="button" class="modal-close" aria-label="Close">&times;</button>
        </div>
        <form id="assign-form">
            <input type="hidden" id="assign-request-id" name="request_id">
            <div class="form-group">
                <label for="assign-staff">Assign To Staff Member *</label>
                <select id="assign-staff" name="assigned_to_user_id" required class="form-control">
                    <option value="">Select staff member...</option>
                </select>
                <small class="error" id="staff-error" style="display:none;"></small>
            </div>
            <div class="form-group">
                <label for="assign-notes">Assignment Notes (Optional)</label>
                <textarea id="assign-notes" name="assignment_notes" rows="4" maxlength="1000" class="form-control" placeholder="Provide context or instructions for this task..."></textarea>
                <small class="muted"><span id="note-count">0</span>/1000 characters</small>
                <small class="error" id="notes-error" style="display:none;"></small>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary cancel-btn">Cancel</button>
                <button type="submit" class="btn-primary">Assign Task</button>
            </div>
        </form>
    </div>
</div>

<!-- Notifications Panel -->
<div id="notifications-panel" class="notifications-panel" style="display:none;">
    <div class="notifications-header">
        <h3>Notifications</h3>
        <button type="button" class="close-btn">&times;</button>
    </div>
    <div class="notifications-list" id="notifications-list">
        <p class="muted text-center">Loading...</p>
    </div>
</div>

<style>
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
.status-cancelled { background: #fee2e2; color: #991b1b; }
.error {
    color: #dc2626;
    font-size: 0.875rem;
    margin-top: 0.25rem;
}
.notifications-panel {
    position: fixed;
    top: 0;
    right: 0;
    width: 400px;
    height: 100vh;
    background: white;
    box-shadow: -2px 0 10px rgba(0,0,0,0.1);
    z-index: 999;
    overflow-y: auto;
}
.notifications-header {
    padding: 1rem;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.notifications-list {
    padding: 1rem;
}
.notification-item {
    padding: 0.75rem;
    border-bottom: 1px solid #e5e7eb;
    cursor: pointer;
}
.notification-item:hover {
    background: #f9fafb;
}
.notification-item.unread {
    background: #eff6ff;
    font-weight: 500;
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
    const modal = document.getElementById('assign-modal');
    const assignForm = document.getElementById('assign-form');
    const assignButtons = document.querySelectorAll('.assign-btn');
    const closeButtons = document.querySelectorAll('.modal-close, .cancel-btn');
    const staffSelect = document.getElementById('assign-staff');
    const notesTextarea = document.getElementById('assign-notes');
    const noteCount = document.getElementById('note-count');
    const searchBox = document.getElementById('search-box');
    const statusFilter = document.getElementById('status-filter');
    const notificationsBtn = document.getElementById('notifications-btn');
    const notificationsPanel = document.getElementById('notifications-panel');

    // Load staff members
    function loadStaff() {
        fetch('<?= base_url('staff/tasks/staff/available') ?>')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.staff) {
                    staffSelect.innerHTML = '<option value="">Select staff member...</option>';
                    data.staff.forEach(staff => {
                        const option = document.createElement('option');
                        option.value = staff.user_id;
                        option.textContent = staff.username;
                        staffSelect.appendChild(option);
                    });
                } else {
                    document.getElementById('staff-error').textContent = 'No staff members available for assignment';
                    document.getElementById('staff-error').style.display = 'block';
                }
            })
            .catch(err => console.error('Failed to load staff:', err));
    }

    // Open modal
    assignButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const requestId = this.dataset.requestId;
            const requestNo = this.dataset.requestNo;
            document.getElementById('assign-request-id').value = requestId;
            document.getElementById('modal-title').textContent = this.textContent.includes('Reassign') 
                ? `Reassign Task ${requestNo}` 
                : `Assign Task ${requestNo}`;
            loadStaff();
            modal.style.display = 'flex';
        });
    });

    // Close modal
    closeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            modal.style.display = 'none';
            assignForm.reset();
        });
    });

    // Character count
    notesTextarea.addEventListener('input', function() {
        noteCount.textContent = this.value.length;
        if (this.value.length > 1000) {
            document.getElementById('notes-error').textContent = 'Notes cannot exceed 1000 characters';
            document.getElementById('notes-error').style.display = 'block';
        } else {
            document.getElementById('notes-error').style.display = 'none';
        }
    });

    // Submit assignment
    assignForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);

        fetch('<?= base_url('staff/tasks/assign') ?>', {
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
                alert(result.message || 'Assignment failed');
            }
        })
        .catch(err => {
            console.error('Assignment error:', err);
            alert('An error occurred while assigning the task');
        });
    });

    // Search and filter
    function filterTable() {
        const searchTerm = searchBox.value.toLowerCase();
        const status = statusFilter.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr[data-request-id]');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.dataset.status.toLowerCase();
            const matchesSearch = text.includes(searchTerm);
            const matchesStatus = !status || rowStatus === status;

            row.style.display = matchesSearch && matchesStatus ? '' : 'none';
        });
    }

    searchBox.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);

    // Notifications
    notificationsBtn.addEventListener('click', function() {
        notificationsPanel.style.display = 'block';
        loadNotifications();
    });

    document.querySelector('.notifications-panel .close-btn').addEventListener('click', function() {
        notificationsPanel.style.display = 'none';
    });

    function loadNotifications() {
        fetch('<?= base_url('staff/tasks/notifications/list') ?>')
            .then(res => res.json())
            .then(data => {
                const list = document.getElementById('notifications-list');
                if (data.success && data.notifications.length > 0) {
                    list.innerHTML = data.notifications.map(n => `
                        <div class="notification-item ${n.is_read ? '' : 'unread'}" data-id="${n.id}">
                            <p>${n.message}</p>
                            <small class="muted">${new Date(n.created_at).toLocaleString()}</small>
                        </div>
                    `).join('');
                } else {
                    list.innerHTML = '<p class="muted text-center">No notifications</p>';
                }
            })
            .catch(err => {
                console.error('Failed to load notifications:', err);
                document.getElementById('notifications-list').innerHTML = '<p class="error text-center">Failed to load notifications</p>';
            });
    }
});
</script>

<?= $this->endSection() ?>
