<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class AppBaseUrlTest extends CIUnitTestCase
{
    public function testBaseUrlFollowsPublicSubdirectoryEntryPoint(): void
    {
        $oldEnvironmentBaseUrl = $_ENV['app.baseURL'] ?? null;
        $hadEnvironmentBaseUrl = array_key_exists('app.baseURL', $_ENV);
        $oldServerBaseUrl = $_SERVER['app.baseURL'] ?? null;
        $hadServerBaseUrl = array_key_exists('app.baseURL', $_SERVER);
        $oldScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $hadScriptName = array_key_exists('SCRIPT_NAME', $_SERVER);
        $oldHttps = $_SERVER['HTTPS'] ?? null;
        $hadHttps = array_key_exists('HTTPS', $_SERVER);

        $_ENV['app.baseURL'] = 'http://example.test/';
        $_SERVER['app.baseURL'] = 'http://example.test/';
        $_SERVER['SCRIPT_NAME'] = '/public/index.php';
        $_SERVER['HTTPS'] = 'on';

        try {
            $this->assertSame('https://example.test/public/', (new App())->baseURL);
        } finally {
            $this->restoreServerValue($_ENV, 'app.baseURL', $hadEnvironmentBaseUrl, $oldEnvironmentBaseUrl);
            $this->restoreServerValue($_SERVER, 'app.baseURL', $hadServerBaseUrl, $oldServerBaseUrl);
            $this->restoreServerValue($_SERVER, 'SCRIPT_NAME', $hadScriptName, $oldScriptName);
            $this->restoreServerValue($_SERVER, 'HTTPS', $hadHttps, $oldHttps);
        }
    }

    public function testBaseUrlIsNotChangedForRootEntryPoint(): void
    {
        $oldEnvironmentBaseUrl = $_ENV['app.baseURL'] ?? null;
        $hadEnvironmentBaseUrl = array_key_exists('app.baseURL', $_ENV);
        $oldServerBaseUrl = $_SERVER['app.baseURL'] ?? null;
        $hadServerBaseUrl = array_key_exists('app.baseURL', $_SERVER);
        $oldScriptName = $_SERVER['SCRIPT_NAME'] ?? null;
        $hadScriptName = array_key_exists('SCRIPT_NAME', $_SERVER);

        $_ENV['app.baseURL'] = 'https://example.test/';
        $_SERVER['app.baseURL'] = 'https://example.test/';
        $_SERVER['SCRIPT_NAME'] = '/index.php';

        try {
            $this->assertSame('https://example.test/', (new App())->baseURL);
        } finally {
            $this->restoreServerValue($_ENV, 'app.baseURL', $hadEnvironmentBaseUrl, $oldEnvironmentBaseUrl);
            $this->restoreServerValue($_SERVER, 'app.baseURL', $hadServerBaseUrl, $oldServerBaseUrl);
            $this->restoreServerValue($_SERVER, 'SCRIPT_NAME', $hadScriptName, $oldScriptName);
        }
    }

    private function restoreServerValue(array &$values, string $key, bool $hadValue, mixed $value): void
    {
        if ($hadValue) {
            $values[$key] = $value;
        } else {
            unset($values[$key]);
        }
    }
}
