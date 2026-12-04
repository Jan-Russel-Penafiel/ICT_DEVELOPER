<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Session\Handlers\FileHandler;
use Config\Session;

/**
 * @internal
 */
final class ExampleSessionTest extends CIUnitTestCase
{
    public function testSessionSimple(): void
    {
        $session = service('session');

        $session->set('logged_in', 123);
        $this->assertSame(123, $session->get('logged_in'));
    }

    public function testFileDriverShorthandUsesFileHandler(): void
    {
        $hadPreviousValue = array_key_exists('session.driver', $_ENV);
        $previousValue    = $_ENV['session.driver'] ?? null;
        $_ENV['session.driver'] = 'file';

        try {
            $config = new Session();
        } finally {
            if ($hadPreviousValue) {
                $_ENV['session.driver'] = $previousValue;
            } else {
                unset($_ENV['session.driver']);
            }
        }

        $this->assertSame(FileHandler::class, $config->driver);
    }
}
