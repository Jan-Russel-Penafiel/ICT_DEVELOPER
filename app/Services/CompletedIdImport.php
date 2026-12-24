<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CampusModel;
use App\Models\CompletedIdRecordModel;
use App\Models\RegistrationLinkModel;
use App\Models\StatusLogModel;
use App\Models\StudentModel;
use App\Validation\PortalRules;
use DomainException;
use RuntimeException;

final class CompletedIdImport
{
    public const GROUPS = ['ict', 'id_staff', 'it_officer', 'information_system_analyst', 'technical_staff_ict'];
    public const COLUMNS = [
        'student_no', 'first_name', 'last_name', 'middle_name', 'program_strand', 'year_level',
        'section', 'contact_no', 'email', 'received_by', 'released_at',
    ];
    public const MAX_ROWS = 250;

    public function windows(?int $campusId): array
    {
        $links = (new RegistrationLinkModel())
            ->select('registration_links.id, registration_links.school_year, registration_links.release_date, campuses.name campus')
            ->join('campuses', 'campuses.id = registration_links.campus_id')
            ->where('registration_links.release_date <=', date('Y-m-d'));
        if ($campusId !== null) {
            $links->where('registration_links.campus_id', $campusId);
        }

        return $links->orderBy('registration_links.release_date', 'DESC')->findAll();
    }

    /** @param resource $stream */
    public function import($stream, int $linkId, ?int $campusId, int $userId): int
    {
        $link = $this->window($linkId, $campusId);
        $rows = $this->readRows($stream, $link['release_date']);
        $skipped = [];

        return $this->save($rows, $link, $userId, 'CSV', false, $skipped);
    }

    /** @return array{count:int, outside:int, skipped:array<string,list<int>>} */
    public function importWorkbook(string $path, int $linkId, ?int $campusId, int $userId, string $releasedAt): array
    {
        $link = $this->window($linkId, $campusId);
        $workbook = (new CompletedIdWorkbook())->read($path);
        return $this->importRows($workbook, $link, $userId, $releasedAt, 'XLSX');
    }

    public function importSheet(array $roster, int $linkId, ?int $campusId, int $userId, string $releasedAt): array
    {
        $link = $this->window($linkId, $campusId);

        return $this->importRows(['printed' => true, 'rows' => $roster], $link, $userId, $releasedAt, 'GSHT');
    }

    public function campusRows(array $rows, int $campusId): array
    {
        $campuses = [];
        foreach ((new CampusModel())->select('id, name, code')->findAll() as $item) {
            foreach ([$item['name'], $item['code']] as $label) {
                $campuses[$this->campusKey($label)] = (int) $item['id'];
            }
        }
        $outside = 0;
        $skipped = [];
        foreach ($rows as $line => $row) {
            $campus = $this->campusKey($row['campus']);
            if ($campus === '') {
                $skipped['Missing campus'][] = $line;
                unset($rows[$line]);
                continue;
            }
            if (! isset($campuses[$campus])) {
                $skipped['Unknown campus'][] = $line;
                unset($rows[$line]);
                continue;
            }
            if ($campuses[$campus] !== $campusId) {
                ++$outside;
                unset($rows[$line]);
                continue;
            }
        }

        return compact('rows', 'outside', 'skipped');
    }

