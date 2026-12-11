<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$staff = $staff ?? [];
$viewType = $viewType ?? 'none';
$availableUsers = $availableUsers ?? [];
$supervisors = $supervisors ?? [];
$supervisorFilter = $supervisorFilter ?? 'all';
$supervisorLabel = $supervisorLabel ?? '';
$staffRoles = $staffRoles ?? [];

// Filter staff by the role of their supervising chief.
$filteredStaff = $staff;
if ($viewType === 'all' && $supervisorFilter !== 'all') {
    $filteredStaff = array_filter($staff, function($member) use ($supervisorFilter) {
        return ($member['supervisor_role'] ?? '') === $supervisorFilter;
    });
}

// Count staff by supervising chief role.
$mitCount = 0;
$misCount = 0;
foreach ($staff as $member) {
    if (($member['supervisor_role'] ?? '') === 'chief_ict') $mitCount++;
    elseif (($member['supervisor_role'] ?? '') === 'chief_mis') $misCount++;
}
?>
<header class="page-heading">
    <div>
        <h1>My Staff</h1>
        <p class="muted">
            <?php if ($viewType === 'all'): ?>
                Manage staff grouped by their supervising MIT or MIS chief
            <?php else: ?>
                Manage staff members supervised by you (<?= esc($supervisorLabel) ?>)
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

<?php if ($viewType === 'all'): ?>
<nav class="account-tabs" aria-label="Supervising chief role filter">
    <a href="<?= site_url('staff/my-staff') ?>" 
       class="account-tab <?= $supervisorFilter === 'all' ? 'is-active' : '' ?>">
        All Staff
        <span><?= count($staff) ?></span>
    </a>
    <a href="<?= site_url('staff/my-staff?role=chief_ict') ?>"
       class="account-tab <?= $supervisorFilter === 'chief_ict' ? 'is-active' : '' ?>">
        MIT Chief
        <span><?= $mitCount ?></span>
    </a>
    <a href="<?= site_url('staff/my-staff?role=chief_mis') ?>"
       class="account-tab <?= $supervisorFilter === 'chief_mis' ? 'is-active' : '' ?>">
        MIS Chief
        <span><?= $misCount ?></span>
    </a>
</nav>
<?php endif; ?>

