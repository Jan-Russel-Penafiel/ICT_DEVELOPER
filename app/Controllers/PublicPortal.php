<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PublicPortalService;
use RuntimeException;

final class PublicPortal extends BaseController
{
    public function __construct(private readonly PublicPortalService $portal = new PublicPortalService()) {}
    public function register(string $token): string
    {
        $data = $this->portal->registrationPage($token);
        $user = auth()->user();
        $data['defaults'] = $user !== null && $user->inGroup('requester')
            ? (new \App\Services\ClientRequestService())->formDefaults($user)
            : [];

        return view('public/register', $data);
    }

    public function storeRegistration(string $token)
    {
        $data = $this->request->getPost(); $rules = ['account_email'=>'required|valid_email|max_length[254]','student_no'=>'required|max_length[50]','first_name'=>'required|max_length[80]','last_name'=>'required|max_length[80]','program_strand'=>'required|max_length[120]','year_level'=>'required|max_length[30]','section'=>'required|max_length[50]','contact_no'=>'required|max_length[30]','consent'=>'required'];
        if (! $this->validateData($data, $rules)) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        $photo = $this->request->getFile('photo'); $path = null;
        if ($photo !== null && $photo->isValid() && ! $photo->hasMoved()) { if (! in_array($photo->getMimeType(), ['image/jpeg','image/png'], true) || $photo->getSizeByUnit('mb') > 5) return redirect()->back()->withInput()->with('error', 'Photo must be a JPG or PNG under 5 MB.'); $path = $photo->store('private/id-photos'); }
        try { $reference = $this->portal->register($token, $data, $path); } catch (RuntimeException $exception) { return redirect()->back()->withInput()->with('error', $exception->getMessage()); }
        $destination = $this->isRequester() ? site_url('client/requests') : site_url('id') . '?ref=' . $reference;
        return redirect()->to($destination)
            ->with('success', 'Submitted. Keep your reference number: ' . $reference . $this->accountAccessMessage())
            ->with('account_created', ! $this->isRequester());
    }

    public function track(): string
    {
        $ref = trim((string) $this->request->getGetPost('ref'));
        return view('public/track', ['ref'=>$ref] + ($ref === '' ? ['ticket'=>null,'history'=>[]] : $this->portal->trackingData($ref)));
    }

    public function resetRequest(): string { return view('public/reset', ['defaults' => $this->requestDefaults()]); }
    public function storeResetRequest()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['account_email'=>'required|valid_email|max_length[254]','student_no'=>'required|max_length[50]','requester_name'=>'required|max_length[160]','contact'=>'required|max_length[160]'])) return redirect()->to($this->requestFormUrl('reset'))->withInput()->with('errors', $this->validator->getErrors());
        try {
            $reference = $this->portal->createResetRequest($data);
        } catch (RuntimeException $exception) {
            return redirect()->to($this->requestFormUrl('reset'))->withInput()->with('error', $exception->getMessage());
        }
        return redirect()->to($this->requesterRedirect(site_url('id') . '?ref=' . $reference))
            ->with('success', 'Request received. Identity verification is required before a reset. Reference: ' . $reference . $this->accountAccessMessage())
            ->with('account_created', ! $this->isRequester());
    }

    public function storeReplacementRequest()
    {
        $data = $this->request->getPost();
        $rules = [
            'student_no' => 'required|max_length[50]',
            'campus_id' => 'required|integer',
        ];
        $rules['account_email'] = 'required|valid_email|max_length[254]';
        if (! $this->validateData($data, $rules)) {
            return redirect()->to($this->requestFormUrl('replacement'))
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }
        try {
            $reference = $this->portal->createReplacementRequest($data);
        } catch (RuntimeException $exception) {
            return redirect()->to($this->requestFormUrl('replacement'))
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()->to($this->requesterRedirect(site_url('id') . '?request=track&ref=' . $reference))
            ->with('success', 'Lost-ID replacement request received. Keep your reference: ' . $reference . $this->accountAccessMessage())
            ->with('account_created', ! $this->isRequester());
    }

    public function repairRequest(): string { return view('public/repair', ['defaults' => $this->requestDefaults()]); }
    public function storeRepairRequest()
    {
        $data = $this->request->getPost();
        $rules = [
            'account_email' => 'required|valid_email|max_length[254]',
            'office' => 'required|max_length[160]',
            'client_name' => 'required|max_length[160]',
            'contact_number' => 'required|max_length[30]',
            'service_description' => 'required|max_length[2000]'
        ];
        if (! $this->validateData($data, $rules)) {
            return redirect()->to($this->requestFormUrl('repair'))->withInput()->with('errors', $this->validator->getErrors());
        }
        
        if (empty($data['service_type_network'])
            && empty($data['service_type_hardware'])
            && empty($data['service_type_software'])
            && empty($data['service_type_it_assistance'])
            && empty($data['service_type_others'])) {
            return redirect()->to($this->requestFormUrl('repair'))
                ->withInput()
                ->with('error', 'Please select at least one type of service.');
        }
        
        try {
            $reference = $this->portal->createRepairRequest($data);
        } catch (RuntimeException $exception) {
            return redirect()->to($this->requestFormUrl('repair'))->withInput()->with('error', $exception->getMessage());
        }
        $destination = $this->isRequester()
            ? site_url('client/requests')
            : site_url('repair-request/' . $reference . '/print');
        return redirect()->to($destination)
            ->with('success', 'Service request submitted. Reference: ' . $reference . $this->accountAccessMessage())
            ->with('account_created', ! $this->isRequester());
    }

    public function storeInstitutionalEmailRequest()
    {
        $data = $this->request->getPost();
        $rules = [
            'account_email' => 'required|valid_email|max_length[254]',
            'office' => 'required|max_length[160]',
            'client_name' => 'required|max_length[160]',
            'contact_number' => 'required|max_length[30]',
            'institutional_email' => 'required|valid_email|max_length[190]',
            'service_description' => 'required|max_length[2000]',
        ];
        if (! $this->validateData($data, $rules)) {
            return redirect()->to($this->requestFormUrl('institutional-email'))->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $reference = $this->portal->createInstitutionalEmailRequest($data);
        } catch (RuntimeException $exception) {
            return redirect()->to($this->requestFormUrl('institutional-email'))->withInput()->with('error', $exception->getMessage());
        }
        return redirect()->to($this->requesterRedirect(site_url('id') . '?request=track&ref=' . $reference))
            ->with('success', 'Institutional email repair request submitted. Reference: ' . $reference . $this->accountAccessMessage())
            ->with('account_created', ! $this->isRequester());
    }

    public function printRepair(string $ref): string { return view('public/repair_print', ['request'=>$this->portal->repairForPrint($ref)]); }

    private function isRequester(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->inGroup('requester');
    }

    private function requesterRedirect(string $fallback): string
    {
        return $this->isRequester() ? site_url('client/requests') : $fallback;
    }

    private function requestFormUrl(string $type): string
    {
        return $this->isRequester()
            ? site_url('client/requests')
            : site_url('id') . '?request=' . rawurlencode($type);
    }

    private function accountAccessMessage(): string
    {
        return $this->isRequester()
            ? ''
            : ' Your account has been created. Sign in with your verified SKSU Google account to view your requests and notifications.';
    }

    private function requestDefaults(): array
    {
        $user = auth()->user();

        return $user !== null && $user->inGroup('requester')
            ? (new \App\Services\ClientRequestService())->formDefaults($user)
            : [];
    }
}