    private function importRows(array $workbook, array $link, int $userId, string $releasedAt, string $source): array
    {
        $printed = $workbook['printed'];
        $selection = $printed ? $this->campusRows($workbook['rows'], (int) $link['campus_id']) : $workbook;
        $outside = $selection['outside'] ?? 0;
        $skipped = $selection['skipped'] ?? [];
        $rows = $seen = [];
        $importFields = array_flip(self::COLUMNS);
        $releasedAt = str_replace('T', ' ', $releasedAt);
        if (strlen($releasedAt) === 16) {
            $releasedAt .= ':00';
        }
        foreach ($selection['rows'] as $line => $row) {
            if ($printed) {
                if (! empty($row['extension']) && $row['last_name'] !== '') {
                    $row['last_name'] .= ' ' . $row['extension'];
                }
                $row += ['middle_name' => '', 'email' => '', 'year_level' => '', 'section' => '', 'received_by' => '', 'released_at' => ''];
                $row['year_level'] = $row['year_level'] !== '' ? $row['year_level'] : 'Not provided';
                $row['section'] = $row['section'] !== '' ? $row['section'] : 'Not provided';
                if ($row['received_by'] === '') {
                    $row['received_by'] = trim(implode(' ', array_filter([$row['first_name'], $row['middle_name'], $row['last_name']])));
                }
                if ($row['released_at'] === '') {
                    if (! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $releasedAt)
                        || ! $this->validRelease($releasedAt, $link['release_date'])) {
                        throw new DomainException('Enter the actual release time for this roster, from the campus release date through now.');
                    }
                    $row['released_at'] = $releasedAt;
                }
                // Preview-only details must not affect validation, duplicate checks or saved records.
                $row = array_intersect_key($row, $importFields);
            }
            $problem = $this->problem($row, $link['release_date']);
            if ($problem !== null) {
                if (! $printed) {
                    throw new DomainException("{$problem} on row {$line}.");
                }
                $skipped[$problem][] = $line;
                continue;
            }

            $key = strtolower($row['student_no']);
            if (isset($seen[$key])) {
                if (! $printed) {
                    throw new DomainException("Duplicate student number on row {$line}.");
                }
                $first = $seen[$key];
                if (isset($rows[$first]) && $rows[$first] !== $row) {
                    unset($rows[$first]);
                    $skipped['Conflicting student number'][] = $first;
                }
                $skipped[isset($rows[$first]) ? 'Duplicate' : 'Conflicting student number'][] = $line;
                continue;
            }
            $seen[$key] = $line;
            $rows[$line] = $row;
        }
        $count = $this->save($rows, $link, $userId, $source, $printed, $skipped);

