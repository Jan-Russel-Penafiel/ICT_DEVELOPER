<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;
    protected $rbac;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load helpers
        helper(['rbac']);

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Initialize RBAC service
        $this->rbac = service('rbac');
    }

    protected function submittedData(): array
    {
        if (! $this->request->is('json')) {
            return $this->request->getPost();
        }

        try {
            $data = $this->request->getJSON(true);
        } catch (HTTPException) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Check if current user has permission
     */
    protected function can(string $permission): bool
    {
        return can($permission);
    }

    /**
     * Check if current user lacks permission
     */
    protected function cannot(string $permission): bool
    {
        return cannot($permission);
    }

    /**
     * Authorize permission or redirect with error
     */
    protected function authorize(string $permission, string $message = 'Access Denied'): void
    {
        if ($this->cannot($permission)) {
            session()->setFlashdata('error', $message);
            redirect()->back()->send();
            exit;
        }
    }

    /**
     * Authorize role or redirect with error
     */
    protected function authorizeRole(string|array $role, string $message = 'Access Denied'): void
    {
        $roles = is_array($role) ? $role : [$role];
        
        if (!hasAnyRole($roles)) {
            session()->setFlashdata('error', $message);
            redirect()->back()->send();
            exit;
        }
    }

    /**
     * Get current user
     */
    protected function user(): ?\CodeIgniter\Shield\Entities\User
    {
        return auth()->user();
    }

    /**
     * Check if user is logged in
     */
    protected function isLoggedIn(): bool
    {
        return auth()->loggedIn();
    }

    /**
     * Get authorization context for views
     */
    protected function getAuthContext(): array
    {
        return getAuthContext();
    }
}
