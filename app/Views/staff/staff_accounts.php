<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$groups = $groups ?? [];
$campuses = $campuses ?? [];
$users = $users ?? [];
$supervisors = $supervisors ?? [];
$staffAccountRoles = [
    'ict_director' => 'ICT Director',
    'chief_mis' => 'Chief - Management Information System',
    'chief_ict' => 'Chief - Information Communication Technology',
    'it_officer' => 'IT Officer',
    'information_system_analyst' => 'Information System Analyst',
    'technical_staff_ict' => 'Technical Staff - Information Communication Technology',
    'ict' => 'ICT Staff',
    'id_staff' => 'ID Staff',
];
?>
<header class="page-heading">
    <div>
        <h1>Staff accounts</h1>
        <p class="muted">Manage sign-in access, roles, and campus assignments.</p>
    </div>
    <div class="row-actions">
        <button type="button" class="button" data-modal-open="create-account">Create staff account</button>
        <?= view('components/recycle_bin', ['queue' => 'staff-accounts']) ?>
    </div>
</header>
<?= view('components/filter_bar', [
    'tableId' => 'staff-users-table',
    'ariaLabel' => 'Staff account filters',
    'summary' => 'Matching accounts',
    'count' => count($users),
    'filters' => [
        ['label' => 'Role', 'column' => 2, 'options' => array_merge([['value' => '', 'label' => 'All roles']], array_map(static fn ($key, $group) => ['value' => $key, 'label' => $group['title']], array_keys($groups), $groups))],
        ['label' => 'Campus', 'column' => 3, 'options' => array_merge([['value' => '', 'label' => 'All campuses']], array_map(static fn ($campus) => ['value' => $campus['id'], 'label' => $campus['name']], $campuses))],
        ['label' => 'Status', 'column' => 5, 'options' => [['value' => '', 'label' => 'All statuses'], ['value' => '1', 'label' => 'Active'], ['value' => '0', 'label' => 'Inactive']]],
    ],
]) ?>
<dialog id="create-account" class="modal modal-wide" data-open-on-error>
    <header class="modal-header">
        <h2>Create staff account</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid" action="<?= site_url('staff/users') ?>"><?= csrf_field() ?><label>Full name<input name="full_name" maxlength="160" required></label><label>Email address<input type="email" name="email" maxlength="254" required></label><label>Password<input type="password" name="password" minlength="8" required></label><label>Confirm password<input type="password" name="password_confirm" minlength="8" required></label><label>Role<select name="group" required data-select2><option value="">Select a role</option><?php foreach ($staffAccountRoles as $key => $title): ?><option value="<?= esc($key) ?>"><?= esc($title) ?></option><?php endforeach ?></select></label><label>Campus<select name="campus_id" data-select2>
                    <option value="">No campus restriction</option><?php foreach ($campuses as $campus): ?><option value="<?= $campus['id'] ?>"><?= esc($campus['name']) ?></option><?php endforeach ?>
                </select></label><label>Supervisor <span class="field-optional">(Triads/ICT In-charge or an MIT/MIS Chief)</span><select name="supervisor_user_id" data-select2>
                    <option value="">No supervisor</option><?php foreach ($supervisors as $supervisor): ?><option value="<?= $supervisor['id'] ?>"><?= esc(staff_account_label($supervisor)) ?></option><?php endforeach ?>
                </select></label>
            <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Create account</button></div>
        </form>
    </div>
</dialog>
<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'staff-users-table',
        'title' => 'User accounts',
        'count' => count($users),
        'searchPlaceholder' => 'Search staff accounts',
        'searchFixed' => true,
    ]) ?>
    <div class="table-wrap">
        <table id="staff-users-table" class="data-table">
            <thead>
                <tr>
                    <th>Full name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Campus</th>
                    <th>Supervisor</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody><?php foreach ($users as $user): ?><tr>
                        <td><?= esc($user['full_name']) ?></td>
                        <td><?= esc($user['email']) ?></td>
                        <td><?= esc($user['groups'] ?: 'Unassigned') ?></td>
                        <td><?= esc($user['campus'] ?: 'All campuses') ?></td>
                        <td><?= esc($user['supervisor_user_id'] ? staff_account_label($user, 'supervisor_') : 'None') ?></td>
                        <td><span class="chip"><?= $user['active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <div class="row-actions">
                                <button type="button" class="button small outline" data-modal-open="user-edit-<?= $user['id'] ?>">Edit</button>
                                <?php if ((int) $user['id'] !== (int) auth()->id()): ?>
                                    <form method="post" action="<?= site_url('staff/users/' . $user['id'] . '/delete') ?>" data-confirm="Move this staff account to the Recycle Bin? Sign-in will be blocked until restored. Assignments and history will be kept.">
                                        <?= csrf_field() ?><button class="button small danger">Delete</button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr><?php endforeach ?><?php if ($users === []): ?><tr class="empty-row">
                        <td colspan="7">No staff accounts found.</td>
                    </tr><?php endif ?></tbody>
        </table>
    </div>
</section>
<?php foreach ($users as $user): ?><dialog id="user-edit-<?= $user['id'] ?>" class="modal modal-wide">
        <header class="modal-header">
            <h2>Edit staff account</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/users/' . $user['id'] . '/edit') ?>"><?= csrf_field() ?><label>Full name<input name="full_name" maxlength="160" value="<?= esc($user['full_name']) ?>" required></label><label>Email<input type="email" name="email" maxlength="254" value="<?= esc($user['email']) ?>" required></label><label>Password <span class="muted">Leave blank to keep current</span><input type="password" name="password" minlength="8"></label><label>Confirm password<input type="password" name="password_confirm" minlength="8"></label><label>Role<select name="group" required data-select2><option value="">Select a role</option><?php foreach ($staffAccountRoles as $key => $title): ?><option value="<?= esc($key) ?>" <?= ($user['groups'] ?? '') === $key ? 'selected' : '' ?>><?= esc($title) ?></option><?php endforeach ?><?php if (($user['groups'] ?? '') !== '' && ! isset($staffAccountRoles[$user['groups']]) && isset($groups[$user['groups']])): ?><option value="<?= esc($user['groups']) ?>" selected><?= esc($groups[$user['groups']]['title']) ?> (current)</option><?php endif ?></select></label><label>Campus<select name="campus_id" data-select2>
                        <option value="">No campus restriction</option><?php foreach ($campuses as $campus): ?><option value="<?= $campus['id'] ?>" <?= (int)($user['campus_id'] ?? 0) === (int)$campus['id'] ? 'selected' : '' ?>><?= esc($campus['name']) ?></option><?php endforeach ?>
                    </select></label><label>Supervisor <span class="field-optional">(Triads/ICT In-charge or an MIT/MIS Chief)</span><select name="supervisor_user_id" data-select2>
                        <option value="">No supervisor</option><?php foreach ($supervisors as $supervisor): ?><option value="<?= $supervisor['id'] ?>" <?= (int)($user['supervisor_user_id'] ?? 0) === (int)$supervisor['id'] ? 'selected' : '' ?>><?= esc(staff_account_label($supervisor)) ?></option><?php endforeach ?>
                    </select></label><label>Status<select name="active" required data-select2>
                        <option value="1" <?= $user['active'] ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= ! $user['active'] ? 'selected' : '' ?>>Inactive</option>
                    </select></label>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save changes</button></div>
            </form>
        </div>
    </dialog><?php endforeach ?>
<?= $this->endSection() ?>
