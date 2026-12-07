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
            $service = new ActivityLogService();
            $request = service('request');
            
            // Use provided user ID or get from auth
            if ($userId === null && auth()->loggedIn()) {
                $userId = auth()->id();
            }
            
            // Don't log if no user ID
            if ($userId === null) {
                return false;
            }
            
            return $service->log(
                $userId,
                $action,
                $module,
                $description,
                $recordId,
                $request
            );
        } catch (\Exception $e) {
            // Log error but don't break the application
            log_message('error', 'Activity log failed: ' . $e->getMessage());
            return false;
        }
    }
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
            'superadmin' => 'Superadmin',
            'admin' => 'Administrator',
            'ict_director' => 'ICT Director',
            'chief_ict' => 'Chief - Information Communication Technology',
            'chief_mis' => 'Chief - Management Information System',
            'ict' => 'ICT Staff',
            'registrar' => 'Registrar Staff',
            'cashier' => 'Cashier Staff',
        ];
        
        foreach ($groups as $group) {
            if (isset($roleMap[$group])) {
                return $roleMap[$group];
            }
        }
        
        return 'Staff';
    }
}
