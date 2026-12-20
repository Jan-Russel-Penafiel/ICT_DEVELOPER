<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\IdManagementService;
use App\Services\PublicPortalService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use App\Validation\PortalRules;
use RuntimeException;

final class IdController extends BaseController
{
    public function __construct(
        private readonly IdManagementService $ids = new IdManagementService(),
        private readonly PublicPortalService $publicPortal = new PublicPortalService()
    ) {}

    public function index(): string { 
        $supervisedStaffIds = is_chairperson() ? staff_get_supervised_staff_ids() : null;
        return view('staff/ids', $this->ids->queueData(staff_campus_id(), staff_filter_user_id(), $supervisedStaffIds));
    }
    public function links(): string { return view('staff/links', $this->ids->linksData()); }

    public function createRequest()
    {
        $data = $this->request->getPost();
        $rules = PortalRules::STUDENT + [
            'registration_link_id' => 'required|is_natural_no_zero',
            'consent' => 'required|in_list[1]',
        ];
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'id-create');
        }

        try {
            $reference = $this->publicPortal->createIdRequestByStaff(
                $data,
                auth()->id(),
                staff_campus_id()
            );
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'id-create');
        }

        return redirect()->to('staff/ids')->with('success', "ID request {$reference} created and assigned to you.");
    }

    public function createLink()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, PortalRules::LINK)) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        try { $this->ids->createLink($data, auth()->id()); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage()); }
        return redirect()->to('staff/links')->with('success', 'Registration link created.');
    }

    public function updateLink(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, PortalRules::LINK + ['is_active' => 'required|in_list[0,1]'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'link-edit-' . $id);
        try { $this->ids->updateLink($id, $data); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'link-edit-' . $id); }
        return redirect()->to('staff/links')->with('success', 'Registration link updated.');
    }

    public function deleteLink(int $id) { $this->ids->archiveLink($id); return redirect()->to('staff/links')->with('success', 'Registration link archived.'); }

    public function qr(int $id)
    {
        $link = $this->ids->linkForQr($id, staff_campus_id());
        $result = (new PngWriter())->write(new QrCode(data: site_url('register/' . $link['token']), size: 600, margin: 20));
        return $this->response->setHeader('Content-Type', 'image/png')->setHeader('Content-Disposition', 'inline; filename="registration-qr-' . $id . '.png"')->setBody($result->getString());
    }

    public function updateRequest(int $id)
    {
        $data = $this->request->getPost();
        $rules = PortalRules::STUDENT;
        if (! $this->validateData($data, $rules)) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'id-edit-' . $id);
        try { $this->ids->updateRequest($id, $data, staff_campus_id()); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'id-edit-' . $id); }
        return redirect()->to('staff/ids')->with('success', 'ID request details updated.');
    }

    public function updateReplacement(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['or_number'=>'required|max_length[60]'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'replacement-edit-' . $id);
        $this->ids->updateReplacement($id, (string) $data['or_number'], staff_campus_id());
        return redirect()->to('staff/replacements')->with('success', 'Replacement payment details updated.');
    }

    public function printReplacementReceipt(int $id): string
    {
        return view('staff/official_receipt', ['receipt' => $this->ids->replacementReceiptForPrint($id, staff_campus_id())]);
    }

    public function deleteRequest(int $id, ?string $type = null)
    {
        $this->ids->archiveRequest($id, staff_campus_id(), $type);

        return redirect()->back()->with('success', 'ID request moved to the Recycle Bin.');
    }

    public function changeStatus(int $id)
    {
        if (! $this->validateData($this->request->getPost(), [
            'status' => 'required|in_list[verified,needs_correction,printed,released,rejected]',
            'received_by' => 'permit_empty|max_length[160]|personName',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        try { $this->ids->changeStatus($id, (string) $this->request->getPost('status'), (string) $this->request->getPost('received_by'), staff_campus_id(), auth()->id()); } catch (RuntimeException $exception) { return redirect()->back()->with('error', $exception->getMessage()); }
        return redirect()->back()->with('success', 'ID request updated.');
    }

    public function export()
    {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['Reference', 'Student No', 'Name', 'Campus', 'Program', 'Section', 'Status']);
        foreach ($this->ids->productionRows(staff_campus_id()) as $row) {
            fputcsv($output, sanitize_csv_row([
                $row['reference_no'] ?? '',
                $row['student_no'] ?? '',
                ($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''),
                $row['campus'] ?? '',
                $row['program_strand'] ?? '',
                $row['section'] ?? '',
                $row['status'] ?? '',
            ]));
        }
        rewind($output);
        $csv = (string) stream_get_contents($output);
        fclose($output);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="id-production.csv"')
            ->setBody($csv);
    }

    public function replacements(): string { 
        $supervisedStaffIds = is_chairperson() ? staff_get_supervised_staff_ids() : null;
        return view('staff/replacements', $this->ids->replacementsData(staff_campus_id(), staff_filter_user_id(), $supervisedStaffIds));
    }

    public function recordReplacement()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['student_no'=>'required|max_length[50]|studentNumber'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        try { $this->ids->recordReplacement($data, staff_campus_id(), auth()->id()); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage()); }
        return redirect()->to('staff/replacements')->with('success', 'Payment recorded; replacement is now in ICT queue.');
    }

    public function createReplacementRequest()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['student_no' => 'required|max_length[50]|studentNumber', 'campus_id' => 'required|is_natural_no_zero'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'replacement-create');
        }

        try {
            $reference = $this->publicPortal->createReplacementRequest(
                $data,
                assignedStaffId: auth()->id(),
                allowedCampusId: staff_campus_id()
            );
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'replacement-create');
        }

        return redirect()->to('staff/replacements')->with('success', "Replacement request {$reference} created and assigned to you.");
    }

    public function markReplacementPaid(int $id)
    {
        try { 
            $this->ids->markReplacementAsPaid($id, staff_campus_id(), auth()->id()); 
        } catch (RuntimeException $exception) { 
            return redirect()->back()->with('error', $exception->getMessage()); 
        }
        return redirect()->to('staff/replacements')->with('success', 'Replacement marked as paid. Official receipt generated.');
    }

}
