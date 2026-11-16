<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$staff = $staff ?? [];
$department = $department ?? null;
$viewType = $viewType ?? 'none';
$availableUsers = $availableUsers ?? [];
?>
<header class="page-heading">
    <div>
        <h1>My Staff</h1>
        <p class="muted">
            <?php if ($viewType === 'all'): ?>
                Manage staff members across MIT and MIS departments
            <?php else: ?>
                Manage <?= esc($department) ?> Department staff members
            <?php endif; ?>
        </p>
    </div>
    <div class="heading-actions">
        <button type="button" class="button" data-modal-open="create-staff-account-modal">
            <svg class="nav-icon"><use href="#icon-users"></use></svg>
            <span>Create Account</span>
        </button>
        <?php if (!empty($availableUsers)): ?>
            <button type="button" class="button secondary" data-modal-open="add-staff-modal">
                <span>Add Existing User</span>
            </button>
        <?php endif; ?>
    </div>
</header>

<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'staff-table',
        'title' => 'Staff members',
        'count' => count($staff),
        'searchPlaceholder' => 'Search staff members...'
    ]) ?>
    <div class="table-wrap">
        <table id="staff-table" class="data-table">
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Active Tasks</th>
                    <th>In Progress</th>
                    <th>Completed</th>
                    <th>Total Assigned</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($staff)): ?>
                    <tr class="empty-row">
                        <td colspan="8">No staff members found. Click "Add Staff Member" to get started.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($staff as $member): ?>
                        <tr>
                            <td>
                                <span class="row-main"><?= esc($member['username']) ?></span>
                                <span class="row-detail">User ID: <?= esc($member['user_id']) ?></span>
                            </td>
                            <td>
                                <?php
                                    $roleLabels = [
                                        'ict' => 'ICT Staff',
                                        'registrar' => 'Registrar',
                                        'cashier' => 'Cashier',
                                        'admin' => 'Administrator',
                                        'ict_director' => 'ICT Director',
                                        'mit_chairperson' => 'MIT Chairperson',
                                        'mis_chairperson' => 'MIS Chairperson',
                                    ];
                                    $role = $member['role'] ?? 'Unknown';
                                    $roleLabel = $roleLabels[$role] ?? ucfirst(str_replace('_', ' ', $role));
                                ?>
                                <span class="chip"><?= esc($roleLabel) ?></span>
                            </td>
                            <td>
                                <span class="chip"><?= esc($member['department'] ?? 'Unassigned') ?></span>
                            </td>
                            <td>
                                <strong><?= $member['task_counts']['assigned'] ?? 0 ?></strong>
                            </td>
                            <td>
                                <strong><?= $member['task_counts']['in_progress'] ?? 0 ?></strong>
                            </td>
                            <td>
                                <strong><?= $member['task_counts']['completed'] ?? 0 ?></strong>
                            </td>
                            <td>
                                <strong><?= $member['total_tasks'] ?></strong>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <button type="button" class="button small outline view-details-btn" 
                                        data-user-id="<?= esc($member['user_id']) ?>"
                                        data-username="<?= esc($member['username']) ?>">
                                        View Details
                                    </button>
                                    <button type="button" class="button small danger remove-staff-btn" 
                                        data-user-id="<?= esc($member['user_id']) ?>"
                                        data-username="<?= esc($member['username']) ?>">
                                        Remove
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Create Staff Account Modal -->
<dialog id="create-staff-account-modal" class="modal modal-wide">
    <header class="modal-header">
        <h2>Create Staff Account</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close">×</button>
    </header>
    <div class="modal-body">
        <form id="create-staff-account-form" class="grid">
            <label class="full">Username *
                <input type="text" id="create-username" name="username" required minlength="3" maxlength="50" placeholder="e.g., john.smith, jsmith">
                <small class="muted">Minimum 3 characters, maximum 50 characters</small>
                <small class="error" id="username-error" style="display:none;"></small>
            </label>
            
            <label class="full">Email Address *
                <input type="email" id="create-email" name="email" required placeholder="e.g., jsmith@example.com">
                <small class="error" id="email-error" style="display:none;"></small>
            </label>
            
            <label class="full">Password *
                <input type="password" id="create-password" name="password" required minlength="8" placeholder="Minimum 8 characters">
                <small class="muted">Minimum 8 characters</small>
                <small class="error" id="password-error" style="display:none;"></small>
            </label>
            
            <label class="full">Confirm Password *
                <input type="password" id="create-password-confirm" name="password_confirm" required minlength="8" placeholder="Re-enter password">
                <small class="error" id="password-confirm-error" style="display:none;"></small>
            </label>
            
            <label class="full">Role *
                <select id="create-role" name="role" required>
                    <option value="">Select role...</option>
                    <option value="ict">ICT Staff - ID production, accounts, resets and repairs</option>
                    <option value="registrar">Registrar - Campus ID release work</option>
                    <option value="cashier">Cashier - Campus replacement payments</option>
                </select>
                <small class="muted">Determines access permissions for the staff member</small>
                <small class="error" id="role-error" style="display:none;"></small>
            </label>
            
            <?php if ($viewType === 'all'): ?>
                <label class="full">Department *
                    <select id="create-department-select" name="department" required>
                        <option value="">Select department...</option>
                        <option value="MIT">MIT - Management Information Technology</option>
                        <option value="MIS">MIS - Management Information Systems</option>
                    </select>
                    <small class="error" id="department-error" style="display:none;"></small>
                </label>
            <?php else: ?>
                <input type="hidden" name="department" value="<?= esc($department) ?>">
                <p class="muted full">This account will be created in the <strong><?= esc($department) ?></strong> department.</p>
            <?php endif; ?>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button">Create Account</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Add Staff Modal -->
