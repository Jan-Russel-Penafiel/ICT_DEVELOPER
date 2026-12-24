<?php

declare(strict_types=1);

use App\Models\StaffProfileModel;

if (! function_exists('staff_id_task_details_url')) {
    function staff_id_task_details_url(array $task): string
    {
        $source = isset($task['request_id']) ? 'request' : (! empty($task['imported']) ? 'import' : 'sheet');
        return site_url('staff/my-task/id-details/' . $source . '/' . (int) ($task['request_id'] ?? $task['id']));
    }
}

if (! function_exists('staff_task_reference_url')) {
    function staff_task_reference_url(array $task, bool $inIdDialog = false): string
    {
        if (! empty($task['imported'])) {
            // Imports have a release record but no corresponding queue request.
            $target = $inIdDialog ? 'completed_task' : 'completed_id';
            return site_url('staff/my-task?type=completed&highlight=' . rawurlencode($task['history_key']) . '&highlight_type=' . $target);
        }

        $page = match ($task['request_type']) {
            'repair_request' => 'staff/repairs',
            'institutional_email_request' => 'staff/accounts',
            'id_request' => 'staff/ids',
            'replacement' => 'staff/replacements',
            'reset' => 'staff/resets',
            default => 'staff/my-task',
        };
        $key = $task['history_key'] ?? $task['request_id'];
        $queue = $task['request_type'] === 'id_request' && isset($task['request_id']);

        return site_url($page . '?highlight=' . rawurlencode((string) $key) . ($queue ? '&view=queue' : ''));
    }
}

if (! function_exists('staff_account_label')) {
    function staff_account_label(array $account, string $prefix = ''): string
    {
        $name = trim((string) ($account[$prefix . 'full_name'] ?? $account['full_name'] ?? $account['assigned_to_full_name'] ?? ''));
        $username = $account[$prefix . 'username'] ?? $account['username'] ?? $account['assigned_to_username'] ?? '';
        if ($name === '') {
            $name = trim((string) $username);
        }
        if ($name === '') {
            $name = 'Unknown account';
        }

        $roles = $account[$prefix . 'roles'] ?? $account['roles'] ?? $account['role'] ?? $account['assigned_to_roles'] ?? '';
        if (! is_array($roles)) {
            $roles = explode(',', (string) $roles);
        }

        $groupTitles = config('AuthGroups')->groups;
        $roleAbbreviations = [
            'chief_mis' => 'Chief - MIS',
            'chief_ict' => 'Chief - ICT',
            'information_system_analyst' => 'IS Analyst',
            'technical_staff_ict' => 'Technical Staff - ICT',
        ];
        $roleTitles = [];
        foreach ($roles as $role) {
            $role = trim((string) $role);
            if ($role !== '') {
                $roleTitles[] = $roleAbbreviations[$role] ?? ($groupTitles[$role]['title'] ?? $role);
            }
        }

        return $name . ' (' . ($roleTitles === [] ? 'Unassigned' : implode(', ', array_unique($roleTitles))) . ')';
    }
}

if (! function_exists('staff_campus_id')) {
    function staff_campus_id(): ?int
    {
        $user = auth()->user();
        if ($user === null || $user->inGroup('ict', 'ict_director', 'triads', 'chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) return null;
        return (new StaffProfileModel())->campusScopeForUser((int) $user->id);
    }
}

if (! function_exists('staff_can')) {
    function staff_can(string ...$groups): bool
    {
        $user = auth()->user();
        return $user !== null && $user->inGroup(...$groups);
    }
}

if (! function_exists('staff_should_filter_by_assignment')) {
    /**
     * Check whether queue pages should apply the regular staff assignment filter.
     * Chiefs use their supervised staff scope instead.
     * Regular staff members can only see their assigned tasks
     */
    function staff_should_filter_by_assignment(): bool
    {
        $user = auth()->user();
        if ($user === null) return true;
        
        // Directors, chairpersons, and superstaff can see all tasks
        if ($user->inGroup('ict_director', 'triads', 'chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff')) {
            return false;
        }
        
        // Regular staff members should only see their assigned tasks
        return true;
    }
}

if (! function_exists('staff_filter_user_id')) {
    /**
     * Get the user ID for regular staff filtering, or null for other queue scopes.
     */
    function staff_filter_user_id(): ?int
    {
        if (!staff_should_filter_by_assignment()) {
            return null;
        }
        
        $user = auth()->user();
        return $user ? (int)$user->id : null;
    }
}

if (! function_exists('staff_get_supervised_staff_ids')) {
    /**
     * Get the assignment scope for chief request pages, or null for unrestricted queues.
     */
    function staff_get_supervised_staff_ids(): ?array
    {
        $user = auth()->user();
        if ($user === null) return null;
        
        // SuperStaff must see requests across all assignment scopes and risk levels.
        if ($user->inGroup('superstaff')) {
            return null;
        }

        if (!$user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')) {
            return null;
        }

        $userIds = [(int) $user->id];
        if ($user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson')) {
            $userIds = array_merge(
                $userIds,
                (new StaffProfileModel())->getUserIdsBySupervisor((int) $user->id)
            );
        }

        return array_values(array_unique($userIds));
    }
}

if (! function_exists('is_chairperson')) {
    /**
     * Check if the current user is a chairperson (MIT, MIS, or SuperStaff)
     */
    function is_chairperson(): bool
    {
        $user = auth()->user();
        if ($user === null) return false;
        
        return $user->inGroup('chief_ict', 'chief_mis', 'mit_chairperson', 'mis_chairperson', 'superstaff');
    }
}
