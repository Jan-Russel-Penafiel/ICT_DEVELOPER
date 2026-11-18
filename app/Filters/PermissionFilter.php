<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\RbacService;

/**
 * PermissionFilter
 * Filter requests based on specific permissions rather than roles
 * More flexible than group-based filtering
 */
class PermissionFilter implements FilterInterface
{
    private RbacService $rbac;

    public function __construct()
    {
        $this->rbac = service('rbac');
    }

    /**
     * Check permission before request
     * 
     * @param array|null $arguments Permissions to check (any one grants access)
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

        // Check if user has any of the required permissions
        $hasPermission = false;
        foreach ($arguments as $permission) {
            if ($this->rbac->hasPermission($user, $permission)) {
                $hasPermission = true;
                break;
            }
        }

        if (!$hasPermission) {
            $permissionsList = implode(', ', $arguments);
            log_message('warning', "User {$user->username} denied access - missing permissions: {$permissionsList}");
            
            return redirect()->back()->with('error', 'Access Denied: You do not have the required permissions.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing needed
    }
}
