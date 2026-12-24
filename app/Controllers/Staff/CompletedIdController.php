<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Services\CompletedIdImport;
use App\Validation\PortalRules;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

final class CompletedIdController extends BaseController
{
    public function template()
    {
        return $this->response->setContentType('text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="completed-ids.csv"')
            ->setBody(implode(',', CompletedIdImport::COLUMNS) . "\r\n");
    }

    public function import()
    {
        $return = redirect()->to('staff/my-task?type=completed');
        try {
            $file = $this->request->getFiles()['completed_ids'] ?? null;
            $linkId = $this->request->getPost('registration_link_id');
            if (! PortalRules::validId($linkId) || $this->request->getPost('consent') !== '1') {
                throw new DomainException('Choose a registration window and confirm consent and release.');
            }
            if (! $file instanceof UploadedFile || ! $file->isValid() || $file->hasMoved()
                || ! in_array(strtolower($file->getClientExtension()), ['csv', 'xlsx'], true)
                || ! $file->getSize() || $file->getSize() > 1048576) {
                throw new DomainException('Choose one non-empty CSV or XLSX file up to 1 MB.');
            }
            $import = new CompletedIdImport();
            $summary = '';
            if (strtolower($file->getClientExtension()) === 'xlsx') {
                $result = $import->importWorkbook(
                    $file->getTempName(), (int) $linkId, staff_campus_id(), (int) auth()->id(),
                    (string) $this->request->getPost('roster_released_at')
                );
                $count = $result['count'];
                $skipped = array_sum(array_map('count', $result['skipped']));
                $summary = " Skipped {$skipped} rows. {$result['outside']} rows did not match the selected campus.";
                $return->with('id_import_skipped', $result['skipped']);
                if (! $count) {
                    throw new DomainException('No new valid IDs for this campus.' . $summary);
                }
            } else {
                $stream = fopen($file->getTempName(), 'rb');
                if (! $stream) {
                    throw new DomainException('Unable to read this CSV file.');
                }
                try {
                    $count = $import->import($stream, (int) $linkId, staff_campus_id(), (int) auth()->id());
                } finally {
                    fclose($stream);
                }
            }
        } catch (DomainException $error) {
            return $return->with('error', $error->getMessage() . ' No records imported.')->with('open_modal', 'completed-id-import');
        } catch (\Throwable $error) {
            log_message('error', 'Completed ID import failed for staff {id} ({type}).', ['id' => auth()->id(), 'type' => $error::class]);
            return $return->with('error', 'Could not save the ID records. Check for duplicates and retry.')
                ->with('open_modal', 'completed-id-import');
        }

        return $return->with('success', "Saved {$count} ID records in Completed Tasks." . $summary)
            ->with('open_modal', 'completed-id-tasks');
    }
}
