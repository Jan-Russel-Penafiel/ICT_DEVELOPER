<?= $this->extend('layouts/base') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/css/dashboard.css'), 'attr') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="role-dashboard">
    <header class="page-heading">
        <div>
            <h1>Dashboard</h1>
            <p class="muted"><span class="dashboard-role"><?= esc($roleTitle) ?></span> &middot; <?= esc($scopeLabel) ?></p>
        </div>
    </header>

    <dl class="panel dashboard-metrics" aria-label="Dashboard totals">
        <div>
            <dt>Open requests</dt>
            <dd><?= number_format($totals['open']) ?></dd>
        </div>
        <div>
            <dt>Closed requests</dt>
            <dd><?= number_format($totals['closed']) ?></dd>
        </div>
        <div>
            <dt><a href="<?= esc(site_url($notificationsPath), 'attr') ?>">Unread notifications</a></dt>
            <dd><?= number_format($unread) ?></dd>
        </div>
    </dl>

    <div class="dashboard-columns">
        <section class="table-workspace" aria-labelledby="dashboard-activity-title">
            <header class="table-toolbar">
                <div class="table-title">
                    <h2 id="dashboard-activity-title">Recently updated requests</h2>
                </div>
            </header>
            <div class="table-wrap">
                <table id="dashboard-requests" class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Request</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $request): ?>
                            <tr>
                                <td>
                                    <span class="row-main"><?= esc($request['reference']) ?></span>
                                    <span class="row-detail"><?= esc($request['label']) ?></span>
                                </td>
                                <td><span class="chip"><?= esc(ucwords(str_replace('_', ' ', (string) $request['status']))) ?></span></td>
                                <td><?= esc(format_manila_datetime($request['changed_at'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($recent === []): ?>
                            <tr class="empty-row"><td colspan="3">No requests to show yet.</td></tr>
                        <?php endif ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="table-workspace" aria-labelledby="dashboard-categories-title">
            <header class="table-toolbar">
                <div class="table-title">
                    <h2 id="dashboard-categories-title">Open requests by service</h2>
                </div>
            </header>
            <div class="table-wrap">
                <table class="data-table dashboard-breakdown">
                    <thead>
                        <tr>
                            <th scope="col">Service</th>
                            <th scope="col">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= esc($category['label']) ?></td>
                                <td><?= number_format($category['open']) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
