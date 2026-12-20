<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

final class ProfileController extends BaseController
{
    public function index(): string
    {
        $user = $this->user();
        $profile = db_connect()
            ->table(config('Auth')->tables['users'])
            ->select('full_name, phone_number')
            ->where('id', (int) $user->id)
            ->get()
            ->getRowArray();

        if ($profile === null) {
            throw PageNotFoundException::forPageNotFound('The signed-in user profile could not be found.');
        }

        return view('profile', [
            'profile' => $profile,
            'email' => $user->email ?? '',
        ]);
    }

    public function update()
    {
        $data = [
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'phone_number' => trim((string) $this->request->getPost('phone_number')),
        ];

        if (! $this->validateData($data, [
            'full_name' => 'required|max_length[160]|personName',
            'phone_number' => 'permit_empty|max_length[30]|phoneNumber',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId = (int) $this->user()->id;
        $updated = db_connect()
            ->table(config('Auth')->tables['users'])
            ->where('id', $userId)
            ->update($data);

        if ($updated === false) {
            log_message('error', 'Profile update failed for user {userId}.', ['userId' => $userId]);

            return redirect()->back()->withInput()->with('error', 'Your profile could not be saved. Please try again.');
        }

        return redirect()->to(site_url('profile'))->with('success', 'Your profile has been updated.');
    }
}
