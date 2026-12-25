<?php

use App\Models\EmailNotificationQueueModel;
use App\Services\RequestStatusEmailNotifier;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class EmailNotificationQueueModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        db_connect('tests')->query(
            'CREATE TABLE db_email_notification_queue (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                recipient_email VARCHAR(254) NULL,
                recipient_name VARCHAR(255) NULL,
                notification_type VARCHAR(40) NOT NULL,
                payload TEXT NOT NULL,
                status VARCHAR(16) NOT NULL,
                attempts INTEGER NOT NULL,
                available_at DATETIME NOT NULL,
                reserved_at DATETIME NULL,
                sent_at DATETIME NULL,
                last_error TEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )'
        );
    }

    protected function tearDown(): void
    {
        db_connect('tests')->query('DROP TABLE IF EXISTS db_email_notification_queue');

        parent::tearDown();
    }

    public function testRequesterStatusUpdatesAreQueuedSeparately(): void
    {
        $notifier = new RequestStatusEmailNotifier();
        $notifier->notify('institutional_email_request', [
            'id' => 1,
            'request_no' => 'REQ-1',
            'client_name' => 'First Requester',
            'institutional_email' => 'first@example.test',
        ], 'submitted', 'received');
        $notifier->notify('institutional_email_request', [
            'id' => 2,
            'request_no' => 'REQ-2',
            'client_name' => 'Second Requester',
            'institutional_email' => 'second@example.test',
        ], 'submitted', 'received');

        $jobs = (new EmailNotificationQueueModel())
            ->where('notification_type', 'requester_status_update')
            ->orderBy('id', 'ASC')
            ->findAll();

        $this->assertCount(2, $jobs);
        $this->assertSame('first@example.test', $jobs[0]['recipient_email']);
        $this->assertSame('second@example.test', $jobs[1]['recipient_email']);
        $this->assertSame('REQ-1', json_decode($jobs[0]['payload'], true, 512, JSON_THROW_ON_ERROR)['request_no']);
        $this->assertSame('REQ-2', json_decode($jobs[1]['payload'], true, 512, JSON_THROW_ON_ERROR)['request_no']);
        $this->assertSame('pending', $jobs[0]['status']);
        $this->assertNull($jobs[0]['user_id']);
    }

    public function testWrongInputNoticeIsQueuedForTheRowEmail(): void
    {
        $id = (new EmailNotificationQueueModel())->enqueueWrongInput('student@example.test');
        $job = (new EmailNotificationQueueModel())->find($id);

        $this->assertSame('student@example.test', $job['recipient_email']);
        $this->assertSame('wrong_input', $job['notification_type']);
        $this->assertSame('pending', $job['status']);
        $this->assertNull($job['user_id']);
    }
}
