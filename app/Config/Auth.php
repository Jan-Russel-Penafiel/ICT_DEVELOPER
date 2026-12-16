<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Authentication\Passwords\CompositionValidator;
use CodeIgniter\Shield\Authentication\Passwords\DictionaryValidator;
use CodeIgniter\Shield\Authentication\Passwords\NothingPersonalValidator;
use CodeIgniter\Shield\Config\Auth as ShieldAuth;

class Auth extends ShieldAuth
{
    public bool $allowRegistration = false;

    /**
     * Enforce composition, personal-info similarity, and common-leaked-password dictionary checks.
     *
     * @var list<class-string<\CodeIgniter\Shield\Authentication\Passwords\ValidatorInterface>>
     */
    public array $passwordValidators = [
        CompositionValidator::class,
        NothingPersonalValidator::class,
        DictionaryValidator::class,
    ];
    public int $minimumPasswordLength = 8;

    /**
     * Prefer Argon2id password hashing when compiled into PHP, falling back to bcrypt.
     */
    public string $hashAlgorithm = PASSWORD_DEFAULT;

    public function __construct()
    {
        parent::__construct();

        if (defined('PASSWORD_ARGON2ID')) {
            $this->hashAlgorithm = PASSWORD_ARGON2ID;
        }
    }

    /**
     * Keep users signed in with a persistent, database-backed token.
     */
    public array $sessionConfig = [
        'field'              => 'user',
        'allowRemembering'   => true,
        'rememberCookieName' => 'remember',
        'rememberLength'     => 14 * DAY,
    ];

    public array $views = [
        'login' => 'auth/login',
        'register' => '\\CodeIgniter\\Shield\\Views\\register',
        'layout' => '\\CodeIgniter\\Shield\\Views\\layout',
        'action_email_2fa' => '\\CodeIgniter\\Shield\\Views\\email_2fa_show',
        'action_email_2fa_verify' => '\\CodeIgniter\\Shield\\Views\\email_2fa_verify',
        'action_email_2fa_email' => '\\CodeIgniter\\Shield\\Views\\Email\\email_2fa_email',
        'action_email_activate_show' => '\\CodeIgniter\\Shield\\Views\\email_activate_show',
        'action_email_activate_email' => '\\CodeIgniter\\Shield\\Views\\Email\\email_activate_email',
        'magic-link-login' => '\\CodeIgniter\\Shield\\Views\\magic_link_form',
        'magic-link-message' => '\\CodeIgniter\\Shield\\Views\\magic_link_message',
        'magic-link-email' => '\\CodeIgniter\\Shield\\Views\\Email\\magic_link_email',
    ];

    /**
     * Password resets are handled through the ICT verification queue.
     * Keep Shield's email magic-link UI disabled until SMTP is configured.
     */
    public bool $allowMagicLinkLogins = false;

    public array $redirects = [
        'register' => '/', 'login' => 'staff/dashboard', 'logout' => 'login',
        'force_reset' => 'staff', 'permission_denied' => 'staff', 'group_denied' => 'staff',
    ];

    public function loginRedirect(): string
    {
        session()->removeTempdata('beforeLoginUrl');

        return site_url(auth()->user()?->inGroup('requester') ? 'client/dashboard' : 'staff/dashboard');
    }
}
