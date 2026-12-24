<?= $this->extend('layouts/base') ?>
<?= $this->section('content') ?>
<?php
$links = $links ?? [];
$campuses = $campuses ?? [];
$canManageLinks = staff_can('ict_director');
$canCreateLinks = can('links.create');
$canViewQr = staff_can('ict_director', 'id_staff');
?>
<header class="page-heading">
    <div>
        <h1>ID registration links</h1>
        <p class="muted"><?= $canManageLinks ? 'Manage campus registration windows.' : ($canCreateLinks ? 'View and create campus registration windows.' : 'View campus registration windows.') ?></p>
    </div>
    <?php if ($canCreateLinks || $canManageLinks): ?>
        <div class="row-actions">
            <?php if ($canCreateLinks): ?><button type="button" class="button" data-modal-open="create-link">Create registration link</button><?php endif ?>
            <?= view('components/recycle_bin', ['queue' => 'links']) ?>
        </div>
    <?php endif ?>
</header>
<?php $years = array_unique(array_column($links, 'school_year')); sort($years); ?>
<?= view('components/filter_bar', [
    'tableId' => 'registration-links-table',
    'ariaLabel' => 'Registration link filters',
    'summary' => 'Matching links',
    'count' => count($links),
    'filters' => [
        ['label' => 'Campus', 'column' => 0, 'options' => array_merge([['value' => '', 'label' => 'All campuses']], array_map(static fn ($campus) => ['value' => $campus['id'], 'label' => $campus['name']], $campuses))],
        ['label' => 'School year', 'column' => 1, 'options' => array_merge([['value' => '', 'label' => 'All school years']], array_map(static fn ($year) => ['value' => $year, 'label' => $year], $years))],
    ],
]) ?>
<?php if ($canCreateLinks): ?><dialog id="create-link" class="modal modal-wide">
    <header class="modal-header">
        <h2>Create registration link</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <?php $retryCreate = session('open_modal') === 'create-link'; ?>
        <form method="post" class="grid" action="<?= site_url('staff/links') ?>">
            <?= csrf_field() ?>
            <label>Campus
                <select name="campus_id" required data-select2>
                    <?php foreach ($campuses as $campus): ?>
                        <option value="<?= (int) $campus['id'] ?>" <?= $retryCreate && (int) old('campus_id') === (int) $campus['id'] ? 'selected' : '' ?>><?= esc($campus['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>School year<input name="school_year" maxlength="20" placeholder="2026 or 2026-2027" value="<?= $retryCreate ? old('school_year') : '' ?>" required></label>
            <label>Opens<input type="datetime-local" name="opens_at" value="<?= $retryCreate ? old('opens_at') : '' ?>" required></label>
            <label>Closes<input type="datetime-local" name="closes_at" value="<?= $retryCreate ? old('closes_at') : '' ?>" required></label>
            <label>Release date<input type="date" name="release_date" value="<?= $retryCreate ? old('release_date') : '' ?>" required></label>
            <?= view('components/registration_form_fields', ['values' => [], 'modalId' => 'create-link']) ?>
            <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Create</button></div>
        </form>
    </div>
</dialog><?php endif ?>
<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'registration-links-table',
        'title' => 'Registration windows',
        'count' => count($links),
        'searchPlaceholder' => 'Search campus or school year',
        'searchFixed' => true,
    ]) ?>
    <div class="table-wrap">
        <table id="registration-links-table" class="data-table">
            <thead>
                <tr>
                    <th>Campus</th>
                    <th>School year</th>
                    <th>Window</th>
                    <th>Release date</th>
                    <th>Registration form</th>
                    <?php if ($canManageLinks || $canViewQr): ?><th>Actions</th><?php endif ?>
                </tr>
            </thead>
            <tbody><?php foreach ($links as $link): ?><tr>
                        <td><?= esc($link['campus']) ?></td>
                        <td><?= esc($link['school_year']) ?></td>
                        <td><?= esc(format_manila_datetime($link['opens_at'])) ?><span class="row-detail">Closes <?= esc(format_manila_datetime($link['closes_at'])) ?></span></td>
                        <td><?= esc(format_manila_date($link['release_date'])) ?><span class="row-detail"><?= (! empty($link['is_active']) && time() <= strtotime((string) $link['closes_at'])) ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <?php if (empty($link['google_form_url'])): ?>
                                Portal
                            <?php else: ?>
                                <a href="<?= site_url('register/' . rawurlencode($link['token'])) ?>">Google Forms</a>
                                <?php if (empty($link['google_form_id'])): ?>
                                    <span class="row-detail">Monitoring off</span>
                                <?php else: ?>
                                    <span class="row-detail"><?= $link['form_checked_at'] ? number_format((int) $link['form_response_count']) . ' total responses' : 'Not checked yet' ?></span>
                                    <?php if ($link['form_latest_at']): ?><span class="row-detail">Latest <?= esc(format_manila_datetime($link['form_latest_at'])) ?></span><?php endif ?>
                                    <?php if ($link['form_checked_at']): ?><span class="row-detail">Checked <?= esc(format_manila_datetime($link['form_checked_at'])) ?></span><?php endif ?>
                                    <?php if ($canCreateLinks): ?>
                                        <form method="post" action="<?= site_url('staff/links/' . $link['id'] . '/refresh') ?>">
                                            <?= csrf_field() ?>
                                            <button class="button small outline">Refresh responses</button>
                                        </form>
                                    <?php endif ?>
                                <?php endif ?>
                            <?php endif ?>
                        </td>
                        <?php if ($canManageLinks || $canViewQr): ?><td>
                            <div class="row-actions"><?php if ($canManageLinks): ?><button type="button" class="button small outline" data-modal-open="link-edit-<?= $link['id'] ?>">Edit</button><?php endif ?><?php if ($canViewQr): ?><a class="button small outline" href="<?= site_url('staff/links/' . $link['id'] . '/qr') ?>" target="_blank" rel="noopener">QR</a><?php endif ?>
                                <?php if ($canManageLinks): ?><form method="post" action="<?= site_url('staff/links/' . $link['id'] . '/delete') ?>" data-confirm="Move this registration link to the Recycle Bin? It will no longer be accessible."><?= csrf_field() ?><button class="button small danger">Delete</button></form><?php endif ?>
                            </div>
                        </td><?php endif ?>
                    </tr><?php endforeach ?><?php if ($links === []): ?><tr class="empty-row">
                        <td colspan="<?= $canManageLinks || $canViewQr ? 6 : 5 ?>">No registration links found.</td>
                    </tr><?php endif ?></tbody>
        </table>
    </div>
