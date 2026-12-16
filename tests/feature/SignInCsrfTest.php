<?php

declare(strict_types=1);

use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/** @internal */
final class SignInCsrfTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testExpiredFormRedirectsToFreshSignInWithoutKeepingSubmittedCredentials(): void
    {
        $result = $this->post('login', [
            csrf_token() => 'expired-form-token',
            'email' => 'fixture@example.test',
            'password' => 'fixture-only-password',
        ]);

        $result->assertStatus(303);
        $result->assertRedirectTo(site_url('login'));
        $result->assertSessionHas('error', 'Your sign-in form expired. Enter your credentials again.');
        $result->assertSessionMissing('_ci_old_input');
    }

    public function testAjaxSignInWithAnInvalidTokenIsRejected(): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionCode(403);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])->post('login', []);
    }

    public function testOtherPostRoutesStillRejectAnInvalidToken(): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionCode(403);

        $this->post('repair-request', []);
    }
}
