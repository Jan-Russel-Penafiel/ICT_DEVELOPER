<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IdSheetStatusModel;
use App\Validation\PortalRules;
use DomainException;
use RuntimeException;

final class IdPrintStatus
{
    public const COLORS = ['#87ceeb' => 'ready_to_print', '#ffff00' => 'printed', '#ffffff' => 'clear'];
    public const LABELS = ['ready_to_print' => 'Ready to print', 'printed' => 'Printed', 'clear' => 'Undo print status'];

    public static function worksheet(array $link, string $spreadsheet, int $tab): string
    {
        return hash('sha256', implode(':', ['sheet', $link['campus_id'], $spreadsheet, $tab]));
    }

    /** Older records included the registration window even when staff opened the same campus worksheet. */
    public static function worksheetKeys(array $link, string $spreadsheet, int $tab): array
    {
        $keys = [self::worksheet($link, $spreadsheet, $tab)];
        $windows = (new IdSheetStatusModel())->distinct()->where('campus_id', $link['campus_id'])
            ->findColumn('registration_link_id');
        foreach ($windows ?? [] as $window) {
            $keys[] = hash('sha256', implode(':', [$window, $link['campus_id'], $spreadsheet, $tab]));
        }

        return $keys;
    }

    public static function printTab(array $target, array $link, string $spreadsheet, array $tabs): ?string
    {
        if ((int) $target['campus_id'] !== (int) $link['campus_id']) {
            return null;
        }
        foreach ($tabs as $id => $name) {
            $legacy = hash('sha256', implode(':', [$target['registration_link_id'], $link['campus_id'], $spreadsheet, $id]));
            if (in_array($target['worksheet'], [self::worksheet($link, $spreadsheet, $id), $legacy], true)) {
                return $name;
            }
        }

        return null;
    }

    public static function annotate(array &$rows, array $worksheetKeys): void
    {
        $saved = (new IdSheetStatusModel())->forWorksheet($worksheetKeys);
        $counts = array_count_values(array_map(
            static fn (array $row): string => self::studentNumberKey($row['student_no'] ?? ''),
            $rows,
        ));
        foreach ($rows as &$row) {
            $key = self::studentNumberKey($row['student_no'] ?? '');
            $previous = $saved[$key] ?? null;
            // An edit made outside the portal has no verifiable portal author.
            if ($previous && in_array($previous['status'], ['ready_to_print', 'printed'], true) && $counts[$key] === 1
                && strcasecmp(trim($row['status'] ?? ''), self::LABELS[$previous['status']]) === 0) {
                $row['status_by'] = staff_account_label($previous);
                $row['status_at'] = format_manila_datetime($previous['changed_at']);
                $row['print_id'] = (int) $previous['id'];
            }
        }
    }

    public static function invalidStudentNumberRows(array $rows): array
    {
        return array_fill_keys(array_keys(self::studentNumberIssues($rows)), true);
    }

    private static function studentNumberIssues(array $rows): array
    {
        $issues = [];
        $validNumbers = [];
        $validator = service('validation');
        foreach ($rows as $line => $row) {
            $studentNo = trim((string) ($row['student_no'] ?? ''));
            if (! $validator->reset()->setRules(['student_no' => PortalRules::STUDENT['student_no']])->run($row)) {
                $rawStudentNo = (string) ($row['student_no'] ?? '');
                $issues[$line] = ['type' => $studentNo === '' ? 'blank'
                    : (mb_strlen($rawStudentNo) > 50 ? 'too_long' : 'format')];
                continue;
            }
            $validNumbers[self::studentNumberKey($studentNo)][] = $line;
        }
        foreach ($validNumbers as $lines) {
            if (count($lines) < 2) {
                continue;
            }
            sort($lines, SORT_NUMERIC);
            foreach ($lines as $line) {
                $issues[$line] = ['type' => 'duplicate', 'lines' => $lines];
            }
        }
        ksort($issues, SORT_NUMERIC);

        return $issues;
    }

    private static function studentNumberKey(mixed $studentNo): string
    {
        return strtolower(trim((string) $studentNo));
    }

    private static function studentNumberError(int|string $line, array $issue): string
    {
        if ($issue['type'] === 'duplicate') {
            $otherLines = array_values(array_filter(
                $issue['lines'],
                static fn (int|string $duplicateLine): bool => (string) $duplicateLine !== (string) $line,
            ));

            return "Row {$line} has a duplicate student number; the same number also appears in row"
                . (count($otherLines) === 1 ? ' ' : 's ') . implode(', ', $otherLines) . '.';
        }
        if ($issue['type'] === 'blank') {
            return "Row {$line} has a blank student number.";
        }
        if ($issue['type'] === 'too_long') {
            return "Row {$line} has a student number longer than the 50-character limit.";
        }

        return "Row {$line} has an invalid student number format. Start with a letter or digit, include at least one digit, and use only letters, digits, spaces, periods, slashes, underscores, or hyphens.";
    }

    public static function changes(array $changes, array $rows): array
    {
        $statuses = [];
        $issues = self::studentNumberIssues($rows);
        foreach ($changes as $change) {
            $color = strtolower($change['format']['backgroundColor'] ?? '');
            if (! isset(self::COLORS[$color])) {
                continue;
            }
            $line = $change['line'];
            if (isset($statuses[$line])) {
                if ($statuses[$line] !== self::COLORS[$color]) {
                    throw new DomainException("Choose just one print color for row {$line}.");
                }
                continue;
            }
            $row = $rows[$line];
            if (isset($issues[$line])) {
                throw new DomainException(self::studentNumberError($line, $issues[$line]));
            }
            if (! in_array(strtolower($row['status'] ?? ''), ['', 'ready to print', 'printed'], true)) {
                throw new DomainException("Row {$line} already has another status. Check the worksheet before changing it.");
            }
            $statuses[$line] = self::COLORS[$color];
        }

        return $statuses;
    }

    public static function save(array $current, array $statuses, int $userId, callable $write): void
    {
        $db = db_connect();
        if (! $db->transBegin()) {
            throw new RuntimeException('Could not start the print status update.');
        }
        try {
            (new IdSheetStatusModel())->recordChanges($current, $statuses, $userId);
            if (! $db->transStatus()) {
                throw new RuntimeException('Could not prepare the print status update.');
            }
            // Google applies formatting and status in one batch. Rejecting it rolls back local credit.
            $write();
            if (! $db->transCommit()) {
                throw new RuntimeException('Could not confirm the print status update.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }
}
