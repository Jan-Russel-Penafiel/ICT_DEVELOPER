<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/** @internal */
final class PortalHealthTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testLivenessAndReadinessWithMissingSchema(): void
    {
        $live = $this->get('health/live');
        $live->assertStatus(200);
        $live->assertJSONExact('{"status":"ok"}');
        $live->assertHeaderMissing('Set-Cookie');
        $live->assertHeaderMissing('Debugbar-Time');
        $this->assertStringContainsString('no-store', $live->response()->getHeaderLine('Cache-Control'));

        $ready = $this->get('health/ready');
        $ready->assertStatus(503);
        $ready->assertJSONExact('{"status":"unavailable"}');
        $ready->assertHeaderMissing('Set-Cookie');
        $this->assertStringContainsString('no-store', $ready->response()->getHeaderLine('Cache-Control'));
    }

    public function testReadinessWithAnAvailableSchema(): void
    {
        $db = db_connect('tests');
        $db->query('CREATE TABLE db_ict_settings ("key" VARCHAR(100) PRIMARY KEY)');

        try {
            $response = $this->get('health/ready');
            $response->assertStatus(200);
            $response->assertJSONExact('{"status":"ok"}');
        } finally {
            $db->query('DROP TABLE db_ict_settings');
        }
    }
}
