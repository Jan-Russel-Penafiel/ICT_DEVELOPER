<?php /** @var \CodeIgniter\View\View $this */ ?>
<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>
<?php
$requestChoices = $requestChoices ?? [];
$requestFields = $requestFields ?? [];
$registrationLinks = $registrationLinks ?? [];
$campuses = $campuses ?? [];
$ref = $ref ?? '';
$ticket = $ticket ?? null;
$activeRequest = $activeRequest ?? '';
$defaults = $defaults ?? [];
?>
<style <?= csp_style_nonce() ?>>
    .send-request-picker select{min-width:0}
    .send-request-panel>h2{overflow-wrap:anywhere}
    .send-request-section{width:100%;margin-inline:auto}.send-request-head{max-width:680px;margin:0 auto 26px;text-align:center}.send-request-eyebrow{margin:0 0 10px;color:var(--forest);font-size:11px;font-weight:850;letter-spacing:.12em;text-transform:uppercase}.send-request-head h1{margin:0;font-size:clamp(20px,2.6vw,30px);line-height:1.12;letter-spacing:-.035em;white-space:nowrap}.send-request-picker{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;max-width:460px;margin:0 auto 24px}.send-request-picker span{color:var(--forest);font-size:11px;font-weight:850;letter-spacing:.12em;text-transform:uppercase}.send-request-picker select{min-height:50px;padding:12px 14px;border:1px solid #9fb8aa;border-radius:8px;background:#fff;font-size:15px;font-weight:600;box-shadow:0 1px 3px rgba(21,35,30,.06)}.send-request-panel{padding:14px 18px;border:1px solid var(--line);border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(21,35,30,.05)}.send-request-panel[hidden]{display:none}.send-request-panel>h2{margin:0;font-size:19px;letter-spacing:-.02em}.send-request-panel>.muted{margin:4px 0 0;font-size:13px}.send-request-panel .inline-request-form{margin-top:10px;row-gap:10px}.send-request-panel .registration-link-list,.send-request-panel .registration-empty{margin-top:18px}.send-request-track-form{display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-top:18px}.send-request-track-form label{flex:1 1 260px}.send-request-track-form .button{min-height:40px;min-width:130px}.send-request-track-result{margin-top:20px;padding-top:18px;border-top:1px solid #dcebe2}.send-request-track-result h3{margin:0 0 12px;font-size:16px}@media(max-width:700px){.send-request-head h1{white-space:normal}}@media(max-width:520px){.send-request-picker{max-width:none}.send-request-track-form .button{width:100%}}
    .send-request-section{scroll-margin-top:76px}
    #send-request-panels{width:100%;max-width:880px;margin-inline:auto}
    .service-choices{display:flex;flex-wrap:wrap;align-items:center;gap:6px 18px}
    .service-choices input[type="text"]{flex:1 1 160px;min-width:0}
    .service-choices input[type="checkbox"]{min-height:24px}
    /* Leave room for the floating assistant beside the submit button. */
    @media(max-width:1000px){
        .send-request-panel .form-actions{padding-inline-end:44px}
    }
    @media(min-width:901px){
        body.has-top-nav #main-content.wrap:has(.send-request-section){width:calc(100% - 32px);max-width:none;margin:26px auto 12px}
        body:not(.has-top-nav) #main-content.wrap:has(.send-request-section){width:calc(100% - 104px);max-width:none;margin:26px 16px 12px 88px}
        body:not(.has-top-nav) .site-header:hover~#main-content.wrap:has(.send-request-section),
        body:not(.has-top-nav) .site-header:focus-within~#main-content.wrap:has(.send-request-section),
        body:not(.has-top-nav) .site-header:has(:focus-visible)~#main-content.wrap:has(.send-request-section){width:calc(100% - 240px);margin-left:224px}
    }
</style>

<?php
$selectedRequest = old('form_type') ?: ($ref !== '' ? 'track' : $activeRequest);
if (! is_string($selectedRequest) || ! isset($requestChoices[$selectedRequest])) {
    $selectedRequest = '';
}
$customService = str_starts_with($selectedRequest, 'custom-');
$serviceKey = $customService ? $selectedRequest : 'repair';
?>
<section class="send-request-section" id="submit-request" aria-labelledby="submit-request-title">
    <div class="send-request-head">
        <p class="send-request-eyebrow">Submit a request</p>
        <h1 id="submit-request-title">Choose a request and the form appears right here.</h1>
    </div>
    <div class="send-request-picker">
        <span id="request-picker-label">Request type</span>
        <select id="request-picker" aria-labelledby="request-picker-label" aria-controls="send-request-panels">
            <option value="" <?= $selectedRequest === '' ? 'selected' : '' ?>>Select a request&hellip;</option>
            <?php foreach ($requestChoices as $requestKey => $requestLabel): ?>
                <option value="<?= esc($requestKey) ?>" <?= $selectedRequest === $requestKey ? 'selected' : '' ?>><?= esc($requestLabel) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div id="send-request-panels">
        <div class="send-request-panel" data-request-panel="id" <?= $selectedRequest === 'id' ? '' : 'hidden' ?>>
            <h2><?= esc($requestChoices['id'] ?? '') ?></h2>
            <p class="muted">Choose an available ID registration link for your campus.</p>
            <?php if ($registrationLinks === []): ?>
                <div class="registration-empty" role="status">
                    <h2>No registration links are open</h2>
                    <p class="muted">No registration links are currently open. Check back later for a link for your campus.</p>
                </div>
            <?php else: ?>
                <div class="registration-link-list">
                    <?php foreach ($registrationLinks as $registrationLink): ?>
                        <?php
                        $formUrl = (string) ($registrationLink['google_form_url'] ?? '');
                        $external = \App\Services\GoogleFormLink::isResponderUrl($formUrl);
                        $destination = $external
                            ? $formUrl
                            : site_url('register/' . $registrationLink['token']);
                        ?>
                        <a class="registration-link" href="<?= esc($destination) ?>" <?= $external ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                            <span class="registration-link-campus"><?= esc($registrationLink['campus_name']) ?></span>
                            <span class="registration-link-detail">School year <?= esc($registrationLink['school_year']) ?></span>
                            <span class="registration-link-action"><?= $external ? 'Open Google Form' : 'Register' ?> <span aria-hidden="true"><?= $external ? '&darr;' : '&rarr;' ?></span></span>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="send-request-panel" data-request-panel="repair" <?= $selectedRequest === $serviceKey ? '' : 'hidden' ?>>
            <h2><?= esc($requestChoices[$serviceKey] ?? '') ?></h2>
            <p class="muted" <?= $customService ? 'hidden' : '' ?>>Request ICT services for network, hardware, software, or IT assistance needs.</p>
            <form method="post" action="<?= site_url('repair-request') ?>" class="grid inline-request-form">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="<?= esc($serviceKey, 'attr') ?>">
                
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
                
                <fieldset class="full" <?= $customService ? 'hidden disabled' : '' ?> style="border: 1px solid #e2e8f0; padding: 6px 12px; border-radius: 0.5rem; margin: 0; min-width: 0;">
                    <legend style="font-weight: 600; color: #047857; padding: 0 0.5rem; font-size: 13px;">Type of Service</legend>
                    <div class="service-choices">
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                            <input type="checkbox" name="service_type_network" value="1" <?= old('service_type_network') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                            Network
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                            <input type="checkbox" name="service_type_hardware" value="1" <?= old('service_type_hardware') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                            Hardware
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                            <input type="checkbox" name="service_type_software" value="1" <?= old('service_type_software') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                            Software
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                            <input type="checkbox" name="service_type_it_assistance" value="1" <?= old('service_type_it_assistance') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                            IT Assistance
                        </label>
                        <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                            <input type="checkbox" name="service_type_others" value="1" <?= old('service_type_others') ? 'checked' : '' ?> id="inline-service-type-others" style="width: auto; margin: 0;">
                            Others (specify)
                        </label>
                        <input type="text" name="service_type_others_specify" maxlength="255" value="<?= esc(old('service_type_others_specify')) ?>"
                            placeholder="Please specify" id="inline-others-specify-input" aria-label="Specify other service type">
                    </div>
                </fieldset>

                <?= view('components/custom_request_fields', ['requestFields' => $requestFields, 'serviceKey' => $serviceKey]) ?>
                <label class="full">Description of Service Requirements
                    <textarea name="service_description" maxlength="2000" rows="3" required><?= esc(old('service_description')) ?></textarea>
                </label>
                
                <div class="full" style="display: grid; grid-template-columns: auto 1fr; gap: 1rem; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                        <input type="checkbox" name="is_priority" value="1" <?= old('is_priority') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                        Mark as PRIORITY
                    </label>
                    <label style="margin: 0;"><span>Preferred Schedule <span class="field-optional">Optional</span></span>
                        <input name="schedule" maxlength="255" value="<?= esc(old('schedule')) ?>" placeholder="e.g., Monday morning">
                    </label>
                </div>
                
                <div class="full form-actions">
                    <button class="button" type="submit">Submit request</button>
                </div>
            </form>
        </div>

        <div class="send-request-panel" data-request-panel="institutional-email" <?= $selectedRequest === 'institutional-email' ? '' : 'hidden' ?>>
            <h2><?= esc($requestChoices['institutional-email'] ?? '') ?></h2>
            <p class="muted">Report an error or problem with an existing institutional email account.</p>
            <form method="post" action="<?= site_url('institutional-email-request') ?>" class="grid inline-request-form">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="institutional-email">
                <label>Office / Unit
                    <input name="office" maxlength="160" value="<?= esc(old('office', $defaults['office'] ?? '')) ?>" autocomplete="organization" required>
                </label>
                <label>Client Name
                    <input name="client_name" maxlength="160" value="<?= esc(old('client_name', $defaults['client_name'] ?? '')) ?>" autocomplete="name" required>
                </label>
                <label>Contact Number
                    <input name="contact_number" maxlength="30" type="tel" value="<?= esc(old('contact_number', $defaults['contact_number'] ?? '')) ?>" autocomplete="tel" required>
                </label>
                <label>Institutional Email for your account
                    <input type="email" name="account_email" maxlength="254" value="<?= esc(old('account_email', $defaults['account_email'] ?? '')) ?>" autocomplete="email" required <?= isset($defaults['account_email']) ? 'readonly' : '' ?>>
                </label>
                <label class="full">Institutional email address
                    <input name="institutional_email" type="email" autocapitalize="none" maxlength="190" value="<?= esc(old('institutional_email', $defaults['account_email'] ?? '')) ?>" required>
                </label>
                <label class="full">Describe the error or problem
                    <textarea name="service_description" rows="3" maxlength="2000" required><?= esc(old('service_description')) ?></textarea>
                </label>
                <div class="full" style="display: grid; grid-template-columns: auto 1fr; gap: 1rem; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; font-size: 14px;">
                        <input type="checkbox" name="is_priority" value="1" <?= old('is_priority') ? 'checked' : '' ?> style="width: auto; margin: 0;">
                        Mark as PRIORITY
                    </label>
                    <label style="margin: 0;"><span>Preferred Schedule <span class="field-optional">Optional</span></span>
                        <input name="schedule" maxlength="255" value="<?= esc(old('schedule')) ?>" placeholder="e.g., Monday morning">
                    </label>
                </div>
                <div class="full form-actions">
                    <button class="button" type="submit">Submit request</button>
                </div>
            </form>
        </div>

        <script <?= csp_script_nonce() ?>>
        (function() {
            const othersCheckbox = document.getElementById('inline-service-type-others');
            const othersInput = document.getElementById('inline-others-specify-input');
            
            if (othersCheckbox && othersInput) {
                function toggleOthersInput() {
                    othersInput.disabled = !othersCheckbox.checked;
                    if (!othersCheckbox.checked) {
                        othersInput.value = '';
                    }
                }
                
                toggleOthersInput();
                othersCheckbox.addEventListener('change', toggleOthersInput);
            }
        })();
        </script>

        <div class="send-request-panel" data-request-panel="reset" <?= $selectedRequest === 'reset' ? '' : 'hidden' ?>>
            <h2><?= esc($requestChoices['reset'] ?? '') ?></h2>
            <p class="muted">ICT verifies identity before resetting any account.</p>
            <form method="post" action="<?= site_url('reset-request') ?>" class="grid inline-request-form">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="reset">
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
        </div>

        <div class="send-request-panel" data-request-panel="replacement" <?= $selectedRequest === 'replacement' ? '' : 'hidden' ?>>
            <h2><?= esc($requestChoices['replacement'] ?? '') ?></h2>
            <p class="muted">Submit a replacement request for your registered Campus ID. Payment details will be recorded by authorized staff.</p>
            <form method="post" action="<?= site_url('replacement-request') ?>" class="grid inline-request-form">
                <?= csrf_field() ?>
                <input type="hidden" name="form_type" value="replacement">
                <label>Student number
                    <input name="student_no" maxlength="50" value="<?= esc(old('student_no', $defaults['student_no'] ?? '')) ?>" required>
                </label>
                <label>Campus
                    <select name="campus_id" required>
                        <option value="">Select campus</option>
                        <?php foreach ($campuses as $campus): ?>
                            <option value="<?= $campus['id'] ?>" <?= (string) old('campus_id', $defaults['campus_id'] ?? '') === (string) $campus['id'] ? 'selected' : '' ?>><?= esc($campus['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label class="full">Institutional Email
                    <input type="email" name="account_email" maxlength="254" value="<?= esc(old('account_email', $defaults['account_email'] ?? '')) ?>" autocomplete="email" required <?= isset($defaults['account_email']) ? 'readonly' : '' ?>>
                </label>
                <div class="full form-actions">
                    <button class="button" type="submit">Submit replacement request</button>
                </div>
            </form>
        </div>

        <div class="send-request-panel" data-request-panel="track" <?= $selectedRequest === 'track' ? '' : 'hidden' ?>>
            <h2>Request tracking</h2>
            <p class="muted">Enter the reference number issued after your submission.</p>
            <form method="get" action="<?= site_url('id') ?>" class="send-request-track-form">
                <input type="hidden" name="request" value="track">
                <label for="track-ref">Reference number
                    <input id="track-ref" name="ref" maxlength="32" pattern="[a-zA-Z0-9]+(?:\x2D[a-zA-Z0-9]+)+" title="Include the letters, digits and hyphens from your reference number." value="<?= esc($ref) ?>" placeholder="ID-..., IDR-..., ACC-..., RPR-..., or RST-..." required>
                </label>
                <button class="button" type="submit">Check status</button>
            </form>
            <?php if ($ref !== '' && ! $ticket): ?><div hidden data-swal-alert data-swal-icon="error" data-swal-title="Request not found" data-swal-text="No request matches that reference number."></div><?php endif ?>
            <?php if ($ticket): ?>
                <div class="send-request-track-result">
                    <h3><?= esc($ticket['reference_no']) ?> <span class="chip"><?= esc($ticket['status']) ?></span></h3>
                    <div class="grid">
                        <p>Submitted<br><strong><?= esc(format_manila_datetime($ticket['created_at'])) ?></strong></p>
                        <?php if (isset($ticket['campus'])): ?><p>Campus<br><strong><?= esc($ticket['campus']) ?></strong></p><?php endif ?>
                        <?php if (! empty($ticket['released_at'])): ?><p>Released<br><strong><?= esc(format_manila_datetime($ticket['released_at'])) ?></strong></p><?php endif ?>
                    </div>
                </div>
            <?php endif ?>
        </div>
    </div>
</section>
<script <?= csp_script_nonce() ?>>
(function () {
    const picker = document.getElementById('request-picker');
    const section = document.getElementById('submit-request');
    const panels = document.querySelectorAll('[data-request-panel]');
    if (!picker || !section || panels.length === 0) return;

    const service = section.querySelector('[data-request-panel="repair"]');
    const categories = service.querySelector('fieldset');
    const questions = service.querySelectorAll('[data-questions]');
    const showPanel = (key) => {
        const custom = key.startsWith('custom-');
        const active = custom ? 'repair' : key;
        panels.forEach((panel) => { panel.hidden = panel.dataset.requestPanel !== active; });
        questions.forEach(group => { group.hidden = group.disabled = group.dataset.questions !== key; });
        if (active === 'repair') {
            service.querySelector('h2').textContent = picker.selectedOptions[0].textContent;
            service.querySelector('p').hidden = custom;
            service.querySelector('[name="form_type"]').value = key;
            categories.hidden = categories.disabled = custom;
        }
    };

    picker.addEventListener('change', () => {
        showPanel(picker.value);
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const visible = document.querySelector('[data-request-panel]:not([hidden])');
        visible?.querySelector('input:not([type="hidden"]), select, textarea, a, button')?.focus({ preventScroll: true });
    });

    if (picker.value) {
        showPanel(picker.value);
        section.scrollIntoView({ block: 'start' });
    }
})();
</script>
<?= $this->endSection() ?>
