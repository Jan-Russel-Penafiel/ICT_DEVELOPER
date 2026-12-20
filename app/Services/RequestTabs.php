<?php

declare(strict_types=1);

namespace App\Services;

final class RequestTabs
{
    // Only group records already visible to this user. Keep the original workflow key for actions.
    public static function group(array $records, array $labels): array
    {
        $groups = array_fill_keys(array_keys($labels), []);
        foreach ($records as $record) {
            $key = $record['request_type'] ?? 'repair_request';
            if ($key === 'repair_request' && isset($record['request_type_id'])) {
                $custom = 'custom-' . $record['request_type_id'];
                if (isset($labels[$custom])) {
                    $key = $custom;
                }
            }
            $groups[$key][] = $record;
        }

        return $groups;
    }

    public static function filter(array $records, array $labels, mixed $selected): array
    {
        $selected = is_string($selected) && isset($labels[$selected]) ? $selected : 'all';
        $groups = self::group($records, $labels);
        $counts = array_map('count', $groups);
        $counts['all'] = count($records);

        return [
            'selected' => $selected,
            'counts' => $counts,
            'records' => $selected === 'all' ? $records : $groups[$selected],
        ];
    }
}
