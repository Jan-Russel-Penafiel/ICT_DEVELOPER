<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/** @internal */
final class GoogleAuthTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private array $settingsHandlers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsHandlers = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        Services::resetSingle('settings');
        Services::resetSingle('auth');
    }

    protected function tearDown(): void
    {
        config('Settings')->handlers = $this->settingsHandlers;
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        parent::tearDown();
    }

    public function testGoogleRedirectUsesInstalledOAuthClient(): void
    {
        $previous = $_ENV;
        try {
            $_ENV['GOOGLE_CLIENT_ID']     = 'test-client';
            $_ENV['GOOGLE_CLIENT_SECRET'] = 'test-only';
            $_ENV['GOOGLE_REDIRECT_URI']  = 'https://example.org/auth/google/callback';

            $result = $this->get('auth/google');
            $result->assertRedirect();
            $url = $result->response()->getHeaderLine('Location');
            $this->assertSame('accounts.google.com', parse_url($url, PHP_URL_HOST));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->assertSame('test-client', $query['client_id']);
            $this->assertSame($_ENV['GOOGLE_REDIRECT_URI'], $query['redirect_uri']);
            $this->assertSame('openid email profile', $query['scope']);
            $this->assertNotEmpty($query['state']);
            $result->assertSessionHas('google_oauth_state', $query['state']);
        } finally {
            $_ENV = $previous;
        }
    }

    public function testCallbackRejectsMismatchedState(): void
    {
        $this->withSession(['google_oauth_state' => 'expected'])
            ->get('auth/google/callback?state=wrong')
            ->assertRedirectTo(site_url('login'));
    }
}
