<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

final class RequestFields
{
    public const MAX_FIELDS = 20;
    public const TYPES = [
        'text' => 'Short text', 'textarea' => 'Long text', 'number' => 'Number',
        'date' => 'Date', 'email' => 'Email', 'select' => 'Dropdown',
        'radio' => 'Single choice', 'checkbox' => 'Multiple choice',
    ];
    public const CHOICES = ['select', 'radio', 'checkbox'];

    public static function definitions(mixed $input): array
    {
        if (! is_array($input) || count($input) > self::MAX_FIELDS) {
            throw new DomainException('Use up to 20 fields per request type.');
        }

        $fields = [];
        $labels = [];
        foreach ($input as $row) {
            if (! is_array($row) || (isset($row['required']) && $row['required'] !== '1')) {
                throw new DomainException('Check the field definition and required setting.');
            }
            $type = $row['type'] ?? null;
            $label = is_string($row['label'] ?? null) ? trim($row['label']) : '';
            if (! is_string($type) || ! isset(self::TYPES[$type])) {
                throw new DomainException('Choose a valid input type for each field.');
            }
            if (! self::validLabel($label) || isset($labels[mb_strtolower($label)])) {
                throw new DomainException('Give each field a unique label of 1 to 100 characters.');
            }
            $labels[mb_strtolower($label)] = true;
            $options = [];
            if (in_array($type, self::CHOICES, true)) {
                $lines = is_string($row['options'] ?? null) ? $row['options'] : '';
                if (mb_strlen($lines) > 3058) {
                    throw new DomainException('Enter up to 30 choices of 100 characters each.');
                }
                foreach (preg_split('/\R/u', $lines) ?: [] as $line) {
                    $choice = trim($line);
                    if ($choice === '') {
                        continue;
                    }
                    if (! self::validLabel($choice) || in_array($choice, $options, true) || count($options) >= 30) {
                        throw new DomainException("Enter up to 30 distinct options of 1 to 100 characters for “{$label}”.");
                    }
                    $options[] = $choice;
                }
                if ($options === []) {
                    throw new DomainException("Enter at least one option for “{$label}”.");
                }
            }
            $fields[] = [
                'label' => $label, 'type' => $type, 'options' => $options,
                'required' => ($row['required'] ?? '') === '1',
            ];
        }

        return $fields;
    }

    private static function validLabel(string $text): bool
    {
        return preg_match('/[^\s\p{Z}\p{Cf}]/u', $text) === 1 && mb_strlen($text) <= 100 && preg_match('/[\x00-\x1F\x7F]/u', $text) === 0;
    }

    public static function version(array $fields): string
    {
        return $fields === [] ? '' : hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR));
    }

    // Store the original labels with the values so later form changes cannot relabel old tickets.
    public static function answers(array $fields, mixed $input): array
    {
        if (! is_array($input) || array_diff_key($input, $fields) !== []) {
            throw new DomainException('The submitted fields do not match this request type.');
        }

        $answers = [];
        foreach ($fields as $index => $field) {
            $type = $field['type'];
            $label = $field['label'];
            $multiple = $type === 'checkbox';
            $value = $input[$index] ?? ($multiple ? [] : '');
            $values = $multiple ? $value : [$value];
            if (! is_array($values) || ! array_is_list($values) || count($values) > 30) {
                throw new DomainException("Check the selection for “{$label}”.");
            }

            $clean = [];
            foreach ($values as $item) {
                if (! is_string($item) || ! mb_check_encoding($item, 'UTF-8')
                    || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $item)) {
                    throw new DomainException("Check the value for “{$label}”.");
                }
                $item = preg_replace('/^[\p{Z}\s\p{Cf}]+|[\p{Z}\s\p{Cf}]+$/u', '', $item);
                if ($item === '' && ! $multiple) {
                    continue;
                }
                $valid = match ($type) {
                    'select', 'radio', 'checkbox' => in_array($item, $field['options'], true) && ! in_array($item, $clean, true),
                    'email' => strlen($item) <= 254 && filter_var($item, FILTER_VALIDATE_EMAIL) !== false,
                    'number' => strlen($item) <= 50 && preg_match('/^-?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)$/D', $item) === 1,
                    'date' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $item, $parts) === 1
                        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]),
                    'text' => mb_strlen($item) <= 255 && ! preg_match('/[\r\n]/', $item),
                    'textarea' => mb_strlen($item) <= 2000,
                    default => false,
                };
                if (! $valid) {
                    throw new DomainException("Check the value for “{$label}”.");
                }
                $clean[] = $item;
            }
            if ($clean === [] && $field['required']) {
                throw new DomainException("Complete the required field “{$label}”.");
            }
            if ($clean !== []) {
                $answers[] = ['label' => $label, 'value' => $multiple ? $clean : $clean[0]];
            }
        }

        return $answers;
    }

    public static function display(?string $json): array
    {
        $rows = json_decode($json ?? '[]', true, 8, JSON_THROW_ON_ERROR);
        foreach ($rows as &$row) {
            if (is_array($row['value'])) {
                $row['value'] = implode("\n", $row['value']);
            }
        }

        return $rows;
    }
}
