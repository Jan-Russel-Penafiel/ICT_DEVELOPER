<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\RequestTypeModel;
use App\Services\PublicPortalService;
use App\Services\RepairRequestService;
use App\Services\RequestTabs;
use App\Services\ServiceRequestForm;
use App\Validation\PortalRules;
use RuntimeException;

final class RepairsController extends BaseController
{
    public function __construct(
        private readonly RepairRequestService $repairs = new RepairRequestService(),
        private readonly PublicPortalService $publicPortal = new PublicPortalService()
    ) {}

    public function index(): string 
    {
        // Check permission using RBAC
        $this->authorize('repairs.view');
        
        $supervisedStaffIds = is_chairperson() ? staff_get_supervised_staff_ids() : null;
        $catalog = (new RequestTypeModel())->catalog();
        $serviceTypes = array_filter($catalog['requestChoices'], static fn ($key) => str_starts_with($key, 'custom-'), ARRAY_FILTER_USE_KEY);
        $data = $this->repairs->indexData(staff_filter_user_id(), $supervisedStaffIds);
        $labels = ['all' => 'All ICT service requests', 'repair_request' => $catalog['requestChoices']['repair'] ?? 'ICT Service Request'] + $serviceTypes;
        $tabs = RequestTabs::filter($data['requests'], $labels, $this->request->getGet('type'));

        return view('staff/repairs', [
            'requests' => $tabs['records'],
            'offices' => $data['offices'],
            'selectedType' => $tabs['selected'],
            'filterTabs' => $labels,
            'typeCounts' => $tabs['counts'],
            'customTypes' => $serviceTypes,
            'repairLabel' => $labels['repair_request'],
            'requestFields' => $catalog['requestFields'],
        ]);
    }

    public function create()
    {
        try {
            $form = ServiceRequestForm::fromInput($this->request->getPost());
            $data = $form->data;
        } catch (\InvalidArgumentException $exception) {
            return redirect()->to('staff/repairs')->with('error', $exception->getMessage());
        } catch (\DomainException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'repair-create');
        }

        $rules = PortalRules::REPAIR;
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('open_modal', 'repair-create');
        }
        if ($message = ServiceRequestForm::categoryError($data)) {
            return redirect()->back()->withInput()->with('open_modal', 'repair-create')->with('error', $message);
        }

        try {
            $reference = $this->publicPortal->createRepairRequest($form, assignedStaffId: auth()->id());
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'repair-create');
        }

        $destination = 'staff/repairs' . ($form->typeId !== null ? '?type=custom-' . $form->typeId : '');
        return redirect()->to($destination)->with('success', "Service request {$reference} created and assigned to you.");
    }

    public function update(int $id)
    {
        // Authorize update permission
        $this->authorize('repairs.update', 'You do not have permission to update repair requests');
        
        $data = $this->request->getPost();
        $rules = PortalRules::REPAIR;
        
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_modal', 'repair-edit-' . $id);
        }
        
        try {
            $this->repairs->update($id, $data);
        } catch (\DomainException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage())->with('open_modal', 'repair-edit-' . $id);
        }
        return redirect()->to('staff/repairs')->with('success', 'Service request details updated.');
    }

    public function delete(int $id) 
    { 
        // Only admins can delete
        $this->authorize('repairs.delete', 'You do not have permission to delete repair requests');
        
        $this->repairs->archive($id); 
        return redirect()->to('staff/repairs')->with('success', 'Service request archived.'); 
    }

    public function receive(int $id)
    {
        // Check if user can update repairs
        $this->authorize('repairs.update');
        
        try {
            $staffId = auth()->id();
            $this->repairs->receiveRequest($id, $staffId);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->back()->with('success', 'Request marked as received.');
    }

    public function diagnosis(int $id)
    {
        // Check if user can update repairs
        $this->authorize('repairs.update');
        
        $data = $this->request->getPost();
        $rules = [
            'can_be_repaired' => 'required|in_list[0,1]',
            'diagnosis_parts_replacement' => 'permit_empty|in_list[1]',
            'diagnosis_cost_exceeds_30_percent' => 'permit_empty|in_list[1]',
            'diagnosis_incompatible_software' => 'permit_empty|in_list[1]',
            'acquisition_cost' => 'permit_empty|moneyAmount',
        ];

        if (! $this->validateData($data, $rules)) {
            return redirect()->to('staff/repairs')
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_modal', 'repair-diagnosis-' . $id);
        }
        
        try {
            $staffId = auth()->id();
            $rejected = $this->repairs->saveDiagnosis($id, $data, $staffId);
        } catch (RuntimeException $exception) {
            return redirect()->to('staff/repairs')->with('error', $exception->getMessage());
        }
        
        return redirect()->to('staff/repairs')->with(
            'success',
            $rejected ? 'Diagnosis saved and request rejected.' : 'Diagnosis saved successfully.'
        );
    }

    public function assessment(int $id)
    {
        // Check if user can update repairs
        $this->authorize('repairs.update');
        
        $data = $this->request->getPost();
        $rules = ['assessment' => 'required|max_length[2000]'];
        
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }
        
        try {
            $staffId = auth()->id();
            $this->repairs->saveAssessment($id, $data, $staffId);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        
        return redirect()->back()->with('success', 'Assessment saved successfully.');
    }

    public function conforme(int $id)
    {
        // Check if user can update repairs
        $this->authorize('repairs.update');
        
        $data = $this->request->getPost();
        $rules = ['conforme_client_name' => 'required|max_length[160]|personName'];
        
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }
        
        try {
            $this->repairs->saveConforme($id, $data);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        
        return redirect()->back()->with('success', 'Service request completed.');
    }

    public function reject(int $id)
    {
        // Check if user can update repairs
        $this->authorize('repairs.update');
        
        $reason = $this->request->getPost('reason');
        
        if (! $this->validateData(['reason' => $reason], ['reason' => 'required|max_length[2000]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        
        try {
            $this->repairs->rejectRequest($id, $reason, (int) auth()->id());
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        
        return redirect()->back()->with('success', 'Request rejected.');
    }
}
