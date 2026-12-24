<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddRegistrationForms extends Migration
{
    private const COLUMNS = [
        'google_form_url' => ['type' => 'VARCHAR', 'constraint' => 512, 'null' => true],
        'google_form_id' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
        'form_response_count' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        'form_latest_at' => ['type' => 'DATETIME', 'null' => true],
        'form_checked_at' => ['type' => 'DATETIME', 'null' => true],
    ];

    public function up(): void
    {
        $this->forge->addColumn('registration_links', self::COLUMNS);
    }

    public function down(): void
    {
        $this->forge->dropColumn('registration_links', array_keys(self::COLUMNS));
    }
}
