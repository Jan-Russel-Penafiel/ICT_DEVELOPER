<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\RepairRequestService;
use RuntimeException;

final class RepairsController extends BaseController
{
    public function __construct(private readonly RepairRequestService $repairs = new RepairRequestService()) {}

    public function index(): string 
    {
        // Check permission using RBAC
        $this->authorize('repairs.view');
        
        $departmentStaffIds = is_chairperson() ? staff_get_department_staff_ids() : null;
        return view('staff/repairs', $this->repairs->indexData(staff_filter_user_id(), $departmentStaffIds)); 
    }

    public function update(int $id)
    {
        // Authorize update permission
        $this->authorize('repairs.update', 'You do not have permission to update repair requests');
        
        $data = $this->request->getPost();
        $rules = [
            'office' => 'required|max_length[160]',
            'client_name' => 'required|max_length[160]',
            'contact_number' => 'required|max_length[30]',
            'service_description' => 'required|max_length[2000]'
        ];
        
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('open_modal', 'repair-edit-' . $id);
        }
        
        $this->repairs->update($id, $data);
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
        
        try {
            $staffId = auth()->id();
            $this->repairs->saveDiagnosis($id, $data, $staffId);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        
        return redirect()->back()->with('success', 'Diagnosis saved successfully.');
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
        $rules = ['conforme_client_name' => 'required|max_length[160]'];
        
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
        
        if (empty($reason)) {
            return redirect()->back()->with('error', 'Rejection reason is required.');
        }
        
        try {
            $this->repairs->rejectRequest($id, $reason, (int) auth()->id());
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        
        return redirect()->back()->with('success', 'Request rejected.');
    }
}
