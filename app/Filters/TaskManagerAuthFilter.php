<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\StaffProfileModel;

/**
 * TaskManagerAuthFilter
 * Enforces role-based access control for Task Manager features
 */
class TaskManagerAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $auth = auth();

        if (! $auth->loggedIn()) {
            return redirect()->to('/login')->with('error', 'You must be logged in to access this page.');
        }

        $user = $auth->user();

        // Check if user has any of the required roles
        $requiredRoles = $arguments ?? ['ict_director', 'triads', 'mit_chairperson', 'mis_chairperson', 'superstaff'];

        $hasRequiredRole = false;
        foreach ($requiredRoles as $role) {
            if ($user->inGroup($role)) {
                $hasRequiredRole = true;
                break;
            }
        }

        if (! $hasRequiredRole) {
            return redirect()->back()->with('error', 'Access Denied: You do not have permission to access this resource.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}
