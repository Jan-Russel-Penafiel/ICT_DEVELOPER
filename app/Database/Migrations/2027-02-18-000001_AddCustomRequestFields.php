<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddCustomRequestFields extends Migration
{
    private const COLUMNS = ['request_types' => 'form_fields', 'repair_requests' => 'custom_answers'];

    public function up()
    {
        foreach (self::COLUMNS as $table => $column) {
            if (! $this->db->fieldExists($column, $table)) {
                $this->forge->addColumn($table, [$column => ['type' => 'MEDIUMTEXT', 'null' => true]]);
            }
        }
    }

    public function down()
    {
        foreach (array_reverse(self::COLUMNS) as $table => $column) {
            $this->forge->dropColumn($table, $column);
        }
    }
}
