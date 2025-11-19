<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use CodeIgniter\Filters\Cors;

class Filters extends BaseFilters
{
    /**
     * Aliases for Filter classes to
     * make reading things nicer and simpler.
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'cors'          => Cors::class,

        // custom filters
        'auth'          => \App\Filters\WebAuthFilter::class,
        'role'          => \App\Filters\RoleFilter::class,
        'jwt'           => \App\Filters\JwtAuth::class,
    ];

    /**
     * Filters that are always applied before/after
     * every request. (Available in CI 4.4+)
     *
     * If your CI version doesn't support $required,
     * move these into $globals['before'/'after'] instead.
     */
    public array $required = [
        'before' => [
            // Enable in production only; comment out for local HTTP.
            'forcehttps',
            // If you truly want caching globally, you can also add 'pagecache' here.
        ],
        'after' => [
            // Global perf metrics & toolbar (toolbar auto-skips prod).
            'performance',
            'toolbar',
            // 'pagecache', // usually not "required"; enable deliberately per-route.
        ],
    ];

    /**
     * Works on all controllers, except those
     * overridden with any route-specific options.
     */
    public array $globals = [
        'before' => [
            // CSRF globally, but exclude API and payment callbacks
            'csrf' => [
                'except' => [
                    'api/*',
                    'payment/toyyibpay/callback', // ToyyibPay posts here
                ],
            ],
            // If you prefer global page cache, uncomment:
            // 'pagecache',
        ],
        'after' => [
            // Add headers or security here if you wish:
            // 'secureheaders',
        ],
    ];

    /**
     * Filters that are applied to specific HTTP methods.
     * (Leave empty to rely on $globals.)
     */
    public array $methods = [
        // e.g. 'post' => ['csrf'],
    ];

    /**
     * List filter aliases and any before/after URI patterns.
     */
    public array $filters = [
        // Apply CORS to API only so that preflight OPTIONS succeeds.
        'cors' => [
            'before' => ['api/*'],
            'after'  => ['api/*'],
        ],

        // Example: protect customer app with session auth
        // 'auth' => [
        //     'before' => ['app/*'],
        // ],

        // Example: protect admin with role
        // 'role' => [
        //     'before' => ['admin/*'],
        // ],
    ];
}
