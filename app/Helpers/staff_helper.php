<?php

declare(strict_types=1);

use App\Models\StaffProfileModel;

if (! function_exists('staff_campus_id')) {
    function staff_campus_id(): ?int
    {
        $user = auth()->user();
        if ($user === null || $user->inGroup('admin', 'ict', 'ict_director', 'mit_chairperson', 'mis_chairperson')) return null;
        $campusId = (new StaffProfileModel())->campusIdForUser((int) $user->id);
        return $campusId ?? -1;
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
     * Check if the current staff should only see tasks assigned to them
     * Directors, Chairpersons, and Admins can see all tasks
     * Regular staff members can only see their assigned tasks
     */
    function staff_should_filter_by_assignment(): bool
    {
        $user = auth()->user();
        if ($user === null) return true;
        
        // Directors, chairpersons, and admins can see all tasks
        if ($user->inGroup('admin', 'ict_director', 'mit_chairperson', 'mis_chairperson')) {
            return false;
        }
        
        // Regular staff members should only see their assigned tasks
        return true;
    }
}

if (! function_exists('staff_filter_user_id')) {
    /**
     * Get the user ID to filter by, or null if the staff can see all tasks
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
