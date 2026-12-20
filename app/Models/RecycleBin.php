<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class RecycleBin
{
    private const SOURCES = [
        'ids' => ['id_requests', 'reference_no'],
        'replacements' => ['id_requests', 'reference_no'],
        'accounts' => ['institutional_email_requests', 'request_no'],
        'repairs' => ['repair_requests', 'request_no'],
        'resets' => ['reset_requests', 'ref_no'],
        'links' => ['registration_links', 'school_year'],
        'staff-accounts' => ['users', 'full_name'],
        'request-types' => ['request_types', 'label'],
        'individuals' => ['accounts', 'email'],
        'batches' => ['account_batches', 'section'],
    ];

    private const PAGE_SIZE = 20;

    private function archived(string $queue): BaseBuilder
    {
        if (! isset(self::SOURCES[$queue])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $table = $queue === 'staff-accounts' ? config('Auth')->tables['users'] : self::SOURCES[$queue][0];
        $query = db_connect()->table($table)->where('deleted_at IS NOT NULL');
        return match ($queue) {
            'staff-accounts' => $query->whereIn('id', StaffProfileModel::staffUserIds()),
            'replacements' => $query->where('type', 'replacement'),
            'individuals' => $query->where('account_batch_id', null),
            'request-types' => $query->where('form_key', null),
            default => $query,
        };
    }

    public function page(string $queue, int $page): array
    {
        $query = $this->archived($queue);
        $rows = $query->select('id, deleted_at, ' . self::SOURCES[$queue][1] . ' AS record_label')
            ->orderBy('deleted_at', 'DESC')->orderBy('id', 'DESC')
            ->get(self::PAGE_SIZE + 1, (max(1, min($page, 1000000)) - 1) * self::PAGE_SIZE)
            ->getResultArray();

        return ['rows' => array_slice($rows, 0, self::PAGE_SIZE), 'more' => count($rows) > self::PAGE_SIZE];
    }

    public function restore(string $queue, int $id): bool
    {
        $db = db_connect();
        $query = $this->archived($queue)->where('id', $id);
        $changes = ['deleted_at' => null, 'updated_at' => date('Y-m-d H:i:s')];
        if (! in_array($queue, ['ids', 'replacements'], true)) {
            return $query->update($changes) && $db->affectedRows() === 1;
        }

        $request = (clone $query)->select('student_id, type, status')->get()->getRowArray();
        if ($request === null) {
            return false;
        }
        if ($request['type'] !== 'replacement' || ! in_array($request['status'], IdRequestModel::ACTIVE_REPLACEMENT_STATUSES, true)) {
            return $query->update($changes) && $db->affectedRows() === 1;
        }

        // Serialize with replacement submission and payment for this student.
        $db->transBegin();
        try {
            $studentId = (int) $request['student_id'];
            if ($db->DBDriver === 'MySQLi') {
                $lock = $db->table('students')->select('id')->where('id', $studentId)->getCompiledSelect();
                $db->query($lock . ' FOR UPDATE');
            }
            $active = (new IdRequestModel())->where('student_id', $studentId)
                ->where('type', 'replacement')
                ->whereIn('status', IdRequestModel::ACTIVE_REPLACEMENT_STATUSES)
                ->first();
            if ($active !== null) {
                throw new DomainException('This student already has an active replacement request. The archived request remains in the Recycle Bin.');
            }

            $restored = $query->where('student_id', $studentId)->update($changes) && $db->affectedRows() === 1;
            if (! $restored || ! $db->transStatus()) {
                $db->transRollback();
                return false;
            }

            return $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }
}
