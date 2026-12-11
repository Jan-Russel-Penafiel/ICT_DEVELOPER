<!doctype html>
<?php $receipt = $receipt ?? []; ?>
<title>Official Receipt <?= esc($receipt['or_number'] ?? '') ?></title>
<link rel="stylesheet" href="<?= base_url('assets/css/print.css') ?>">
<style <?= csp_style_nonce() ?>>
    body {
        color: #0f172a;
        font: 14px system-ui;
        margin: 35px auto;
        max-width: 760px;
    }

    header {
        border-bottom: 4px solid #047857;
        padding-bottom: 12px;
        text-align: center;
    }

    table {
        border-collapse: collapse;
        margin-top: 25px;
        width: 100%;
    }

    td {
        border: 1px solid #94a3b8;
        padding: 12px;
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
    }

    .print-button button {
        padding: 7px 12px;
    }

    @media print {
        body {
            max-width: none;
            margin: 0;
            font: 8pt Arial, sans-serif;
        }

        header h1 {
            font-size: 12pt;
        }

        button {
            display: none;
        }
    }
</style>
<?= view('components/print_letterhead') ?>
<div class="print-page-heading">
    <header>
        <h1>Official Receipt</h1>
        <p>Receipt number: <strong><?= esc($receipt['or_number']) ?></strong></p>
    </header>
    <div class="print-button">
        <button type="button" onclick="window.print()">Print Official Receipt</button>
    </div>
</div>
<table>
    <tr>
        <td>Student number</td>
        <td><?= esc($receipt['student_no']) ?></td>
    </tr>
    <tr>
        <td>Student name</td>
        <td><?= esc($receipt['last_name'] . ', ' . $receipt['first_name'] . (! empty($receipt['middle_name']) ? ' ' . $receipt['middle_name'] : '')) ?></td>
    </tr>
    <tr>
        <td>Campus</td>
        <td><?= esc($receipt['campus']) ?></td>
    </tr>
    <tr>
        <td>Payment for</td>
        <td>Lost-ID replacement</td>
    </tr>
    <tr>
        <td>Payment date</td>
        <td><?= esc($receipt['paid_at']) ?></td>
    </tr>
    <tr>
        <td>Request reference</td>
        <td><?= esc($receipt['reference_no']) ?></td>
    </tr>
</table>
