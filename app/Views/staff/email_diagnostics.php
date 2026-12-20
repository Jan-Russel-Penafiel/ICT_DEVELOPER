<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-shield-check"></i> Email System Diagnostics
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (session()->has('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bi bi-check-circle"></i> <?= esc((string) session('success')) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->has('error')): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle"></i> <?= esc((string) session('error')) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->has('warning')): ?>
                        <div class="alert alert-warning alert-dismissible fade show">
                            <i class="bi bi-exclamation-circle"></i> <?= esc((string) session('warning')) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- System Status Overview -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card border-<?= $diagnostics['config_status']['configured'] ? 'success' : 'danger' ?>">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="bi bi-<?= $diagnostics['config_status']['configured'] ? 'check-circle text-success' : 'x-circle text-danger' ?>"></i>
                                        Email Configuration
                                    </h5>
                                    <p class="card-text">
                                        <?= $diagnostics['config_status']['configured'] ? 
                                            '<span class="badge bg-success">Configured</span>' : 
                                            '<span class="badge bg-danger">Not Configured</span>' ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-<?= $diagnostics['smtp_connection']['success'] ? 'success' : 'warning' ?>">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="bi bi-<?= $diagnostics['smtp_connection']['success'] ? 'check-circle text-success' : 'exclamation-triangle text-warning' ?>"></i>
                                        SMTP Connection
                                    </h5>
                                    <p class="card-text">
                                        <?= $diagnostics['smtp_connection']['success'] ? 
                                            '<span class="badge bg-success">Connected</span>' : 
                                            '<span class="badge bg-warning">Not Connected</span>' ?>
                                        <br>
                                        <small class="text-muted"><?= esc($diagnostics['smtp_connection']['message']) ?></small>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Configuration Details -->
                    <h5 class="mb-3">Configuration Details</h5>
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th width="30%">Setting</th>
                                <th width="15%">Status</th>
                                <th>Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>SMTP Host</strong></td>
                                <td>
                                    <?= $diagnostics['config_status']['checks']['smtp_host'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= esc($diagnostics['config_status']['config']['smtp_host'] ?? 'Not set') ?></td>
                            </tr>
                            <tr>
                                <td><strong>SMTP Port</strong></td>
                                <td><span class="badge bg-success">✓</span></td>
                                <td><?= esc($diagnostics['config_status']['config']['smtp_port'] ?? 'Not set') ?></td>
                            </tr>
                            <tr>
                                <td><strong>SMTP User</strong></td>
                                <td>
                                    <?= $diagnostics['config_status']['checks']['smtp_user'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= esc($diagnostics['config_status']['config']['smtp_user'] ?? 'Not set') ?></td>
                            </tr>
                            <tr>
                                <td><strong>SMTP Password</strong></td>
                                <td>
                                    <?= $diagnostics['config_status']['checks']['smtp_pass'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= $diagnostics['config_status']['checks']['smtp_pass'] ? '••••••••' : 'Not set' ?></td>
                            </tr>
                            <tr>
                                <td><strong>SMTP Encryption</strong></td>
                                <td><span class="badge bg-success">✓</span></td>
                                <td><?= strtoupper(esc($diagnostics['config_status']['config']['smtp_crypto'] ?? 'none')) ?></td>
                            </tr>
                            <tr>
                                <td><strong>From Email</strong></td>
                                <td>
                                    <?= $diagnostics['config_status']['checks']['from_email'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= esc($diagnostics['config_status']['config']['from_email'] ?? 'Not set') ?></td>
                            </tr>
                            <tr>
                                <td><strong>From Name</strong></td>
                                <td>
                                    <?= $diagnostics['config_status']['checks']['from_name'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= esc($diagnostics['config_status']['config']['from_name'] ?? 'Not set') ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- System Requirements -->
                    <h5 class="mb-3 mt-4">System Requirements</h5>
                    <table class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th width="30%">Requirement</th>
                                <th width="15%">Status</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>PHPMailer Library</strong></td>
                                <td>
                                    <?= $diagnostics['phpmailer_installed'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td>Version: <?= esc($diagnostics['phpmailer_version']) ?></td>
                            </tr>
                            <tr>
                                <td><strong>fsockopen()</strong></td>
                                <td>
                                    <?= $diagnostics['smtp_functions']['fsockopen'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-warning">⚠</span>' ?>
                                </td>
                                <td><?= $diagnostics['smtp_functions']['fsockopen'] ? 'Available' : 'Not available' ?></td>
                            </tr>
                            <tr>
                                <td><strong>stream_socket_client()</strong></td>
                                <td>
                                    <?= $diagnostics['smtp_functions']['stream_socket_client'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-warning">⚠</span>' ?>
                                </td>
                                <td><?= $diagnostics['smtp_functions']['stream_socket_client'] ? 'Available' : 'Not available' ?></td>
                            </tr>
                            <tr>
                                <td><strong>OpenSSL Extension</strong></td>
                                <td>
                                    <?= $diagnostics['smtp_functions']['openssl'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= $diagnostics['smtp_functions']['openssl'] ? 'Loaded' : 'Not loaded - required for TLS/SSL' ?></td>
                            </tr>
                            <tr>
                                <td><strong>Log Directory Writable</strong></td>
                                <td>
                                    <?= $diagnostics['writable_logs'] ? 
                                        '<span class="badge bg-success">✓</span>' : 
                                        '<span class="badge bg-danger">✗</span>' ?>
                                </td>
                                <td><?= $diagnostics['writable_logs'] ? 'Yes' : 'No - logs cannot be written' ?></td>
                            </tr>
                            <tr>
                                <td><strong>PHP Version</strong></td>
                                <td><span class="badge bg-success">✓</span></td>
                                <td><?= esc($diagnostics['php_version']) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Environment</strong></td>
                                <td><span class="badge bg-info">ℹ</span></td>
                                <td><?= esc($diagnostics['environment']) ?></td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Test All Notification Types -->
                    <?php if ($diagnostics['config_status']['configured']): ?>
                        <div class="mt-4">
                            <h5 class="mb-3">Test All Notification Types</h5>
                            <p class="text-muted">Send test emails for all notification types (assignment, status update, task routed)</p>
                            
                            <form method="post" action="<?= site_url('staff/email-diagnostics/test-all') ?>">
                                <?= csrf_field() ?>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Test Email Address</label>
                                            <input type="email" 
                                                   class="form-control" 
                                                   id="email" 
                                                   name="email" maxlength="254" 
                                                   placeholder="Enter email address"
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary mb-3">
                                            <i class="bi bi-send"></i> Send All Test Emails (3)
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mt-4">
                            <i class="bi bi-exclamation-triangle"></i> 
                            <strong>Email testing disabled:</strong> Please configure email settings in your .env file first.
                        </div>
                    <?php endif; ?>

                    <!-- Quick Links -->
                    <div class="mt-4">
                        <h5 class="mb-3">Quick Links</h5>
                        <div class="d-flex gap-2">
                            <a href="<?= site_url('staff/email-test') ?>" class="btn btn-outline-primary">
                                <i class="bi bi-envelope"></i> Simple Email Test
                            </a>
                            <a href="<?= site_url('staff/notifications') ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-bell"></i> View Notifications
                            </a>
                            <a href="<?= site_url('staff') ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-house"></i> Staff portal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
