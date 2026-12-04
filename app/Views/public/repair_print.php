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
<style>
    body {
        font: 14px system-ui;
        margin: 35px;
        color: #0f172a;
        max-width: 900px;
        margin: 35px auto;
    }

    header {
        border: 3px solid #047857;
        padding: 20px;
        text-align: center;
        margin-bottom: 30px;
    }

    header h1 {
        margin: 0 0 10px 0;
        font-size: 20px;
        text-transform: uppercase;
    }

    .ref-number {
        font-size: 16px;
        margin: 10px 0 0 0;
    }

    .form-section {
        margin-bottom: 25px;
        border: 1px solid #cbd5e0;
        padding: 15px;
    }

    .form-section h2 {
        margin: 0 0 15px 0;
        font-size: 14px;
        font-weight: 600;
        text-transform: uppercase;
        color: #047857;
        border-bottom: 2px solid #047857;
        padding-bottom: 5px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 200px 1fr;
        margin-bottom: 12px;
        align-items: start;
    }

    .form-label {
        font-weight: 600;
        padding-right: 10px;
    }

    .form-value {
        border-bottom: 1px solid #cbd5e0;
        min-height: 24px;
        padding: 2px 5px;
    }

    .checkbox-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin: 10px 0;
    }

    .checkbox-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .checkbox-box {
        width: 16px;
        height: 16px;
        border: 2px solid #047857;
        display: inline-block;
        position: relative;
    }

    .checkbox-box.checked::after {
        content: '✓';
        position: absolute;
        top: -3px;
        left: 2px;
        font-size: 16px;
        font-weight: bold;
        color: #047857;
    }

    .signature-section {
        margin-top: 40px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }

    .signature-box {
        border: 1px solid #cbd5e0;
        padding: 15px;
        min-height: 100px;
    }

    .signature-label {
        font-weight: 600;
        margin-bottom: 10px;
        text-transform: uppercase;
        font-size: 12px;
    }

    .signature-line {
        border-top: 1px solid #000;
        margin-top: 50px;
        padding-top: 5px;
        text-align: center;
        font-size: 12px;
    }

    @media print {
        body {
            max-width: none;
            margin: 0;
            font: 10pt Arial, sans-serif;
        }

        button {
            display: none;
        }
    }

    .print-button {
        text-align: center;
        margin-top: 30px;
    }

    @media print {
        .form-section {
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

<?= view('components/print_letterhead') ?>
<header>
    <h1>Office of the ICT Division — Service Request Form</h1>
    <p class="ref-number"><strong>Reference No: <?= esc($request['request_no']) ?></strong></p>
    <p style="margin: 5px 0 0 0;">Date/Time: <?= date('F j, Y, g:i A', strtotime($request['request_date'] ?? $request['created_at'])) ?></p>
</header>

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
    <div class="form-value" style="min-height: 80px; border: 1px solid #cbd5e0; padding: 10px; white-space: pre-wrap;">
        <?= nl2br(esc($request['service_description'])) ?>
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
        <div class="form-value"><?= esc($request['received_by_name'] ?? 'Technical Staff') ?> — <?= date('F j, Y', strtotime($request['received_at'])) ?></div>
    </div>
    <?php endif; ?>

    <?php if (isset($request['can_be_repaired'])): ?>
    <div style="margin-top: 20px;">
        <div class="form-label" style="margin-bottom: 10px;">Diagnosis:</div>
        <div class="form-value" style="margin-bottom: 10px;">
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
    <div style="margin-top: 20px;">
        <div class="form-label" style="margin-bottom: 10px;">Assessment:</div>
        <div class="form-value" style="min-height: 60px; border: 1px solid #cbd5e0; padding: 10px; white-space: pre-wrap;">
            <?= nl2br(esc($request['assessment'])) ?>
        </div>
        <?php if (!empty($request['assessment_date'])): ?>
        <div class="form-row" style="margin-top: 10px;">
            <div class="form-label">Assessment Date:</div>
            <div class="form-value"><?= date('F j, Y', strtotime($request['assessment_date'])) ?></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($request['assessed_by_name'])): ?>
        <div class="form-row">
            <div class="form-label">Assessed By:</div>
            <div class="form-value"><?= esc($request['assessed_by_name']) ?></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($request['conforme_client_name'])): ?>
    <div style="margin-top: 20px;">
        <div class="form-label" style="margin-bottom: 10px;">Conforme (Client Acknowledgment):</div>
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

<div class="print-button">
    <button onclick="window.print()" style="padding: 10px 30px; background: #047857; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">Print Form</button>
</div>