<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\EmailNotificationQueueModel;
use App\Services\GoogleIdAccess;
use App\Services\GoogleIdSheet;
use App\Services\IdPrintStatus;
use App\Services\CompletedIdWorkbook;
use App\Validation\PortalRules;
use DomainException;
use RuntimeException;

final class IdSheetController extends BaseController
{
    public function __construct(
        private readonly GoogleIdAccess $access = new GoogleIdAccess(),
        private readonly GoogleIdSheet $sheets = new GoogleIdSheet(),
    ) {}

    public function connect()
    {
        try {
            return redirect()->to($this->access->start((int) auth()->id()));
        } catch (DomainException $error) {
            return redirect()->to('staff/ids')->with('error', $error->getMessage());
        }
    }

    public function disconnect()
    {
        $this->access->disconnect((int) auth()->id());

        return redirect()->to('staff/ids')->with('success', 'Google disconnected. Your saved sheets are kept for next time.');
    }

    public function open()
    {
        $return = redirect()->to('staff/ids');
        $id = $this->request->getPost('registration_link_id');
        if (! $this->access->token((int) auth()->id()) || ! PortalRules::validId($id)) {
            return $return->with('error', $this->access->refreshError() ?? 'Connect Google and choose a registration window.');
        }
        try {
            $source = $this->sheets->source((int) $id, (string) $this->request->getPost('spreadsheet'),
                (string) $this->request->getPost('worksheet'), staff_campus_id());
            $previous = session('id_sheet_source');
            if (! $previous || $previous['linkId'] !== $source['linkId'] || $previous['sheet'] !== $source['sheet']) {
                session()->remove('id_sheet_tabs');
            }
            session()->remove('id_sheet_preview');
            // Only persist a selection after Google returns a readable campus roster.
            session()->set('id_sheet_source', $source);
        } catch (DomainException $error) {
            return $return->withInput()->with('error', $error->getMessage())->with('open_modal', 'id-sheet-open');
        }

        return $return;
    }

