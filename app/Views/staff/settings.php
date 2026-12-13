<?= $this->extend('layouts/base') ?><?= $this->section('content') ?><?php ob_start(); ?><button type="button" class="button" data-modal-open="settings-modal">Edit settings</button><?php $settingsToolbarActions = trim(ob_get_clean()); ?><header class="page-heading">
    <div>
        <h1>Settings</h1>
        <p class="muted">Manage the operational defaults used by ICT service workflows.</p>
    </div>
</header>
<section class="table-workspace">
    <?= view('components/table_toolbar', [
        'tableId' => 'settings-table',
        'title' => 'Current configuration',
        'count' => 3,
        'searchPlaceholder' => 'Search settings',
        'leadingToolbar' => $settingsToolbarActions,
        'searchFixed' => true,
    ]) ?>
    <div class="table-wrap">
        <table id="settings-table" class="data-table">
            <thead>
                <tr>
                    <th>Setting</th>
                    <th>Current value</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Replacement fee</td>
                    <td>₱<?= esc($settings['replacement_fee'] ?? '100') ?></td>
                </tr>
                <tr>
                    <td>Release offset</td>
                    <td><?= esc($settings['release_offset_months'] ?? '1') ?> month(s)</td>
                </tr>
                <tr>
                    <td>Email domain</td>
                    <td><?= esc($settings['email_domain'] ?? '') ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<dialog id="settings-modal" class="modal" data-open-on-error>
    <header class="modal-header">
        <h2>Edit settings</h2><button type="button" class="modal-close" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <div class="modal-body">
        <form method="post" class="grid"><?= csrf_field() ?><label>Replacement fee<input type="number" step=".01" name="replacement_fee" value="<?= esc($settings['replacement_fee'] ?? '100') ?>" required></label><label>Release offset (months)<input type="number" name="release_offset_months" value="<?= esc($settings['release_offset_months'] ?? '1') ?>" required></label><label class="full">Email domain<input name="email_domain" value="<?= esc($settings['email_domain'] ?? 'sksu.edu.ph') ?>" placeholder="sksu.edu.ph" required></label>
            <div class="modal-footer full"><button type="button" class="button secondary" data-modal-close>Cancel</button><button class="button">Save settings</button></div>
        </form>
    </div>
</dialog><?= $this->endSection() ?>