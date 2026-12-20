<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php $defaults = $defaults ?? []; ?>
<section class="panel public-form-page repair-form-page">
    <h1>ICT Service Request Form</h1>
    <p class="muted">Complete the form below to request ICT services. You will receive a tracking reference number.</p>
    <?= view('components/privacy_notice', ['purpose' => 'an ICT service request']) ?>
    <form method="post" class="grid inline-request-form">
        <?= csrf_field() ?>
        
        <fieldset class="full">
            <legend>Client Information</legend>
            <div class="grid">
                <label>Office / Unit
                    <input name="office" maxlength="160" value="<?= esc(old('office', $defaults['office'] ?? '')) ?>" autocomplete="organization" required>
                </label>
                <label>Client Name
                    <input name="client_name" maxlength="160" value="<?= esc(old('client_name', $defaults['client_name'] ?? '')) ?>" autocomplete="name" required>
                </label>
                <label>Contact Number
                    <input name="contact_number" maxlength="30" type="tel" value="<?= esc(old('contact_number', $defaults['contact_number'] ?? '')) ?>" autocomplete="tel" required>
                </label>
                <label>Institutional Email
                    <input type="email" name="account_email" maxlength="254" value="<?= esc(old('account_email', $defaults['account_email'] ?? '')) ?>" autocomplete="email" required <?= isset($defaults['account_email']) ? 'readonly' : '' ?>>
                </label>
            </div>
        </fieldset>

        <fieldset class="full">
            <legend>Type of Service</legend>
            <div class="checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_network" value="1" <?= old('service_type_network') ? 'checked' : '' ?>>
                    Network
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_hardware" value="1" <?= old('service_type_hardware') ? 'checked' : '' ?>>
                    Hardware
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_software" value="1" <?= old('service_type_software') ? 'checked' : '' ?>>
                    Software
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_it_assistance" value="1" <?= old('service_type_it_assistance') ? 'checked' : '' ?>>
                    IT Assistance
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="service_type_others" value="1" <?= old('service_type_others') ? 'checked' : '' ?> id="service-type-others">
                    Others (specify)
                </label>
                <input type="text" name="service_type_others_specify" maxlength="255" value="<?= esc(old('service_type_others_specify')) ?>"
                       placeholder="Please specify" id="others-specify-input" aria-label="Specify other service type">
            </div>
        </fieldset>

        <label class="full">Description of Service Requirements
            <textarea name="service_description" maxlength="2000" rows="5" required><?= esc(old('service_description')) ?></textarea>
        </label>

        <fieldset class="full">
            <legend>Priority and Schedule</legend>
            <div class="grid">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_priority" value="1" <?= old('is_priority') ? 'checked' : '' ?>>
                    Mark as PRIORITY
                </label>
                <label>Preferred Schedule <span class="field-optional">Optional</span>
                    <input name="schedule" maxlength="255" value="<?= esc(old('schedule')) ?>" placeholder="e.g., Monday morning, December 15">
                </label>
            </div>
        </fieldset>

        <div class="full form-actions">
            <button class="button" type="submit">Submit Request</button>
        </div>
    </form>
</section>

<style <?= csp_style_nonce() ?>>
.checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin: 0;
}

#others-specify-input {
    margin-top: 0.5rem;
    margin-left: 1.5rem;
}

fieldset {
    border: 1px solid #e2e8f0;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1rem;
}

fieldset legend {
    font-weight: 600;
    color: #047857;
    padding: 0 0.5rem;
}
</style>

<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function() {
    const othersCheckbox = document.getElementById('service-type-others');
    const othersInput = document.getElementById('others-specify-input');
    
    function toggleOthersInput() {
        othersInput.disabled = !othersCheckbox.checked;
        if (!othersCheckbox.checked) {
            othersInput.value = '';
        }
    }
    
    toggleOthersInput();
    othersCheckbox.addEventListener('change', toggleOthersInput);
});
</script>

<?= $this->endSection() ?>