</section>
<?php if ($canManageLinks): foreach ($links as $link): ?><dialog id="link-edit-<?= $link['id'] ?>" class="modal modal-wide">
        <header class="modal-header">
            <h2>Edit registration link</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <div class="modal-body">
            <form method="post" class="grid" action="<?= site_url('staff/links/' . $link['id'] . '/edit') ?>"><?= csrf_field() ?><label>Campus<select name="campus_id" required data-select2><?php foreach ($campuses as $campus): ?><option value="<?= $campus['id'] ?>" <?= (int)$link['campus_id'] === (int)$campus['id'] ? 'selected' : '' ?>><?= esc($campus['name']) ?></option><?php endforeach ?></select></label><label>School year<input name="school_year" maxlength="20" placeholder="2026 or 2026-2027" value="<?= esc($link['school_year']) ?>" required></label><label>Opens<input type="datetime-local" name="opens_at" value="<?= esc(date('Y-m-d\TH:i', strtotime($link['opens_at']))) ?>" required></label><label>Closes<input type="datetime-local" name="closes_at" value="<?= esc(date('Y-m-d\TH:i', strtotime($link['closes_at']))) ?>" required></label><label>Release date<input type="date" name="release_date" value="<?= esc($link['release_date']) ?>" required></label><label>Availability<select name="is_active" required data-select2>
                        <option value="1" <?= $link['is_active'] ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= ! $link['is_active'] ? 'selected' : '' ?>>Inactive</option>
                    </select></label>
                <?= view('components/registration_form_fields', ['values' => $link, 'modalId' => 'link-edit-' . $link['id']]) ?>
                <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save changes</button></div>
            </form>
        </div>
    </dialog><?php endforeach; endif ?>
<script <?= csp_script_nonce() ?>>
document.querySelectorAll('input[name="school_year"]').forEach((input) => {
    input.addEventListener('blur', () => {
        const year = input.value.trim();
        if (/^[1-9]\d{3}$/.test(year) && Number(year) < 9999) {
            input.value = year + ' - ' + (Number(year) + 1);
        }
    });
});
</script>
<?= $this->endSection() ?>
