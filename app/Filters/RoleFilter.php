<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\RbacService;

/**
 * RoleFilter
 * Enhanced role-based filtering with better error handling and logging
 * Alternative to Shield's GroupFilter with additional features
 */
class RoleFilter implements FilterInterface
{
    private RbacService $rbac;

    public function __construct()
    {
        $this->rbac = service('rbac');
    }

    /**
     * Check role before request
     * 
     * @param array|null $arguments Roles to check (any one grants access)
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $auth = auth();

        if (!$auth->loggedIn()) {
            return redirect()->to('/login')->with('error', 'You must be logged in to access this page.');
        }

        $user = $auth->user();

        // If no arguments provided, just check if user is logged in
        if ($arguments === null || empty($arguments)) {
            return null;
        }

        // Check if user has any of the required roles
        $hasRole = false;
        foreach ($arguments as $role) {
            if ($this->rbac->hasRole($user, $role)) {
                $hasRole = true;
                break;
            }
        }

        if (!$hasRole) {
            $rolesList = implode(', ', $arguments);
            log_message('warning', "User {$user->username} denied access - missing roles: {$rolesList}");
            
            return redirect()->back()->with('error', 'Access Denied: You do not have the required role.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}
