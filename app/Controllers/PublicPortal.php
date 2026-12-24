<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ServiceRequestForm;
use App\Services\GoogleFormLink;
use App\Services\PublicPortalService;
use App\Validation\PortalRules;
use RuntimeException;

final class PublicPortal extends BaseController
{
    public function __construct(private readonly PublicPortalService $portal = new PublicPortalService()) {}
    public function register(string $token): string
    {
        $data = $this->portal->registrationPage($token);
        $url = (string) ($data['link']['google_form_url'] ?? '');
        if ($data['open'] && $url !== '') {
            if (! GoogleFormLink::isResponderUrl($url)) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }

            $this->response->noCache();
            return view('public/register', $data + ['embedUrl' => GoogleFormLink::embedUrl($url)]);
        }
        $user = auth()->user();
        $data['defaults'] = $user !== null && $user->inGroup('requester')
            ? (new \App\Services\ClientRequestService())->formDefaults($user)
            : [];

        return view('public/register', $data);
    }

    public function storeRegistration(string $token)
    {
        $data = $this->request->getPost();
        $rules = PortalRules::STUDENT + PortalRules::REQUESTER + [
            'consent' => 'required|in_list[1]',
        ];
        if (! $this->validateData($data, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $this->portal->assertOpenRegistration($token, (string) $data['student_no']);
        } catch (RuntimeException $exception) {
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

        if (is_array($this->request->getFiles()['photo'] ?? null)) {
            return redirect()->back()->withInput()->with('error', 'Choose only one photo.');
        }
        $photo = $this->request->getFile('photo');
        $path = null;
        if ($photo !== null && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $photo->isValid() || $photo->hasMoved()) {
                return redirect()->back()->withInput()->with('error', 'Uploaded photo could not be processed.');
            }
            $mime = $photo->getMimeType();
            $imageInfo = @getimagesize($photo->getTempName());
            if (
                ! in_array($mime, ['image/jpeg', 'image/png'], true)
                || $photo->getSize() > 5 * 1024 * 1024
                || ! is_array($imageInfo)
                || ! in_array($imageInfo[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
                || ($imageInfo[0] ?? 0) < 1 || ($imageInfo[0] ?? 0) > 6000
                || ($imageInfo[1] ?? 0) < 1 || ($imageInfo[1] ?? 0) > 6000
            ) {
                return redirect()->back()->withInput()->with('error', 'Photo must be a valid JPG or PNG image under 5 MB (max 6000x6000 px).');
            }

            $uploadDir = WRITEPATH . 'uploads/private/id-photos';
            if (! is_dir($uploadDir)) {
                @mkdir($uploadDir, 0750, true);
            }
            $safeFilename = bin2hex(random_bytes(16)) . (($imageInfo[2] === IMAGETYPE_PNG) ? '.png' : '.jpg');
            $photo->move($uploadDir, $safeFilename);
            $path = 'private/id-photos/' . $safeFilename;
        }

        try {
            $reference = $this->portal->register($token, $data, $path);
        } catch (RuntimeException $exception) {
            if ($path !== null && is_file(WRITEPATH . 'uploads/' . $path)) {
                @unlink(WRITEPATH . 'uploads/' . $path);
            }
            return redirect()->back()->withInput()->with('error', $exception->getMessage());
        }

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
        if (! $this->validateData($data, PortalRules::RESET + PortalRules::REQUESTER)) {
            return redirect()->to($this->requestFormUrl('reset'))->withInput()->with('errors', $this->validator->getErrors());
        }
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
        $rules = PortalRules::REQUESTER + [
            'student_no' => 'required|max_length[50]|studentNumber',
            'campus_id' => 'required|is_natural_no_zero',
        ];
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
        $key = $data['form_type'] ?? 'repair';
        try {
            $form = ServiceRequestForm::fromInput($data);
            $data = $form->data;
        } catch (\InvalidArgumentException $exception) {
            return redirect()->to('id')->with('error', $exception->getMessage());
        } catch (\DomainException $exception) {
            return redirect()->to($this->requestFormUrl($key))->withInput()->with('error', $exception->getMessage());
        }

        $rules = PortalRules::REPAIR + PortalRules::REQUESTER;
        if (! $this->validateData($data, $rules)) {
            return redirect()->to($this->requestFormUrl($key))->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($message = ServiceRequestForm::categoryError($data)) {
            return redirect()->to($this->requestFormUrl('repair'))->withInput()->with('error', $message);
        }

        try {
            $reference = $this->portal->createRepairRequest($form);
        } catch (RuntimeException $exception) {
            return redirect()->to($this->requestFormUrl($key))->withInput()->with('error', $exception->getMessage());
        }

        $printableRefs = session()->get('printable_repair_refs');
        $printableRefs = is_array($printableRefs) ? $printableRefs : [];
        $printableRefs[$reference] = time();
        session()->set('printable_repair_refs', $printableRefs);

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
        $rules = PortalRules::EMAIL_REQUEST + PortalRules::REQUESTER;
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

    public function printRepair(string $ref)
    {
        $request = $this->portal->repairForPrint($ref);
        $user = auth()->user();

        $isAuthorized = false;
        if ($user !== null) {
            if (! $user->inGroup('requester')) {
                $isAuthorized = true;
            } elseif ((int) ($request['requester_user_id'] ?? 0) === (int) $user->id) {
                $isAuthorized = true;
            }
        }

        if (! $isAuthorized) {
            $printableRefs = session()->get('printable_repair_refs');
            if (is_array($printableRefs) && isset($printableRefs[$ref]) && (time() - (int) $printableRefs[$ref]) <= 3600) {
                $isAuthorized = true;
            }
        }

        if (! $isAuthorized) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Sign in with the SKSU account that owns this service request to view or print its full details.');
        }

        return view('public/repair_print', ['request' => $request]);
    }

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
        return $this->isRequester() && ! str_starts_with($type, 'custom-')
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
