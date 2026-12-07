<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class LoadBalancerConfigTest extends CIUnitTestCase
{
    public function testTrustedProxyListIsReadFromEnvironment(): void
    {
        $this->withProxyEnvironment('10.0.0.10, 2001:db8::10', function (): void {
            $this->assertSame(
                [
                    '10.0.0.10'    => 'X-Forwarded-For',
                    '2001:db8::10' => 'X-Forwarded-For',
                ],
                (new App())->proxyIPs,
            );
        });
    }

    public function testInvalidTrustedProxyAddressIsRejected(): void
    {
        $this->withProxyEnvironment('10.0.0.0/24', function (): void {
            $this->expectException(\InvalidArgumentException::class);
            new App();
        });
    }

    private function withProxyEnvironment(string $value, callable $callback): void
    {
        $key        = 'app.proxyIPs';
        $hadValue   = array_key_exists($key, $_ENV);
        $oldValue   = $_ENV[$key] ?? null;
        $_ENV[$key] = $value;

        try {
            $callback();
        } finally {
            if ($hadValue) {
                $_ENV[$key] = $oldValue;
            } else {
                unset($_ENV[$key]);
            }
        }
    }
}
