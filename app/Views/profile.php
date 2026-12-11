<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php
$profileErrors = session('errors');
if (! is_array($profileErrors)) {
    $profileErrors = [];
}
?>
<style <?= csp_style_nonce() ?>>
    .profile-card{max-width:760px;margin-inline:auto}
    .profile-card .page-heading{margin-bottom:20px}
    .profile-form{display:grid;gap:18px}
    .profile-form .form-actions{justify-content:flex-start;gap:10px}
    .profile-field-error{margin:0;color:var(--danger);font-size:12px;font-weight:600}
    .profile-readonly{background:#f3f6f4;color:var(--muted)}
</style>

<section class="profile-card">
    <header class="page-heading">
        <div>
            <h1>My Profile</h1>
            <p class="muted">Manage the personal information shown on your account.</p>
        </div>
    </header>

    <div class="panel">
        <form class="profile-form" method="post" action="<?= site_url('profile') ?>">
            <?= csrf_field() ?>

            <label for="full_name">
                Full name
                <input
                    id="full_name"
                    name="full_name"
                    type="text"
                    maxlength="160"
                    autocomplete="name"
                    value="<?= esc(old('full_name', $profile['full_name'] ?? '')) ?>"
                    required
                    aria-invalid="<?= isset($profileErrors['full_name']) ? 'true' : 'false' ?>"
                    <?php if (isset($profileErrors['full_name'])): ?>aria-describedby="full-name-error"<?php endif ?>
                >
                <?php if ($error = $profileErrors['full_name'] ?? null): ?>
                    <span class="profile-field-error" id="full-name-error"><?= esc($error) ?></span>
                <?php endif ?>
            </label>

            <label for="phone_number">
                Phone number <span class="muted">(optional)</span>
                <input
                    id="phone_number"
                    name="phone_number"
                    type="tel"
                    maxlength="30"
                    autocomplete="tel"
                    value="<?= esc(old('phone_number', $profile['phone_number'] ?? '')) ?>"
                    aria-invalid="<?= isset($profileErrors['phone_number']) ? 'true' : 'false' ?>"
                    <?php if (isset($profileErrors['phone_number'])): ?>aria-describedby="phone-number-error"<?php endif ?>
                >
                <?php if ($error = $profileErrors['phone_number'] ?? null): ?>
                    <span class="profile-field-error" id="phone-number-error"><?= esc($error) ?></span>
                <?php endif ?>
            </label>

            <label for="email">
                Sign-in email
                <input id="email" type="email" value="<?= esc($email) ?>" class="profile-readonly" readonly>
                <span class="muted">Contact your account administrator if this address needs to change.</span>
            </label>

            <div class="form-actions">
                <button class="button" type="submit">Save changes</button>
                <a class="button secondary" href="<?= site_url('/') ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
