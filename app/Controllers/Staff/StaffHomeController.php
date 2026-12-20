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
        return redirect()->to(site_url('staff/dashboard'));
    }
    public function settings(): string { return view('staff/settings', ['settings'=>$this->settingsService->settings()]); }
    public function saveSettings()
    {
        $data = $this->request->getPost();
        if (! $this->validateData($data, [
            'replacement_fee' => 'required|moneyAmount',
            'release_offset_months' => 'required|is_natural|less_than_equal_to[120]',
            'email_domain' => 'required|max_length[100]|emailDomain',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $this->settingsService->saveSettings($data);
        return redirect()->back()->with('success', 'Settings saved.');
    }
}