<dialog id="add-staff-modal" class="modal modal-wide">
    <header class="modal-header">
        <h2>Add Staff Member</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close">×</button>
    </header>
    <div class="modal-body">
        <form id="add-staff-form" class="grid">
            <label class="full">Select User *
                <select id="add-user-select" name="user_id" required>
                    <option value="">Choose a user...</option>
                    <?php foreach ($availableUsers as $availUser): ?>
                        <option value="<?= esc($availUser->id) ?>">
                            <?= esc($availUser->username) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            
            <?php if ($viewType === 'all'): ?>
                <label class="full">Department *
                    <select id="add-department-select" name="department" required>
                        <option value="">Select department...</option>
                        <option value="MIT">MIT - Management Information Technology</option>
                        <option value="MIS">MIS - Management Information Systems</option>
                    </select>
                </label>
            <?php else: ?>
                <input type="hidden" name="department" value="<?= esc($department) ?>">
                <p class="muted">This user will be added to the <strong><?= esc($department) ?></strong> department.</p>
            <?php endif; ?>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button">Add Staff Member</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Staff Details Modal -->
<dialog id="staff-details-modal" class="modal modal-wide">
    <header class="modal-header">
        <div>
            <h2 id="details-username">Staff Member Details</h2>
            <p class="muted" id="details-department"></p>
        </div>
        <button type="button" class="modal-close" data-modal-close aria-label="Close">×</button>
    </header>
    <div class="modal-body">
        <div id="staff-details-content">
            <p class="muted">Loading...</p>
        </div>
    </div>
</dialog>

