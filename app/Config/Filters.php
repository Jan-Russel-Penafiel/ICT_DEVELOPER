<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use App\Filters\PortalCsrfFilter;
use App\Filters\PortalDebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => PortalCsrfFilter::class,
        'portalinput'   => \App\Filters\PortalInputFilter::class,
        'toolbar'       => PortalDebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => \CodeIgniter\Shield\Filters\SessionAuth::class,
        'group'         => \CodeIgniter\Shield\Filters\GroupFilter::class,
        'permission'    => \App\Filters\PermissionFilter::class,
        'role'          => \App\Filters\RoleFilter::class,
        'taskmanager'   => \App\Filters\TaskManagerAuthFilter::class,
        'activitylog'   => \App\Filters\ActivityLogFilter::class,
        'staffonly'     => \App\Filters\StaffOnlyFilter::class,
        'securityheaders' => \App\Filters\SecurityHeadersFilter::class,
        'throttle'      => \App\Filters\RateLimitFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            'invalidchars',
            'csrf',
            'portalinput',
        ],
        'after' => [
            // 'honeypot',
            'securityheaders',
            'activitylog' => ['except' => [
                'health/live', 'health/ready', 'login', 'login/*', 'logout', 'auth/google', 'auth/google/*',
                'client/activity-logs', 'staff/activity-logs',
                'client/notifications/unread-count', 'client/notifications/recent',
                'staff/notifications/unread-count', 'staff/notifications/recent',
            ]],
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'throttle:8,60,auth_login' => [
            'before' => [
                'login',
                'login/*',
                'auth/google',
                'auth/google/*',
            ],
        ],
        'throttle:15,60,public_portal' => [
            'before' => [
                'register/*',
                'reset-request',
                'replacement-request',
                'institutional-email-request',
                'repair-request',
            ],
        ],
        'throttle:30,60,public_lookup' => [
            'before' => [
                'track',
                'repair-request/*/print',
            ],
        ],
        'throttle:5,60,email_test' => [
            'before' => [
                'staff/email-test/send',
                'staff/email-diagnostics/test-all',
            ],
        ],
    ];
}
