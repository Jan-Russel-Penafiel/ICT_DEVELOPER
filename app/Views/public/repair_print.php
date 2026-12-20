<!doctype html>
<?php 
$request = $request ?? []; 
$serviceTypes = [];
if (!empty($request['service_type_network'])) $serviceTypes[] = 'Network';
if (!empty($request['service_type_hardware'])) $serviceTypes[] = 'Hardware';
if (!empty($request['service_type_software'])) $serviceTypes[] = 'Software';
if (!empty($request['service_type_it_assistance'])) $serviceTypes[] = 'IT Assistance';
if (!empty($request['service_type_others'])) {
    $serviceTypes[] = 'Others' . (!empty($request['service_type_others_specify']) ? ' (' . esc($request['service_type_others_specify']) . ')' : '');
}
?>
<title>Service Request <?= esc($request['request_no'] ?? '') ?></title>
<link rel="stylesheet" href="<?= base_url('assets/css/print.css') ?>">
<style <?= csp_style_nonce() ?>>
    body {
        color: #111;
        font: 14px Arial, sans-serif;
        line-height: 1.35;
        max-width: 760px;
        margin: 24px auto;
    }

    header {
        border-bottom: 1px solid #222;
        padding: 0 0 8px;
        text-align: center;
        margin-bottom: 12px;
    }

    header h1 {
        margin: 0 0 6px;
        font-size: 17px;
        text-transform: uppercase;
    }

    .ref-number {
        font-size: 12px;
        margin: 6px 0 0;
    }

    .form-section {
        margin-bottom: 12px;
    }

    .form-section h2 {
        margin: 0 0 6px;
        border-bottom: 1px solid #555;
        padding-bottom: 3px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .form-row {
        display: grid;
        grid-template-columns: 145px 1fr;
        margin-bottom: 5px;
        align-items: end;
    }

    .form-label {
        font-weight: 600;
        padding-right: 8px;
    }

    .form-value {
        border-bottom: 1px solid #888;
        min-height: 18px;
        padding: 1px 3px;
    }

    .description-value {
        min-height: 45px;
        white-space: pre-wrap;
    }

    .assessment-value {
        min-height: 40px;
        white-space: pre-wrap;
    }

    .checkbox-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 4px 10px;
        margin: 5px 0;
    }

    .checkbox-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .checkbox-box {
        width: 12px;
        height: 12px;
        border: 1px solid #111;
        display: inline-block;
        position: relative;
        flex: 0 0 12px;
    }

    .checkbox-box.checked::after {
        content: '✓';
        position: absolute;
        top: -3px;
        left: 1px;
        font-size: 12px;
        font-weight: bold;
        color: #111;
    }

    .signature-section {
        margin-top: 20px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .signature-box {
        padding: 5px 0;
        min-height: 75px;
    }

    .signature-label {
        font-weight: 600;
        margin-bottom: 6px;
        text-transform: uppercase;
        font-size: 10px;
    }

    .signature-line {
        border-top: 1px solid #222;
        margin-top: 35px;
        padding-top: 5px;
        text-align: center;
        font-size: 10px;
    }

    @media print {
        body {
            max-width: none;
            margin: 0;
            color: #111;
            font: 8pt Arial, sans-serif;
        }

        header h1 {
            font-size: 12pt;
        }

        .ref-number {
            font-size: 8pt;
        }

        .form-section h2 {
            font-size: 9pt;
        }

        .print-button {
            display: none;
        }

        .form-section h2 {
            break-after: avoid;
            page-break-after: avoid;
        }
    }

    .print-page-heading {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .print-page-heading header {
        flex: 1 1 auto;
        min-width: 0;
    }

    .print-button {
        flex: 0 0 auto;
        margin: 0;
    }

    .print-button button {
        padding: 7px 12px;
        font-size: 13px;
    }
</style>

<?= view('components/print_letterhead') ?>
<div class="print-page-heading">
    <header>
        <h1>Office of the ICT Division — Service Request Form</h1>
        <p class="ref-number"><strong>Reference No: <?= esc($request['request_no']) ?></strong></p>
        <p style="margin: 5px 0 0 0;">Date/Time: <?= date('F j, Y, g:i A', strtotime($request['request_date'] ?? $request['created_at'])) ?></p>
    </header>
    <div class="print-button">
        <button type="button" onclick="window.print()" style="background: #047857; color: white; border: none; border-radius: 5px; cursor: pointer;">Print Form</button>
    </div>
</div>

<div class="form-section">
    <h2>Client Information</h2>
    <div class="form-row">
        <div class="form-label">Office:</div>
        <div class="form-value"><?= esc($request['office']) ?></div>
    </div>
    <div class="form-row">
        <div class="form-label">Client Name:</div>
        <div class="form-value"><?= esc($request['client_name']) ?></div>
    </div>
    <div class="form-row">
        <div class="form-label">Contact Number:</div>
        <div class="form-value"><?= esc($request['contact_number']) ?></div>
    </div>
</div>

<div class="form-section">
    <h2>Type of Service</h2>
    <div class="checkbox-list">
        <div class="checkbox-item">
            <span class="checkbox-box <?= !empty($request['service_type_network']) ? 'checked' : '' ?>"></span>
            <span>NETWORK</span>
        </div>
        <div class="checkbox-item">
            <span class="checkbox-box <?= !empty($request['service_type_hardware']) ? 'checked' : '' ?>"></span>
            <span>HARDWARE</span>
        </div>
        <div class="checkbox-item">
            <span class="checkbox-box <?= !empty($request['service_type_software']) ? 'checked' : '' ?>"></span>
            <span>SOFTWARE</span>
        </div>
        <div class="checkbox-item">
            <span class="checkbox-box <?= !empty($request['service_type_it_assistance']) ? 'checked' : '' ?>"></span>
            <span>IT ASSISTANCE</span>
        </div>
        <div class="checkbox-item">
            <span class="checkbox-box <?= !empty($request['service_type_others']) ? 'checked' : '' ?>"></span>
            <span>OTHERS (specify): <?= esc($request['service_type_others_specify'] ?? '') ?></span>
        </div>
    </div>
</div>

<div class="form-section">
    <h2>Description of Service Requirements</h2>
    <div class="form-value description-value">
        <?= nl2br(esc($request['service_description'])) ?>
        <?php if (! empty($request['custom_answers'])): ?>
            <dl><?= view('components/request_answers', ['answerJson' => $request['custom_answers']]) ?></dl>
        <?php endif ?>
    </div>
</div>

<div class="form-section">
    <h2>Priority and Schedule</h2>
    <div class="form-row">
        <div class="form-label">Priority:</div>
        <div class="form-value">
            <span class="checkbox-box <?= !empty($request['is_priority']) ? 'checked' : '' ?>"></span> YES
            <span style="margin-left: 20px;" class="checkbox-box <?= empty($request['is_priority']) ? 'checked' : '' ?>"></span> NO
        </div>
    </div>
    <div class="form-row">
        <div class="form-label">Schedule:</div>
        <div class="form-value"><?= esc($request['schedule'] ?? 'N/A') ?></div>
    </div>
</div>

<?php if (!empty($request['received_at']) || !empty($request['assessment']) || !empty($request['conforme_client_name'])): ?>
<div class="form-section">
    <h2>Request Processing</h2>
    
    <?php if (!empty($request['received_at'])): ?>
    <div class="form-row">
        <div class="form-label">Received By:</div>
        <div class="form-value"><?= esc(! empty($request['received_by_username']) ? staff_account_label($request, 'received_by_') : 'Technical Staff') ?> — <?= date('F j, Y', strtotime($request['received_at'])) ?></div>
    </div>
    <?php endif; ?>

    <?php if (isset($request['can_be_repaired'])): ?>
    <div>
        <div class="form-label">Diagnosis:</div>
        <div class="form-value">
            Can be repaired/installed: <strong><?= $request['can_be_repaired'] ? 'YES' : 'NO' ?></strong>
        </div>
        
        <?php if ($request['can_be_repaired'] == 0): ?>
        <div class="checkbox-list">
            <div class="checkbox-item">
                <span class="checkbox-box <?= !empty($request['diagnosis_parts_replacement']) ? 'checked' : '' ?>"></span>
                <span>Parts needs replacement</span>
            </div>
            <div class="checkbox-item">
                <span class="checkbox-box <?= !empty($request['diagnosis_cost_exceeds_30_percent']) ? 'checked' : '' ?>"></span>
                <span>Repair cost exceeds 30% of acquisition cost</span>
            </div>
            <div class="checkbox-item">
                <span class="checkbox-box <?= !empty($request['diagnosis_incompatible_software']) ? 'checked' : '' ?>"></span>
                <span>Incompatible Software Requirement</span>
            </div>
        </div>
        <?php if (!empty($request['acquisition_cost'])): ?>
        <div class="form-row">
            <div class="form-label">Acquisition Cost:</div>
            <div class="form-value">₱<?= number_format($request['acquisition_cost'], 2) ?></div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($request['assessment'])): ?>
    <div>
        <div class="form-label">Assessment:</div>
        <div class="form-value assessment-value">
            <?= nl2br(esc($request['assessment'])) ?>
        </div>
        <?php if (!empty($request['assessment_date'])): ?>
        <div class="form-row">
            <div class="form-label">Assessment Date:</div>
            <div class="form-value"><?= date('F j, Y', strtotime($request['assessment_date'])) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($request['assessed_by_name'])): ?>
        <div class="form-row">
            <div class="form-label">Assessed By:</div>
            <div class="form-value"><?= esc(staff_account_label($request, 'assessed_by_')) ?></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($request['conforme_client_name'])): ?>
    <div>
        <div class="form-label">Conforme (Client Acknowledgment):</div>
        <div class="form-row">
            <div class="form-label">Client Name:</div>
            <div class="form-value"><?= esc($request['conforme_client_name']) ?></div>
        </div>
        <div class="form-row">
            <div class="form-label">Date:</div>
            <div class="form-value"><?= date('F j, Y', strtotime($request['conforme_date'])) ?></div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script <?= csp_script_nonce() ?>>
window.addEventListener('afterprint', function () {
    window.location.replace(<?= json_encode(site_url('repair-request')) ?>);
}, { once: true });

window.addEventListener('load', function () {
    window.print();
}, { once: true });
</script>