        return compact('count', 'outside', 'skipped');
    }

    private function campusKey(string $name): string
    {
        return preg_replace('/\s+campus(?:\s+\(main\))?$/i', '', strtolower(trim($name)));
    }

    private function window(int $linkId, ?int $campusId): array
    {
        $link = (new RegistrationLinkModel())->find($linkId);
        if (! $link || ($campusId !== null && (int) $link['campus_id'] !== $campusId)
            || empty($link['release_date']) || $link['release_date'] > date('Y-m-d')) {
            throw new DomainException('Choose a registration window available for release in your campus.');
        }

        return $link;
    }

    private function save(array $rows, array $link, int $userId, string $source, bool $skipExisting, array &$skipped): int
    {
        if (! $rows) {
            return 0;
        }
        $campusId = (int) $link['campus_id'];
        $students = new StudentModel();
        $existing = $students->withDeleted()->select('student_no')->where('campus_id', $campusId)
            ->whereIn('student_no', array_column($rows, 'student_no'))->findAll();
        $known = array_fill_keys(array_map('strtolower', array_column($existing, 'student_no')), true);
        foreach ($rows as $line => $row) {
            if (isset($known[strtolower($row['student_no'])])) {
                if (! $skipExisting) {
                    throw new DomainException("Row {$line} already has a student record on this campus. Remove existing records from the file.");
                }
                $skipped['Already registered'][] = $line;
                unset($rows[$line]);
            }
        }
        if (! $rows) {
            return 0;
        }

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new RuntimeException('Could not start ID import.');
        }
        try {
            foreach (array_chunk($rows, 100) as $batch) {
                $this->saveBatch($batch, $campusId, (int) $link['id'], $userId, $source);
            }
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('Could not finish ID import.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }

        return count($rows);
    }

    private function saveBatch(array $rows, int $campusId, int $linkId, int $userId, string $source): void
    {
        $now = date('Y-m-d H:i:s');
        $students = new StudentModel();
        $history = new CompletedIdRecordModel();
        $records = $releases = $logs = [];
        foreach ($rows as $row) {
            $student = array_intersect_key($row, PortalRules::STUDENT);
            $student['middle_name'] = $student['middle_name'] ?: null;
            $student['email'] = $student['email'] ?: null;
            $records[] = $student + ['campus_id' => $campusId, 'consent_at' => $now];
        }
        if ($students->insertBatch($records) !== count($rows)) {
            throw new RuntimeException('Could not record students.');
        }
        // Resolve generated keys by their unique identifiers, never by assuming sequential IDs.
        $ids = array_column($students->select('id, student_no')->where('campus_id', $campusId)
            ->whereIn('student_no', array_column($rows, 'student_no'))->findAll(), 'id', 'student_no');
        foreach ($rows as $row) {
            $releases[] = [
                'student_id' => $ids[$row['student_no']] ?? throw new RuntimeException('Missing student.'),
                'registration_link_id' => $linkId, 'reference_no' => 'ID-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(8))),
                'recorded_by' => $userId, 'source' => $source,
                'received_by' => $row['received_by'], 'released_at' => $row['released_at'],
            ];
        }
        if ($history->insertBatch($releases) !== count($rows)) {
            throw new RuntimeException('Could not record releases.');
        }
        $inserted = $history->select('id')->whereIn('reference_no', array_column($releases, 'reference_no'))->findAll();
        foreach ($inserted as $release) {
            $logs[] = [
                'entity_type' => 'completed_id', 'entity_id' => $release['id'], 'to_status' => 'released',
                'from_status' => null, 'user_id' => $userId, 'created_at' => $now,
            ];
        }
        if (count($inserted) !== count($rows) || (new StatusLogModel())->insertBatch($logs) !== count($rows)) {
            throw new RuntimeException('Could not record ID release history.');
        }
    }

    private function validRelease(string $date, string $releaseDate): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date);

        return $parsed && $parsed->format('Y-m-d H:i:s') === $date
            && substr($date, 0, 10) >= $releaseDate && $date <= date('Y-m-d H:i:s');
    }

    private function problem(array $row, string $releaseDate): ?string
    {
        foreach ($row as $cell) {
            if (! mb_check_encoding($cell, 'UTF-8') || preg_match('/[\x00-\x1f\x7f]/', $cell)) {
                return 'Invalid text';
            }
        }
        $validator = service('validation');
        $validator->reset()->setRules(PortalRules::STUDENT + [
            'received_by' => 'required|max_length[160]|personName',
            'released_at' => 'required|exact_length[19]|valid_date[Y-m-d H:i:s]',
        ]);
        if (! $validator->run($row)) {
            return 'Check ' . array_key_first($validator->getErrors());
        }

        return $this->validRelease($row['released_at'], $releaseDate) ? null : 'Check release date';
    }

    /** @param resource $stream */
    private function readRows($stream, string $releaseDate): array
    {
        if (fread($stream, 3) !== "\xEF\xBB\xBF") {
            rewind($stream);
        }
        $header = array_map(static fn ($cell) => strtolower(trim((string) $cell)), fgetcsv($stream, 0, ',', '"', '') ?: []);
        if (count($header) !== count(self::COLUMNS) || array_diff(self::COLUMNS, $header)) {
            throw new DomainException('Use the column names in the completed ID CSV template.');
        }

        $rows = $seen = [];
        $line = 1;
        while (($cells = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            ++$line;
            if ($cells === [null]) {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                throw new DomainException('Upload at most ' . self::MAX_ROWS . ' rows per file.');
            }
            if (count($cells) !== count($header)) {
                throw new DomainException("Row {$line} has the wrong number of columns.");
            }
            $row = array_combine($header, array_map('trim', $cells));
            $problem = $this->problem($row, $releaseDate);
            if ($problem !== null) {
                throw new DomainException("{$problem} on row {$line}.");
            }
            $key = strtolower($row['student_no']);
            if (isset($seen[$key])) {
                throw new DomainException("Duplicate student number on row {$line}.");
            }
            $seen[$key] = true;
            $rows[$line] = $row;
        }
        if (! feof($stream) || ! $rows) {
            throw new DomainException('Upload a readable CSV containing at least one ID record.');
        }

        return $rows;
    }
}