    public function sync()
    {
        $this->response->noCache();
        $token = $this->access->token((int) auth()->id());
        $source = session('id_sheet_source');
        if ($this->access->refreshError() === GoogleIdAccess::RETRY) {
            return $this->response->setStatusCode(503)->setJSON(['message' => 'Updates paused. Retrying shortly.']);
        }
        $scope = $this->request->getPost('scope');
        $input = $this->request->getPost('lines');
        $lines = is_string($input) && strlen($input) <= 1000 ? json_decode($input, true, 3) : null;
        if (! $source || ! $token || ! is_string($scope)) {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Refresh ID Management to resume Google access.']);
        }
        if (! is_array($lines) || ! array_is_list($lines) || count($lines) > 100 || array_filter($lines, static fn ($id) => ! is_int($id))) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Invalid worksheet range.']);
        }
        try {
            $current = $this->sheets->preview($source, staff_campus_id(), $token);
            if (! hash_equals($current['scope'], $scope)) {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'Worksheet or columns changed. Refresh to continue.']);
            }
            $formats = $this->sheets->visibleFormats($current, $lines, $token);
        } catch (\Throwable $error) {
            log_message('warning', 'Worksheet refresh failed ({type}).', ['type' => $error::class]);
            return $this->response->setStatusCode(503)->setJSON(['message' => 'Updates paused. Retrying shortly.']);
        }

        $result = ['preview' => $current['fingerprint'], 'formats' => $formats];
        if ($this->request->getPost('preview') !== $current['fingerprint']) {
            $result['rows'] = $current['rows'];
            $result['outside'] = $current['outside'];
        }
        session()->set('id_sheet_preview', $current['fingerprint']);

        return $this->response->setJSON($result);
    }

    public function edit()
    {
        $return = redirect()->to('staff/ids');
        $userId = (int) auth()->id();
        $canEdit = $this->access->canEdit($userId);
        $source = session('id_sheet_source');
        $expected = session('id_sheet_preview');
        $preview = $this->request->getPost('preview');
        $batch = $this->request->getPost('changes');
        $respond = function (string $message, int $status) use ($return, $batch) {
            if ($batch !== null) {
                return $this->response->setStatusCode($status)->setJSON(['success' => $status === 200, 'message' => $message]);
            }

            return $return->with($status === 200 ? 'success' : 'error', $message);
        };
        $refreshError = $this->access->refreshError();
        if ($refreshError !== null) {
            return $respond($refreshError, $refreshError === GoogleIdAccess::RETRY ? 503 : 403);
        }
        if (! $canEdit || ! $source || ! $expected || ! is_string($preview)
            || ! hash_equals($expected, $preview)) {
            return $respond('Refresh the worksheet and check your editing permission before saving.', 403);
        }

        try {
            if ($batch === null) {
                $line = $this->request->getPost('line');
                $changes = [[
                    'line' => PortalRules::validId($line) ? (int) $line : null,
                    'field' => $this->request->getPost('field'), 'value' => $this->request->getPost('cell_value'),
                ]];
            } else {
                $changes = is_string($batch) && strlen($batch) <= 512000 ? json_decode($batch, true, 5) : null;
                if (! is_array($changes)) {
                    throw new DomainException('Invalid changes. Review the selection and try again.');
                }
            }
            $this->sheets->editCells($source, staff_campus_id(), $this->access->token($userId), $expected, $changes);
        } catch (DomainException $error) {
            return $respond($error->getMessage(), 422);
        } catch (\Throwable $error) {
            session()->remove('id_sheet_preview');
            log_message('warning', 'Google Sheets edit could not be confirmed for staff {id} ({type}).', [
                'id' => $userId, 'type' => $error::class,
            ]);
            return $respond('Could not confirm the change. Refresh the worksheet before retrying.', 502);
        }

        session()->remove('id_sheet_preview');
        $count = count($changes);
        log_activity('updated', 'ids', "Edited {$count} Google Sheets roster cells", $source['linkId'], $userId);

        return $respond($count === 1 ? 'Cell saved to Google Sheets.' : "{$count} cells saved to Google Sheets.", 200);
    }

    public function sendWrongInput()
    {
        $this->response->noCache();
        $userId = (int) auth()->id();
        $source = session('id_sheet_source');
        $expected = session('id_sheet_preview');
        $preview = $this->request->getPost('preview');
        $line = $this->request->getPost('line');
        if (! $this->access->canEdit($userId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false, 'message' => $this->access->refreshError() ?? 'Google Sheets editing permission is required.',
            ]);
        }
        if (! $source || ! $expected || ! is_string($preview) || ! hash_equals($expected, $preview)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false, 'message' => 'Refresh the worksheet before sending a notification.',
            ]);
        }
        if (! PortalRules::validId($line) || (int) $line > CompletedIdWorkbook::MAX_ROWS + 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false, 'message' => 'Choose a valid worksheet row.',
            ]);
        }

        try {
            $token = $this->access->token($userId);
            if (! $token) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false, 'message' => $this->access->refreshError() ?? 'Reconnect Google to continue.',
                ]);
            }
            $current = $this->sheets->preview($source, staff_campus_id(), $token);
            if (! hash_equals($preview, $current['fingerprint'])) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false, 'message' => 'Refresh the worksheet before sending a notification.',
                ]);
            }
            $line = (int) $line;
            if (! isset($current['rows'][$line])) {
                return $this->response->setStatusCode(404)->setJSON([
                    'success' => false, 'message' => 'That worksheet row is no longer available.',
                ]);
            }
            if (! isset(IdPrintStatus::invalidStudentNumberRows($current['rows'])[$line])) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false, 'message' => 'This row no longer has an invalid or duplicate student number.',
                ]);
            }
            $row = $current['rows'][$line];
            $email = trim((string) ($row['email'] ?? ''));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false, 'message' => 'This row has no valid email address.',
                ]);
            }
            if ((new EmailNotificationQueueModel())->enqueueWrongInput($email) === false) {
                throw new RuntimeException('Could not queue the wrong-input email.');
            }
        } catch (DomainException $error) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $error->getMessage()]);
        } catch (\Throwable $error) {
            log_message('error', 'Wrong-input email could not be queued by staff {id} ({type}).', [
                'id' => $userId, 'type' => $error::class,
            ]);
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false, 'message' => 'The notification could not be queued. Try again shortly.',
            ]);
        }

        log_activity('sent', 'ids', "Queued wrong-input email for worksheet row {$line}", $source['linkId'], $userId);

        return $this->response->setJSON(['success' => true, 'message' => 'Email queued for sending.']);
    }

}
