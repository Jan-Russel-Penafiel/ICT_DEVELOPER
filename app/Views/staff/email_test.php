<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-envelope-check"></i> Email Configuration Test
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
                            <i class="bi bi-exclamation-triangle"></i> 
                            <pre class="mb-0" style="white-space: pre-wrap;"><?= esc((string) session('error')) ?></pre>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php 
                    $configStatus = $configStatus ?? ['configured' => false, 'checks' => []];
                    ?>

                    <?php if (!$configStatus['configured']): ?>
                        <div class="alert alert-warning">
                            <h5><i class="bi bi-exclamation-triangle"></i> Email Service Not Configured</h5>
                            <p class="mb-2">Email notifications are currently <strong>disabled</strong>. Please configure the following in your <code>.env</code> file:</p>
                            <ul class="mb-0">
                                <?php if (!($configStatus['checks']['smtp_user'] ?? false)): ?>
                                    <li><strong>email.SMTPUser</strong> - Your Gmail address or SMTP username</li>
                                <?php endif; ?>
                                <?php if (!($configStatus['checks']['smtp_pass'] ?? false)): ?>
                                    <li><strong>email.SMTPPass</strong> - Your App Password (not regular password)</li>
                                <?php endif; ?>
                                <?php if (!($configStatus['checks']['smtp_host'] ?? false)): ?>
                                    <li><strong>email.SMTPHost</strong> - SMTP server hostname</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <h5><i class="bi bi-check-circle"></i> Email Service Configured</h5>
                            <p class="mb-0">Email notifications are <strong>enabled</strong> and ready to use. You can send a test email below to verify.</p>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <h5>Current Email Configuration</h5>
                        <table class="table table-bordered">
                            <tr>
                                <th width="30%">From Email</th>
                                <td><?= esc(config('Email')->fromEmail ?: 'Not configured') ?></td>
                            </tr>
                            <tr>
                                <th>From Name</th>
                                <td><?= esc(config('Email')->fromName ?: 'Not configured') ?></td>
                            </tr>
                            <tr>
                                <th>Protocol</th>
                                <td><?= esc(config('Email')->protocol) ?></td>
                            </tr>
                            <tr>
                                <th>SMTP Host</th>
                                <td><?= esc(config('Email')->SMTPHost ?: 'Not configured') ?></td>
                            </tr>
                            <tr>
                                <th>SMTP Port</th>
                                <td><?= esc(config('Email')->SMTPPort) ?></td>
                            </tr>
                            <tr>
                                <th>SMTP User</th>
                                <td><?= esc(config('Email')->SMTPUser ?: 'Not configured') ?></td>
                            </tr>
                            <tr>
                                <th>SMTP Password</th>
                                <td><?= config('Email')->SMTPPass ? '••••••••' : 'Not configured' ?></td>
                            </tr>
                            <tr>
                                <th>Encryption</th>
                                <td><?= esc(config('Email')->SMTPCrypto) ?></td>
                            </tr>
                            <tr>
                                <th>Mail Type</th>
                                <td><?= esc(config('Email')->mailType) ?></td>
                            </tr>
                        </table>
                    </div>

                    <div class="mb-4">
                        <h5>Send Test Email</h5>
                        <p class="text-muted">
                            Enter an email address to send a test notification. This will verify that your email configuration is working correctly.
                        </p>

                        <form method="post" action="<?= site_url('staff/email-test/send') ?>">
                            <?= csrf_field() ?>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Test Email Address</label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" maxlength="254" 
                                       placeholder="Enter email address"
                                       required>
                                <div class="form-text">
                                    The test email will be sent to this address.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" <?= !$configStatus['configured'] ? 'disabled' : '' ?>>
                                <i class="bi bi-send"></i> Send Test Email
                            </button>
                            <?php if (!$configStatus['configured']): ?>
                                <p class="text-danger mt-2 mb-0">
                                    <small><i class="bi bi-info-circle"></i> Please configure email settings in .env file first</small>
                                </p>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle"></i> Configuration Instructions</h6>
                        <p class="mb-2">This system uses <strong>PHPMailer v7.2</strong> for reliable email delivery. To enable email notifications, update the following settings in your <code>.env</code> file:</p>
                        <pre class="bg-dark text-light p-3 rounded"><code>email.fromEmail = 'noreply@sksu.edu.ph'
email.fromName = 'SKSU ICT Service Management'
email.SMTPHost = 'smtp.gmail.com'
email.SMTPUser = 'your-email@gmail.com'
email.SMTPPass = 'your-app-password-here'
email.SMTPPort = 587
email.SMTPCrypto = 'tls'</code></pre>
                        
                        <h6 class="mt-3"><i class="bi bi-google"></i> For Gmail Users:</h6>
                        <ol class="mb-0">
                            <li>Enable 2-Factor Authentication on your Google Account</li>
                            <li>Generate an App Password at: <a href="https://myaccount.google.com/apppasswords" target="_blank">myaccount.google.com/apppasswords</a></li>
                            <li>Use the generated App Password in <code>email.SMTPPass</code></li>
                            <li>Use port 587 with TLS encryption</li>
                        </ol>
                        
                        <h6 class="mt-3"><i class="bi bi-shield-check"></i> PHPMailer Benefits:</h6>
                        <ul class="mb-0">
                            <li>More robust error handling and debugging</li>
                            <li>Better SMTP authentication support</li>
                            <li>OAuth2 support for Gmail (future enhancement)</li>
                            <li>Trusted by millions of websites worldwide</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
