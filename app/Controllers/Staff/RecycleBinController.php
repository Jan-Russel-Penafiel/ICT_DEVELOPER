<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\RecycleBin;
use DomainException;

final class RecycleBinController extends BaseController
{
    public function index(string $queue)
    {
        $page = (int) $this->request->getGet('page');

        return $this->response->noCache()->setJSON((new RecycleBin())->page($queue, $page));
    }

    public function restore(string $queue, int $id)
    {
        $destination = match ($queue) {
            'individuals', 'batches' => 'accounts',
            'staff-accounts' => 'users',
            default => $queue,
        };
        try {
            $restored = (new RecycleBin())->restore($queue, $id);
        } catch (DomainException $exception) {
            return redirect()->to('staff/' . $destination)->with('error', $exception->getMessage());
        }

        if ($restored && $queue === 'staff-accounts') {
            log_activity('restored', 'users', 'Staff account restored from the Recycle Bin.', $id);

            return redirect()->to('staff/users')->with('success', 'Staff account restored.');
        }

        return redirect()->to('staff/' . $destination)->with($restored ? 'success' : 'error',
            $restored ? 'Record restored.' : 'This record is no longer in the Recycle Bin.');
    }
}