<style>
.heading-actions {
    display: flex;
    gap: 0.5rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addStaffForm = document.getElementById('add-staff-form');
    const createAccountForm = document.getElementById('create-staff-account-form');
    const viewDetailsButtons = document.querySelectorAll('.view-details-btn');
    const removeStaffButtons = document.querySelectorAll('.remove-staff-btn');

    // Create staff account
    if (createAccountForm) {
        createAccountForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Clear previous errors
            document.querySelectorAll('.error').forEach(el => el.style.display = 'none');
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // Validate password match
            if (data.password !== data.password_confirm) {
                document.getElementById('password-confirm-error').textContent = 'Passwords do not match';
                document.getElementById('password-confirm-error').style.display = 'block';
                return;
            }
            
            // Validate department is selected
            if (!data.department || data.department === '') {
                alert('Please select a department');
                return;
            }
            
            // Validate role is selected
            if (!data.role || data.role === '') {
                alert('Please select a role');
                return;
            }
            
            // Remove password_confirm from data (not needed by server)
            delete data.password_confirm;

            // Debug: log the data being sent
            console.log('Creating staff account with data:', data);

            fetch('<?= base_url('staff/my-staff/create-account') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            })
            .then(res => {
                console.log('Response status:', res.status);
                return res.json();
            })
            .then(result => {
                console.log('Response data:', result);
                if (result.success) {
                    alert(result.message + '\n\nThe new staff member has been created and added to your department.');
                    location.reload();
                } else {
                    if (result.errors) {
                        // Display validation errors
                        let errorMessage = 'Validation errors:\n\n';
                        Object.keys(result.errors).forEach(field => {
                            const errorEl = document.getElementById(field + '-error');
                            if (errorEl) {
                                errorEl.textContent = result.errors[field];
                                errorEl.style.display = 'block';
                            }
                            errorMessage += `${field}: ${result.errors[field]}\n`;
                        });
                        console.error('Validation errors:', result.errors);
                        alert(errorMessage);
                    } else {
                        alert(result.message || 'Failed to create staff account');
                    }
                }
            })
            .catch(err => {
                console.error('Create account error:', err);
                alert('An error occurred while creating the staff account');
            });
        });
    }

    // Add staff member
    if (addStaffForm) {
        addStaffForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);

            fetch('<?= base_url('staff/my-staff/add') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    alert(result.message);
                    location.reload();
                } else {
                    alert(result.message || 'Failed to add staff member');
                }
            })
            .catch(err => {
                console.error('Add staff error:', err);
                alert('An error occurred while adding the staff member');
            });
        });
    }

    // View staff details
    viewDetailsButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            const username = this.dataset.username;

            document.getElementById('details-username').textContent = username;
            document.getElementById('staff-details-content').innerHTML = '<p class="muted">Loading...</p>';

            const modal = document.getElementById('staff-details-modal');
            if (modal) {
                modal.showModal();
            }

            fetch(`<?= base_url('staff/my-staff/') ?>${userId}/details`)
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        const stats = result.statistics;
                        const statusCounts = stats.status_counts;
                        const roleLabels = {
                            'ict': 'ICT Staff',
                            'registrar': 'Registrar',
                            'cashier': 'Cashier',
                            'admin': 'Administrator',
                            'ict_director': 'ICT Director',
                            'mit_chairperson': 'MIT Chairperson',
                            'mis_chairperson': 'MIS Chairperson'
                        };
                        const roleLabel = roleLabels[result.staff.role] || result.staff.role.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase());

                        document.getElementById('details-department').textContent = 
                            `${result.staff.department} Department · ${roleLabel}`;

                        let html = '<div class="grid">';
                        html += '<div><strong>Pending:</strong> ' + (statusCounts.pending || 0) + '</div>';
                        html += '<div><strong>Assigned:</strong> ' + (statusCounts.assigned || 0) + '</div>';
                        html += '<div><strong>In Progress:</strong> ' + (statusCounts.in_progress || 0) + '</div>';
                        html += '<div><strong>Completed:</strong> ' + (statusCounts.completed || 0) + '</div>';
                        html += '<div class="full"><strong>Total Tasks:</strong> ' + stats.total_tasks + '</div>';
                        html += '</div>';

                        if (stats.recent_assignments && stats.recent_assignments.length > 0) {
                            html += '<h3 style="margin-top:1.5rem;margin-bottom:0.5rem;">Recent Assignments</h3>';
                            html += '<ul style="margin:0;padding-left:1.5rem;">';
                            stats.recent_assignments.forEach(assignment => {
                                html += `<li>${assignment.request_no} - ${assignment.status}</li>`;
                            });
                            html += '</ul>';
                        }

                        document.getElementById('staff-details-content').innerHTML = html;
                    } else {
                        document.getElementById('staff-details-content').innerHTML = 
                            '<p class="error">' + result.message + '</p>';
                    }
                })
                .catch(err => {
                    console.error('Fetch details error:', err);
                    document.getElementById('staff-details-content').innerHTML = 
                        '<p class="error">Failed to load staff details</p>';
                });
        });
    });

    // Remove staff member
    removeStaffButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            const username = this.dataset.username;

            if (!confirm(`Remove ${username} from your department? This will unassign them from all future task assignments.`)) {
                return;
            }

            fetch(`<?= base_url('staff/my-staff/') ?>${userId}/remove`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    alert(result.message);
                    location.reload();
                } else {
                    alert(result.message || 'Failed to remove staff member');
                }
            })
            .catch(err => {
                console.error('Remove staff error:', err);
                alert('An error occurred while removing the staff member');
            });
        });
    });
});
</script>

<?= $this->endSection() ?>
