<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

final class CompletedIdWorkbook
{
    public const MAX_ROWS = 2500;
    private const ALIASES = [
        'id_number' => 'student_no', 'middle_initial' => 'middle_name', 'lastname' => 'last_name',
        'course' => 'program_strand', 'email_address' => 'email', 'contact_number' => 'contact_no',
        'contact_number_2' => 'contact_no_2', 'fullname' => 'full_name',
    ];
    private const PREVIEW_ONLY = [
        'photo', 'signature', 'birthday', 'address', 'contact_person', 'contact_no_2', 'full_name', 'qr', 'status',
    ];

    /** @return array{printed: bool, rows: array<int, array<string, string>>} */
    public function read(string $path): array
    {
        $calendar = Date::getExcelCalendar();
        try {
            $this->checkArchive($path);
            $reader = new Xlsx();
            $reader->setReadDataOnly(true)->setReadEmptyCells(false);
            $reader->setReadFilter(new class implements IReadFilter {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    if ($row > CompletedIdWorkbook::MAX_ROWS + 1 || strlen($columnAddress) > 1) {
                        throw new DomainException('Use up to 2,500 data rows and columns A through Z.');
                    }

                    return true;
                }
            });
            $sheets = $reader->listWorksheetNames($path);
            if (count($sheets) !== 1) {
                throw new DomainException('Upload a workbook with one worksheet of completed IDs.');
            }
            $book = $reader->load($path);
            return $this->records($book->getSheet(0));
        } catch (DomainException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new DomainException('Unable to read this workbook. Save it as an unprotected Excel .xlsx file.');
        } finally {
            if (isset($book)) {
                $book->disconnectWorksheets();
            }
            Date::setExcelCalendar($calendar);
        }
    }

    private function checkArchive(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new DomainException('Choose a valid Excel .xlsx file.');
        }
        try {
            $size = 0;
            if ($zip->numFiles > 150 || $zip->locateName('xl/workbook.xml') === false) {
                throw new DomainException('Upload a simple Excel workbook with one worksheet.');
            }
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $entry = $zip->statIndex($i);
                if (! $entry || ($size += $entry['size']) > 6 * 1024 * 1024
                    || preg_match('~^xl/(vbaProject\.bin|externalLinks/|embeddings/)~i', $entry['name'])) {
                    throw new DomainException('Remove macros, external links and embedded files. Keep the expanded workbook under 6 MB.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function records(Worksheet $sheet): array
    {
        $headings = [];
        foreach ($sheet->getRowIterator(1, 1)->current()->getCellIterator('A', 'Z') as $cell) {
            $headings[$cell->getColumn()] = $cell->getValue();
        }
        $columns = $this->columns($headings);
        $printed = isset($columns['campus']);
        $rows = [];
        $last = $sheet->getHighestDataRow();
        for ($line = 2; $line <= $last; ++$line) {
            $row = [];
            foreach ($columns as $key => $column) {
                $address = $column . $line;
                $row[$key] = $sheet->cellExists($address) ? $this->value($sheet->getCell($address), $key) : '';
            }
            if (implode('', $row) !== '') {
                $rows[$line] = $row;
            }
        }
        if (! $rows) {
            throw new DomainException('The worksheet has no ID records.');
        }

        return compact('printed', 'rows');
    }

    public function fromGoogleValues(array $values, ?array &$columns = null): array
    {
        if (count($values) > self::MAX_ROWS + 1) {
            throw new DomainException('Use a worksheet with up to 2,500 data rows.');
        }
        $columns = $this->columns($values[0] ?? [], self::PREVIEW_ONLY);
        if (! isset($columns['campus'])) {
            throw new DomainException('Include CAMPUS in the Google Sheet to separate campus records.');
        }

        $rows = [];
        foreach ($values as $index => $cells) {
            if ($index === 0) {
                continue;
            }
            $row = [];
            foreach ($columns as $key => $column) {
                $row[$key] = $this->normalizedValue($cells[$column] ?? '', $key);
            }
            if (implode('', $row) !== '') {
                $rows[$index + 1] = $row;
            }
        }

        return $rows;
    }

    private function columns(array $headings, array $extraFields = []): array
    {
        $columns = [];
        $allowed = [...CompletedIdImport::COLUMNS, 'campus', 'extension', ...$extraFields];
        foreach ($headings as $column => $heading) {
            $key = trim(preg_replace('/\s+/u', '_', strtolower((string) $heading)), '_');
            $key = self::ALIASES[$key] ?? $key;
            if ($key === 'id_status' && $extraFields) {
                $key = 'status';
            }
            if (! in_array($key, $allowed, true)) {
                continue;
            }
            if (isset($columns[$key])) {
                throw new DomainException('Remove duplicate column headings from the workbook.');
            }
            $columns[$key] = $column;
        }
        $printed = isset($columns['campus']);
        $required = $printed
            ? ['student_no', 'first_name', 'last_name', 'program_strand', 'contact_no']
            : CompletedIdImport::COLUMNS;
        if (array_diff($required, array_keys($columns))) {
            throw new DomainException('Use the printedID.xlsx headings or the completed ID template in row 1.');
        }

        return $columns;
    }

    private function value(Cell $cell, string $key): string
    {
        // printedID stores email addresses as formula results. Never execute workbook formulas.
        $value = $cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue();
        return $this->normalizedValue($value, $key);
    }

    public function normalizedValue(mixed $value, string $key): string
    {
        if ($key === 'birthday' && is_numeric($value) && $value >= 1 && $value <= 100000) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        if ($key === 'released_at' && is_numeric($value) && $value >= 1 && $value <= 2958465) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d H:i:s');
        }
        $text = trim((string) $value);
        if (in_array($key, ['contact_no', 'contact_no_2'], true) && preg_match('/^9\d{9}$/D', $text)) {
            return '0' . $text;
        }

        return $text;
    }
}
