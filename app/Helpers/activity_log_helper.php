<?php

declare(strict_types=1);

use App\Services\ActivityLogService;

if (!function_exists('log_activity')) {
    /**
     * Log an activity
     *
     * @param string $action Action performed (created, updated, deleted, etc.)
     * @param string $module Module or section (accounts, id_requests, resets, etc.)
     * @param string $description Human-readable description
     * @param int|null $recordId ID of the affected record
     * @param int|null $userId User ID (defaults to current authenticated user)
     * @return bool
     */
    function log_activity(
        string $action,
        string $module,
        string $description,
        ?int $recordId = null,
        ?int $userId = null
    ): bool {
        try {
            $userId ??= (int) auth()->id();
            if ($userId <= 0) {
                return false;
            }

            if ((new ActivityLogService())->log(
                $userId,
                $action,
                $module,
                $description,
                $recordId,
                service('request')
            )) {
                return true;
            }

            log_message('error', 'Activity log insert failed.');
        } catch (\Throwable $exception) {
            log_message('error', 'Activity log failed ({exceptionType}).', ['exceptionType' => $exception::class]);
        }

        return false;
    }
}

function activity_log_filters(array $query): array
{
    $filters = [];
    foreach (['module' => 50, 'action' => 100, 'search' => 100] as $key => $maxLength) {
        $value = $query[$key] ?? null;
        if (is_string($value) && trim($value) !== '') {
            $filters[$key] = mb_substr(trim($value), 0, $maxLength);
        }
    }

    foreach (['date_from', 'date_to'] as $key) {
        $value = $query[$key] ?? null;
        if (is_string($value) && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $filters[$key] = $value;
        }
    }

    $userId = $query['user_id'] ?? null;
    if (is_string($userId) && filter_var($userId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
        $filters['user_id'] = (string) (int) $userId;
    }

    return $filters;
}

if (!function_exists('get_user_role_display')) {
    /**
     * Get a user-friendly role display name
     *
     * @param array $groups User groups
     * @return string
     */
    function get_user_role_display(array $groups): string
    {
        $roleMap = [
            'ict_director' => 'ICT Director',
            'chief_ict' => 'Chief - Information Communication Technology',
            'chief_mis' => 'Chief - Management Information System',
            'ict' => 'ICT Staff',
        ];
        
        foreach ($groups as $group) {
            if (isset($roleMap[$group])) {
                return $roleMap[$group];
            }
        }
        
        return 'Staff';
    }
}
