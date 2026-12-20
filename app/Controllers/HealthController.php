<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Handlers\FileHandler;
use Throwable;

final class HealthController extends Controller
{
    public function live(): ResponseInterface
    {
        return $this->status('ok');
    }

    public function ready(): ResponseInterface
    {
        $session = config('Session');
        if (($session->driver === FileHandler::class && ! is_writable($session->savePath))
            || (config('Cache')->handler === 'file' && ! is_writable(config('Cache')->file['storePath']))) {
            return $this->status('unavailable', 503);
        }

        try {
            if (db_connect()->table('ict_settings')->select('key')->limit(1)->get() !== false) {
                return $this->status('ok');
            }
        } catch (Throwable) {
            // Public probe responses carry only the overall status.
        }

        return $this->status('unavailable', 503);
    }

    private function status(string $status, int $code = 200): ResponseInterface
    {
        return $this->response->noCache()->setStatusCode($code)->setJSON(['status' => $status]);
    }
}
