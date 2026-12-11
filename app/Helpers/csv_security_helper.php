<?php

declare(strict_types=1);

if (! function_exists('sanitize_csv_cell')) {
    /**
     * Neutralizes spreadsheet formula injection triggers (=, +, -, @, tab, CR)
     * so exported CSV/Excel cells are treated strictly as literal text.
     */
    function sanitize_csv_cell(mixed $value): string
    {
        if ($value === null || is_bool($value)) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $trimmed = ltrim($text, " ");
        if ($trimmed !== '' && preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
            return "'" . $text;
        }

        return $text;
    }
}

if (! function_exists('sanitize_csv_row')) {
    /**
     * @param list<mixed> $row
     * @return list<string>
     */
    function sanitize_csv_row(array $row): array
    {
        return array_map(static fn (mixed $cell): string => sanitize_csv_cell($cell), $row);
    }
}
