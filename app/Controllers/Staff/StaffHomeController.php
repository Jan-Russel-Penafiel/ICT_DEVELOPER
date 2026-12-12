<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\SettingsService;

final class StaffHomeController extends BaseController
{
    public function __construct(private readonly SettingsService $settingsService = new SettingsService()) {}
    public function index(): \CodeIgniter\HTTP\RedirectResponse
    {
        $user = auth()->user();

        if ($user->inGroup('triads')) {
            return redirect()->to(site_url('staff/triads/requests'));
        }

        if ($user->inGroup('ict_director')) {
            return redirect()->to(site_url('staff/accomplished-reports'));
        }

        if ($user->inGroup('superstaff')) {
            return redirect()->to(site_url('staff/ids'));
        }

        if ($user->inGroup('chief_ict', 'chief_mis')) {
            return redirect()->to(site_url('staff/my-staff'));
        }

        return redirect()->to(site_url('staff/my-task'));
    }
    public function settings(): string { return view('staff/settings', ['settings'=>$this->settingsService->settings()]); }
    public function saveSettings()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, ['replacement_fee'=>'required|decimal','release_offset_months'=>'required|integer','email_domain'=>'required|max_length[100]'])) return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        $this->settingsService->saveSettings($data);
        return redirect()->back()->with('success', 'Settings saved.');
    }
}
