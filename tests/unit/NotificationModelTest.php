<?php

use App\Models\NotificationModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class NotificationModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected function setUp(): void
    {
        parent::setUp();

        db_connect('tests')->query(
            'CREATE TABLE db_notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                type VARCHAR(40) NOT NULL,
                request_id INTEGER NULL,
                request_type VARCHAR(50) NULL,
                message TEXT NOT NULL,
                data TEXT NULL,
                is_read INTEGER NOT NULL DEFAULT 0,
                read_at DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                deleted_at DATETIME NULL
            )'
        );
    }

    protected function tearDown(): void
    {
        db_connect('tests')->query('DROP TABLE IF EXISTS db_notifications');

        parent::tearDown();
    }

    public function testNotificationCanOnlyBeMarkedReadByItsOwner(): void
    {
        $db = db_connect('tests');
        $db->table('db_notifications')->insert([
            'user_id' => 22,
            'type' => 'assignment',
            'message' => 'Task assigned',
            'is_read' => 0,
        ]);
        $notificationId = (int) $db->insertID();

        $model = new NotificationModel();

        $this->assertFalse($model->markAsRead($notificationId, 11));
        $this->assertSame(
            0,
            (int) $db->table('db_notifications')->where('id', $notificationId)->get()->getRowArray()['is_read']
        );
        $this->assertTrue($model->markAsRead($notificationId, 22));
        $this->assertSame(
            1,
            (int) $db->table('db_notifications')->where('id', $notificationId)->get()->getRowArray()['is_read']
        );
    }
}