<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'staff-table',
        'title' => $supervisorFilter === 'chief_ict'
            ? 'MIT Chief Staff'
            : ($supervisorFilter === 'chief_mis' ? 'MIS Chief Staff' : 'Staff members'),
        'count' => count($filteredStaff),
        'searchPlaceholder' => 'Search staff members...'
    ]) ?>
    <div class="table-wrap">
        <table id="staff-table" class="data-table">
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Role</th>
                    <th>Supervised By</th>
                    <th>Active Tasks</th>
                    <th>In Progress</th>
                    <th>Completed</th>
                    <th>Total Assigned</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredStaff)): ?>
                    <tr class="empty-row">
                        <td colspan="8">
                            <?php if ($supervisorFilter !== 'all'): ?>
                                No staff members are supervised by this chief role.
                            <?php else: ?>
                                No staff members found. Click "Create Account" to get started.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredStaff as $member): ?>
                        <tr>
                            <td>
                                <span class="row-main"><?= esc($member['full_name']) ?></span>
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
                                        'chief_ict' => 'Chief - Information Communication Technology',
                                        'chief_mis' => 'Chief - Management Information System',
                                        'it_officer' => 'IT Officer',
                                        'information_system_analyst' => 'Information System Analyst',
                                        'technical_staff_ict' => 'Technical Staff - Information Communication Technology',
                                        'id_staff' => 'ID Staff',
                                    ];
                                    $role = $member['role'] ?? 'Unknown';
                                    $roleLabel = $roleLabels[$role] ?? ucfirst(str_replace('_', ' ', $role));
                                ?>
                                <span class="chip"><?= esc($roleLabel) ?></span>
                            </td>
                            <td>
                                <?php
                                    $supervisorRoleLabels = [
                                        'chief_ict' => 'MIT Chief',
                                        'chief_mis' => 'MIS Chief',
                                    ];
                                    $memberSupervisorRole = $member['supervisor_role'] ?? '';
                                ?>
                                <span class="chip"><?= esc($supervisorRoleLabels[$memberSupervisorRole] ?? 'Unassigned') ?></span>
                            </td>
                            <td>
                                <strong><?= $member['task_counts']['active'] ?? 0 ?></strong>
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
                                        data-user-id="<?= esc($member['user_id']) ?>">
                                        View Details
                                    </button>
                                    <button type="button" class="button small danger remove-staff-btn" 
                                        data-user-id="<?= esc($member['user_id']) ?>"
                                        data-display-name="<?= esc(staff_account_label($member)) ?>">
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
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form id="create-staff-account-form" class="grid">
            <label class="full">Full name *
                <input type="text" id="create-username" name="username" required minlength="3" maxlength="50" placeholder="e.g., Juan Dela Cruz">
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
                <select id="create-role" name="role" required data-select2 data-placeholder="Select a staff role...">
                    <option value="">Select a staff role...</option>
                    <?php foreach ($staffRoles as $key => $title): ?>
                        <option value="<?= esc($key) ?>"><?= esc($title) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="muted">Determines access permissions for the staff member</small>
                <small class="error" id="role-error" style="display:none;"></small>
            </label>
            
            <?php if ($viewType === 'all'): ?>
                <label class="full">Supervised by *
                    <select id="create-supervisor-select" name="supervisor_user_id" required data-select2 data-placeholder="Select a chief...">
                        <option value="">Select a chief...</option>
                        <?php foreach ($supervisors as $supervisor): ?>
                            <?php
                                $supervisorRole = $supervisor->inGroup('chief_ict') ? 'MIT Chief' : 'MIS Chief';
                                $supervisorDisplay = staff_account_label([
                                    'full_name' => $supervisor->full_name ?? '',
                                    'username' => $supervisor->username,
                                    'roles' => $supervisor->getGroups(),
                                ]);
                            ?>
                            <option value="<?= esc($supervisor->id) ?>"><?= esc($supervisorDisplay . ' - ' . $supervisorRole) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="error" id="supervisor_user_id-error" style="display:none;"></small>
                </label>
            <?php else: ?>
                <p class="muted full">This account will be supervised by you (<strong><?= esc($supervisorLabel) ?></strong>).</p>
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
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form id="add-staff-form" class="grid">
            <label class="full">Select User *
                <select id="add-user-select" name="user_id" required data-select2 data-placeholder="Choose a user...">
                    <option value="">Choose a user...</option>
                    <?php foreach ($availableUsers as $availUser): ?>
                        <option value="<?= esc($availUser->id) ?>">
                            <?= esc(staff_account_label([
                                'full_name' => $availUser->full_name ?? '',
                                'username' => $availUser->username,
                                'roles' => $availUser->getGroups(),
                            ])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            
            <?php if ($viewType === 'all'): ?>
                <label class="full">Supervised by *
                    <select id="add-supervisor-select" name="supervisor_user_id" required data-select2 data-placeholder="Select a chief...">
                        <option value="">Select a chief...</option>
                        <?php foreach ($supervisors as $supervisor): ?>
                            <?php
                                $supervisorRole = $supervisor->inGroup('chief_ict') ? 'MIT Chief' : 'MIS Chief';
                                $supervisorDisplay = staff_account_label([
                                    'full_name' => $supervisor->full_name ?? '',
                                    'username' => $supervisor->username,
                                    'roles' => $supervisor->getGroups(),
                                ]);
                            ?>
                            <option value="<?= esc($supervisor->id) ?>"><?= esc($supervisorDisplay . ' - ' . $supervisorRole) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <p class="muted">This user will be supervised by you (<strong><?= esc($supervisorLabel) ?></strong>).</p>
            <?php endif; ?>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button">Add Staff Member</button>
            </div>
        </form>
    </div>
</dialog>

<!-- Staff Details Modal -->
<dialog id="staff-details-modal" class="modal modal-large staff-details-modal">
    <header class="modal-header">
        <h2 id="details-username">Staff Member Details</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <div id="staff-details-content">
            <p class="muted">Loading...</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="button secondary" data-modal-close>Close</button>
        </div>
    </div>
</dialog>

<style <?= csp_style_nonce() ?>>
.heading-actions {
    display: flex;
    gap: 0.5rem;
}

/* Account Tabs Style (matching My Task page) */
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

/* Staff Details Modal - matching Service Request Detail style */
.staff-details-modal .detail-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.staff-details-modal .detail-section {
    min-width: 0;
    background: #f8fafc;
    padding: 1rem;
    border-radius: 0.5rem;
}

.staff-details-modal .detail-section.full {
    grid-column: 1 / -1;
}

.staff-details-modal .detail-section h3 {
    margin: 0 0 1rem 0;
    font-size: 1rem;
    color: #047857;
    border-bottom: 2px solid #047857;
    padding-bottom: 0.5rem;
}

.staff-details-modal .detail-section dl {
    margin: 0;
}

.staff-details-modal .detail-section dt {
    font-weight: 600;
    margin-top: 0.75rem;
}

.staff-details-modal .detail-section dt:first-child {
    margin-top: 0;
}

.staff-details-modal .detail-section dd {
    margin: 0.25rem 0 0 0;
    overflow-wrap: anywhere;
}

.staff-details-modal {
    position: fixed;
    inset: 0;
    margin: auto;
    width: min(900px, calc(100% - 28px));
    max-height: calc(100dvh - 40px);
}

.staff-details-modal .modal-body {
    max-height: calc(100dvh - 160px);
    overflow-y: auto;
    overscroll-behavior: contain;
}

@media (max-width: 640px) {
    .staff-details-modal .detail-grid {
        grid-template-columns: minmax(0, 1fr);
    }

    .staff-details-modal .detail-section.full {
        grid-column: auto;
    }

    .account-tabs {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .account-tab {
        padding: 8px 10px;
        font-size: 11px;
    }
    
    .heading-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .heading-actions button {
        width: 100%;
    }
}
</style>

<script <?= csp_script_nonce() ?>>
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
            
            // Managers who oversee both chief roles must select the supervisor.
            if (<?= json_encode($viewType === 'all') ?> && !data.supervisor_user_id) {
                ictError('Validation Error', 'Please select a supervising chief');
                return;
            }
            
            // Validate role is selected
            if (!data.role || data.role === '') {
                ictError('Validation Error', 'Please select a role');
                return;
            }
            
            // Remove password_confirm from data (not needed by server)
            delete data.password_confirm;

            // Debug: log the data being sent
            console.log('Creating staff account with data:', data);

            fetch('<?= site_url('staff/my-staff/create-account') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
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
                    ictSuccess('Success!', result.message)
                        .then(() => location.reload());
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
                        ictError('Validation Failed', errorMessage);
                    } else {
                        ictError('Failed', result.message || 'Failed to create staff account');
                    }
                }
            })
            .catch(err => {
                console.error('Create account error:', err);
                ictError('Error', 'An error occurred while creating the staff account');
            });
        });
    }

    // Add staff member
    if (addStaffForm) {
        addStaffForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);

            fetch('<?= site_url('staff/my-staff/add') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    ictSuccess('Success!', result.message)
                        .then(() => location.reload());
                } else {
                    ictError('Failed', result.message || 'Failed to add staff member');
                }
            })
            .catch(err => {
                console.error('Add staff error:', err);
                ictError('Error', 'An error occurred while adding the staff member');
            });
        });
    }

    // View staff details
    viewDetailsButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            document.getElementById('details-username').textContent = 'Staff Member Details';
            document.getElementById('staff-details-content').innerHTML = '<p class="muted">Loading...</p>';

            const modal = document.getElementById('staff-details-modal');
            if (modal) {
                modal.showModal();
            }

            fetch(`<?= site_url('staff/my-staff/') ?>${userId}/details`)
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        const staff = result.staff;
                        const roleLabels = {
                            'ict': 'ICT Staff',
                            'registrar': 'Registrar',
                            'cashier': 'Cashier',
                            'admin': 'Administrator',
                            'ict_director': 'ICT Director',
                            'chief_ict': 'Chief - Information Communication Technology',
                            'chief_mis': 'Chief - Management Information System',
                            'it_officer': 'IT Officer',
                            'information_system_analyst': 'Information System Analyst',
                            'technical_staff_ict': 'Technical Staff - Information Communication Technology',
                            'id_staff': 'ID Staff',
                            'staff': 'Staff'
                        };
                        const roleLabel = roleLabels[staff.role] || String(staff.role || '').replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                        const escapeHtml = (value) => {
                            const div = document.createElement('div');
                            div.textContent = value == null ? '' : String(value);
                            return div.innerHTML;
                        };

                        document.getElementById('details-username').textContent = `Staff Details`;

                        let html = '<div class="detail-grid">';
                        
                        // Basic Information Section
                        html += '<div class="detail-section">';
                        html += '<h3>Basic Information</h3>';
                        html += '<dl>';
                        html += `<dt>User ID:</dt>`;
                        html += `<dd>${escapeHtml(staff.id)}</dd>`;
                        html += `<dt>Full name:</dt>`;
                        html += `<dd>${escapeHtml(staff.full_name)}</dd>`;
                        html += `<dt>Email:</dt>`;
                        html += `<dd>${staff.email ? escapeHtml(staff.email) : '<span class="muted">Not set</span>'}</dd>`;
                        html += `<dt>Status:</dt>`;
                        html += `<dd><span class="chip">${staff.active ? 'Active' : 'Inactive'}</span></dd>`;
                        html += '</dl>';
                        html += '</div>';
                        
                        // Role and supervision section
                        html += '<div class="detail-section">';
                        html += '<h3>Role and Supervision</h3>';
                        html += '<dl>';
                        html += `<dt>Role:</dt>`;
                        html += `<dd><span class="chip">${escapeHtml(roleLabel)}</span></dd>`;
                        html += `<dt>Supervised by:</dt>`;
                        html += `<dd>${staff.supervisor ? escapeHtml(staff.supervisor) : '<span class="muted">None</span>'}</dd>`;
                        html += `<dt>Campus:</dt>`;
                        html += `<dd>${escapeHtml(staff.campus || 'All Campuses')}</dd>`;
                        html += '</dl>';
                        html += '</div>';

                        const taskCounts = result.statistics.status_counts || {};
                        html += '<div class="detail-section full">';
                        html += '<h3>Task Summary</h3>';
                        html += '<dl>';
                        html += `<dt>Active Tasks:</dt><dd>${escapeHtml(taskCounts.active || 0)}</dd>`;
                        html += `<dt>In Progress:</dt><dd>${escapeHtml(taskCounts.in_progress || 0)}</dd>`;
                        html += `<dt>Completed:</dt><dd>${escapeHtml(taskCounts.completed || 0)}</dd>`;
                        html += `<dt>Total Assigned:</dt><dd>${escapeHtml(result.statistics.total_tasks || 0)}</dd>`;
                        html += '</dl>';
                        html += '</div>';

                        html += '</div>';

                        document.getElementById('staff-details-content').innerHTML = html;
                    } else {
                        const errP = document.createElement('p');
                        errP.className = 'error';
                        errP.textContent = result.message || 'Unable to load staff details.';
                        const container = document.getElementById('staff-details-content');
                        container.innerHTML = '';
                        container.appendChild(errP);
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
            const displayName = this.dataset.displayName;

            ictConfirm({
                title: 'Remove Staff Member?',
                text: `Remove ${displayName} from your supervision? This will unassign them from all future task assignments.`,
                icon: 'warning',
                confirmButtonText: 'Yes, Remove',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                fetch(`<?= site_url('staff/my-staff/') ?>${userId}/remove`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
                    }
                })
                .then(res => res.json())
                .then(result => {
                    if (result.success) {
                        ictSuccess('Removed!', result.message)
                            .then(() => location.reload());
                    } else {
                        ictError('Failed', result.message || 'Failed to remove staff member');
                    }
                })
                .catch(err => {
                    console.error('Remove staff error:', err);
                    ictError('Error', 'An error occurred while removing the staff member');
                });
            });
        });
    });
});
</script>

<?= $this->endSection() ?>
