<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\InstitutionalEmailRequestModel;
use App\Services\AccountManagementService;
use App\Services\InstitutionalEmailRequestService;
use App\Services\PublicPortalService;
use App\Services\ResetTicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Validation\PortalRules;
use RuntimeException;

final class AccountsController extends BaseController
{
    public function __construct(
        private readonly AccountManagementService $accountService = new AccountManagementService(),
        private readonly InstitutionalEmailRequestService $institutionalEmailService = new InstitutionalEmailRequestService(),
        private readonly PublicPortalService $publicPortal = new PublicPortalService(),
        private readonly ResetTicketService $resetService = new ResetTicketService(),
        private readonly InstitutionalEmailRequestModel $institutionalEmailRequests = new InstitutionalEmailRequestModel(),
    ) {
    }

    public function index(): string
    {
        $supervisedStaffIds = is_chairperson() ? staff_get_supervised_staff_ids() : null;

        return view('staff/accounts', [
            'requests' => $this->institutionalEmailRequests->newestFirst(staff_filter_user_id(), $supervisedStaffIds),
        ]);
    }

    public function createInstitutionalEmailRequest()
    {
        $data = $this->request->getPost();
        $rules = PortalRules::EMAIL_REQUEST;
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'institutional-email-create');
        }

        try {
            $reference = $this->publicPortal->createInstitutionalEmailRequest(
                $data,
                submittedByStaff: true,
                assignedStaffId: auth()->id()
            );
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'institutional-email-create');
        }

        return redirect()->to('staff/accounts')->with('success', "Institutional email request {$reference} created and assigned to you.");
    }

    public function createResetRequest()
    {
        $data = $this->request->getPost();
        $rules = PortalRules::RESET;
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'reset-create');
        }

        try {
            $reference = $this->publicPortal->createResetRequest($data, assignedStaffId: auth()->id());
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'reset-create');
        }

        return redirect()->to('staff/resets')->with('success', "Password reset request {$reference} created and assigned to you.");
    }

    public function updateInstitutionalEmailRequest(int $id)
    {
        $data = $this->request->getPost();
        $rules = PortalRules::EMAIL_REQUEST;
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'institutional-email-edit-' . $id);
        }

        try {
            $this->institutionalEmailService->update($id, $data);
        } catch (PageNotFoundException $exception) {
            return redirect()->to('staff/accounts')->with('error', 'Institutional email request not found.');
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'institutional-email-edit-' . $id);
        }

        return redirect()->to('staff/accounts')->with('success', 'Institutional email request updated.');
    }

    public function deleteInstitutionalEmailRequest(int $id)
    {
        try {
            $this->institutionalEmailService->archive($id);
        } catch (PageNotFoundException $exception) {
            return redirect()->to('staff/accounts')->with('error', 'Institutional email request not found.');
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->to('staff/accounts')->with('success', 'Institutional email request archived.');
    }

    public function changeInstitutionalEmailStatus(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['status' => 'required|in_list[received,completed,rejected]', 'reason' => 'permit_empty|max_length[2000]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'institutional-email-status-' . $id);
        }
        if ($data['status'] === 'rejected' && ! $this->validateData($data, ['reason' => 'required|max_length[2000]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'institutional-email-status-' . $id);
        }

        try {
            $this->institutionalEmailService->transition(
                $id,
                (string) $data['status'],
                (int) auth()->id(),
                isset($data['reason']) ? (string) $data['reason'] : null
            );
        } catch (PageNotFoundException $exception) {
            return redirect()->to('staff/accounts')->with('error', 'Institutional email request not found.');
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (\DomainException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->to('staff/accounts')->with('success', 'Institutional email request status updated.');
    }

    public function createIndividual()
    {
        $data = $this->request->getPost();
        $rules = [
            'student_id' => 'required|is_natural_no_zero',
            'org_unit' => 'required|max_length[190]',
            'default_password' => 'required|min_length[8]|max_length[255]',
        ];
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->with('open_modal', 'create-individual-account');
        }

        try {
            $csv = $this->accountService->createIndividual(
                (int) $data['student_id'],
                trim((string) $data['org_unit']),
                (string) $data['default_password'],
                auth()->id(),
            );
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage())->with('open_modal', 'create-individual-account');
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="institutional-account.csv"')
            ->setBody($csv);
    }

    public function updateIndividual(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['org_unit' => 'required|max_length[190]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'individual-edit-' . $id);
        }
        try {
            $this->accountService->updateIndividual($id, $data);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage())->with('open_modal', 'individual-edit-' . $id);
        } catch (PageNotFoundException $exception) {
            return redirect()->to('staff/accounts')->with('error', 'Individual account not found.');
        }
        return redirect()->to('staff/accounts')->with('success', 'Individual account updated.');
    }

    public function deleteIndividual(int $id)
    {
        try {
            $this->accountService->archiveIndividual($id);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (PageNotFoundException $exception) {
            return redirect()->back()->with('error', 'Individual account not found.');
        }
        return redirect()->to('staff/accounts')->with('success', 'Individual account archived.');
    }

    public function import()
    {
        $file = $this->request->getFile('file');
        if ($file === null) return redirect()->back()->with('error', 'Choose a CSV or XLSX file.');
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['campus_id' => 'required|is_natural_no_zero', 'section' => 'required|max_length[50]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'import-accounts');
        }
        try { $added = $this->accountService->import($file, (int) $data['campus_id'], trim((string) $data['section']), auth()->id()); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'import-accounts'); }
        return redirect()->to('staff/accounts')->with('success', "Imported {$added} records. Temporary passwords are generated only during download.");
    }

    public function export(int $id)
    {
        $csv = $this->accountService->exportCsv($id);
        return $this->response->setHeader('Content-Type', 'text/csv')->setHeader('Content-Disposition', 'attachment; filename="google-batch-' . $id . '.csv"')->setBody($csv);
    }

    public function downloadTemplate()
    {
        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="institutional-account-import-template.xlsx"')
            ->setBody($this->accountService->importTemplate());
    }

    public function downloadCsvTemplate()
    {
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="institutional-account-import-template.csv"')
            ->setBody($this->accountService->importCsvTemplate());
    }

    public function downloadSource(int $id)
    {
        $source = $this->accountService->sourceFilePath($id);
        $download = $this->response->download($source['path'], null);
        if ($download === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $download
            ->setFileName($source['name'])
            ->setHeader('Content-Type', 'application/octet-stream')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    public function updateBatch(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['campus_id'=>'required|is_natural_no_zero','section'=>'required|max_length[50]'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'batch-edit-' . $id);
        try { $this->accountService->updateBatch($id, $data); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'batch-edit-' . $id); }
        return redirect()->to('staff/accounts')->with('success', 'Account batch updated.');
    }

    public function changeBatchStatus(int $id)
    {
        if (! $this->validateData($this->request->getPost(), ['status' => 'required|in_list[active,inactive]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        try {
            $this->accountService->changeBatchStatus($id, (string) $this->request->getPost('status'));
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        } catch (\DomainException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->to('staff/accounts')->with('success', 'Account batch status updated.');
    }

    public function deleteBatch(int $id)
    {
        try { $this->accountService->archiveBatch($id); } catch (RuntimeException $exception) { return redirect()->back()->with('error', $exception->getMessage()); }
        return redirect()->to('staff/accounts')->with('success', 'Account batch and its accounts archived.');
    }

    public function resets(): string { 
        $supervisedStaffIds = is_chairperson() ? staff_get_supervised_staff_ids() : null;
        return view('staff/resets', ['requests' => $this->resetService->all(staff_filter_user_id(), $supervisedStaffIds)]);
    }

    public function updateReset(int $id)
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, PortalRules::RESET + ['channel' => 'required|in_list[online,walk-in,email,phone]'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'reset-edit-' . $id);
        $this->resetService->update($id, $data);
        return redirect()->to('staff/resets')->with('success', 'Reset ticket details updated.');
    }

    public function deleteReset(int $id) { $this->resetService->archive($id); return redirect()->to('staff/resets')->with('success', 'Reset ticket archived.'); }

    public function changeReset(int $id)
    {
        if (! $this->validateData($this->request->getPost(), ['status' => 'required|in_list[verified,reset,closed,rejected]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        try { $this->resetService->transition($id, (string) $this->request->getPost('status'), auth()->id()); } catch (RuntimeException $exception) { return redirect()->back()->with('error', $exception->getMessage()); }
        return redirect()->back()->with('success', 'Reset ticket updated.');
    }
}
