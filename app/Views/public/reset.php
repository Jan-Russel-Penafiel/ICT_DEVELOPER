<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php $defaults = $defaults ?? []; ?>
<section class="panel public-form-page">
    <h1>Password reset request</h1>
    <p class="muted">ICT verifies identity before resetting any account.</p>
    <?= view('components/privacy_notice', ['purpose' => 'a password-reset request']) ?>
    <form method="post" class="grid inline-request-form">
        <?= csrf_field() ?>
        <label>Student number
            <input name="student_no" maxlength="50" value="<?= esc(old('student_no', $defaults['student_no'] ?? '')) ?>" autocomplete="username" required>
        </label>
        <label>Name
            <input name="requester_name" maxlength="160" value="<?= esc(old('requester_name', $defaults['requester_name'] ?? '')) ?>" autocomplete="name" required>
        </label>
        <label class="full">Email or mobile number
            <input name="contact" maxlength="160" value="<?= esc(old('contact', $defaults['contact'] ?? '')) ?>" autocomplete="email" required>
        </label>
        <label class="full">Institutional Email
            <input type="email" name="account_email" maxlength="254" value="<?= esc(old('account_email', $defaults['account_email'] ?? '')) ?>" autocomplete="email" required <?= isset($defaults['account_email']) ? 'readonly' : '' ?>>
        </label>
        <div class="full form-actions">
            <button class="button" type="submit">Request reset</button>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
