<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ContentSecurityPolicy extends BaseConfig
{
    public bool $reportOnly = false;
    public ?string $reportURI = null;
    public ?string $reportTo = null;
    public bool $upgradeInsecureRequests = (ENVIRONMENT === 'production');

    public $defaultSrc = 'self';

    public $scriptSrc = [
        'self',
        'unsafe-inline',
        'https://cdn.jsdelivr.net',
        'https://unpkg.com',
    ];

    public array|string $scriptSrcElem = [
        'self',
        'unsafe-inline',
        'https://cdn.jsdelivr.net',
        'https://unpkg.com',
    ];

    public array|string $scriptSrcAttr = [
        'unsafe-inline',
    ];

    public $styleSrc = [
        'self',
        'unsafe-inline',
        'https://cdn.jsdelivr.net',
        'https://fonts.googleapis.com',
    ];

    public array|string $styleSrcElem = [
        'self',
        'unsafe-inline',
        'https://cdn.jsdelivr.net',
        'https://fonts.googleapis.com',
    ];

    public array|string $styleSrcAttr = [
        'unsafe-inline',
    ];

    public $imageSrc = [
        'self',
        'data:',
        'blob:',
    ];

    public $baseURI = 'self';

    public $childSrc = [
        'self',
        'https://maps.google.com',
        'https://www.google.com',
    ];

    public $connectSrc = [
        'self',
        'https://cdn.jsdelivr.net',
        'https://unpkg.com',
    ];

    public $fontSrc = [
        'self',
        'https://fonts.gstatic.com',
        'data:',
    ];

    public $formAction = [
        'self',
        'https://accounts.google.com',
    ];

    /**
     * Prevent clickjacking by disallowing any site from framing this portal.
     */
    public $frameAncestors = 'none';

    /**
     * Campus maps and published Google Forms.
     */
    public $frameSrc = [
        'self',
        'https://docs.google.com/forms/',
        'https://forms.gle',
        'https://maps.google.com',
        'https://www.google.com',
    ];

    public $mediaSrc = 'self';

    public $objectSrc = 'none';

    public $manifestSrc = 'self';

    public array|string $workerSrc = [
        'self',
        'blob:',
    ];

    public $pluginTypes;
    public $sandbox;

    public string $styleNonceTag = '{csp-style-nonce}';
    public string $scriptNonceTag = '{csp-script-nonce}';

    /**
     * Views attach nonces explicitly with csp_script_nonce() and csp_style_nonce().
     */
    public bool $autoNonce = false;
}
