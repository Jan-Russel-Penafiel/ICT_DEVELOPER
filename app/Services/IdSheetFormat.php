<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;

/** Translate only the supported display properties, never arbitrary Sheets field masks. */
final class IdSheetFormat
{
    public const READ_FIELDS = 'effectiveValue(numberValue),effectiveFormat(numberFormat(type,pattern),backgroundColor,backgroundColorStyle,textFormat(foregroundColor,foregroundColorStyle,bold,italic,strikethrough,fontFamily,fontSize),horizontalAlignment,verticalAlignment,wrapStrategy,textRotation,borders(top(style),right(style),bottom(style),left(style)))';

    private const TEXT = ['bold' => 'bold', 'italic' => 'italic', 'strike' => 'strikethrough', 'fontFamily' => 'fontFamily', 'size' => 'fontSize'];
    private const ROTATION = ['horizontal-tb' => 0, 'vertical-rl' => -90, 'sideways-lr' => 90];
    private const SIDES = ['top', 'right', 'bottom', 'left'];
    private const NUMBERS = ['decimal' => 'NUMBER', 'currency' => 'CURRENCY', 'percent' => 'PERCENT'];
    private const OPTIONS = [
        'textAlign' => ['horizontalAlignment', ['left' => 'LEFT', 'center' => 'CENTER', 'right' => 'RIGHT']],
        'verticalAlign' => ['verticalAlignment', ['top' => 'TOP', 'middle' => 'MIDDLE', 'bottom' => 'BOTTOM']],
        'whiteSpace' => ['wrapStrategy', ['normal' => 'WRAP', 'nowrap' => 'CLIP']],
    ];

    public static function read(array $format): array
    {
        $text = $format['textFormat'] ?? [];
        $result = [];
        $number = array_search($format['numberFormat']['type'] ?? null, self::NUMBERS, true);
        if ($number !== false) {
            $pattern = $format['numberFormat']['pattern'] ?? '';
            $digits = strlen(explode('.', rtrim($pattern, '%'), 2)[1] ?? '');
            if ($digits <= 12 && $pattern === self::numberPattern($number, $digits)) {
                $result += compact('number', 'digits');
            }
        }
        $rotation = array_search($format['textRotation']['angle'] ?? null, self::ROTATION, true);
        if ($rotation !== false) {
            $result['writingMode'] = $rotation;
        }
        if (isset($format['borders'])) {
            $result['border'] = count(array_filter(self::SIDES, static fn ($side) =>
                ! in_array($format['borders'][$side]['style'] ?? 'NONE', ['NONE', 'STYLE_UNSPECIFIED'], true)
            )) === 4;
        }
        foreach (['backgroundColor' => [$format, 'backgroundColor'], 'color' => [$text, 'foregroundColor']] as $name => [$source, $key]) {
            $rgb = $source[$key . 'Style']['rgbColor'] ?? $source[$key] ?? null;
            if (is_array($rgb)) {
                $hex = '#';
                foreach (['red', 'green', 'blue'] as $channel) {
                    $hex .= sprintf('%02x', (int) round(max(0, min(1, $rgb[$channel] ?? 0)) * 255));
                }
                $result[$name] = $hex;
            }
        }
        foreach (self::TEXT as $name => $key) {
            if (isset($text[$key]) && self::validText($name, $text[$key])) {
                $result[$name] = $text[$key];
            }
        }
        foreach (self::OPTIONS as $name => [$key, $values]) {
            $value = array_search($format[$key] ?? '', $values, true);
            if ($value !== false) {
                $result[$name] = $value;
            }
        }

        return $result;
    }

    private static function numberPattern(string $number, int $digits): string
    {
        $fraction = $digits ? '.' . str_repeat('0', $digits) : '';

        return match ($number) {
            'currency' => '"$"#,##0' . $fraction,
            'percent' => '0' . $fraction . '%',
            'decimal' => '#,##0' . $fraction,
        };
    }

    private static function validText(string $name, mixed $value): bool
    {
        return match ($name) {
            'size' => is_int($value) && $value >= 8 && $value <= 48,
            'fontFamily' => is_string($value) && preg_match('/^[A-Za-z0-9][A-Za-z0-9 -]{0,62}$/D', $value) === 1,
            default => is_bool($value),
        };
    }

    /** A null property clears just that property. Other styles and the cell value survive. */
    public static function patch(array $changes): array
    {
        $format = $mask = [];
        if (array_key_exists('digits', $changes) || array_key_exists('number', $changes)) {
            $number = $changes['number'] ?? null;
            $digits = $changes['digits'] ?? 2;
            if (! array_key_exists('number', $changes) || ($number === null && isset($changes['digits']))
                || ($number !== null && (! is_string($number) || ! isset(self::NUMBERS[$number])))
                || ! is_int($digits) || $digits < 0 || $digits > 12) {
                throw new DomainException('Choose a supported number format and 0 to 12 decimal places.');
            }
            if ($number !== null) {
                $format['numberFormat'] = ['type' => self::NUMBERS[$number], 'pattern' => self::numberPattern($number, $digits)];
            }
            $mask[] = 'userEnteredFormat.numberFormat';
            unset($changes['number'], $changes['digits']);
        }
        foreach ($changes as $name => $value) {
            if ($name === 'color' || $name === 'backgroundColor') {
                $key = $name === 'color' ? 'textFormat.foregroundColorStyle' : 'backgroundColorStyle';
                if ($value !== null) {
                    if (! is_string($value) || ! preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
                        throw new DomainException('Choose a valid cell color.');
                    }
                    $rgb = array_map(static fn ($hex) => hexdec($hex) / 255, str_split(substr($value, 1), 2));
                    $value = ['rgbColor' => array_combine(['red', 'green', 'blue'], $rgb)];
                }
            } elseif ($name === 'border' && ($value === null || is_bool($value))) {
                $key = 'borders';
                $value = $value ? array_fill_keys(self::SIDES, ['style' => 'SOLID']) : null;
            } elseif ($name === 'writingMode' && ($value === null || (is_string($value) && isset(self::ROTATION[$value])))) {
                $key = 'textRotation';
                $value = $value === null ? null : ['angle' => self::ROTATION[$value]];
            } elseif (isset(self::TEXT[$name]) && ($value === null || self::validText($name, $value))) {
                $key = 'textFormat.' . self::TEXT[$name];
            } elseif (isset(self::OPTIONS[$name]) && ($value === null || (is_string($value) && isset(self::OPTIONS[$name][1][$value])))) {
                [$key, $options] = self::OPTIONS[$name];
                $value = $value === null ? null : $options[$value];
            } else {
                throw new DomainException('Unsupported worksheet format.');
            }
            $mask[] = 'userEnteredFormat.' . $key;
            if ($value !== null) {
                if (str_starts_with($key, 'textFormat.')) {
                    $format['textFormat'][substr($key, 11)] = $value;
                } else {
                    $format[$key] = $value;
                }
            }
        }

        return [['userEnteredFormat' => (object) $format], $mask];
    }
}
