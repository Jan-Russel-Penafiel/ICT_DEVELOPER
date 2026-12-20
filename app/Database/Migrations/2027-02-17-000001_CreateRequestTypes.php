<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateRequestTypes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'form_key' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'label' => ['type' => 'VARCHAR', 'constraint' => 100],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('label');
        $this->forge->addUniqueKey('form_key');
        $this->forge->createTable('request_types');
        foreach ([
            'id' => 'Campus ID registration',
            'repair' => 'ICT Service Request',
            'institutional-email' => 'Institutional email repair',
            'reset' => 'Password reset request',
            'replacement' => 'Lost-ID replacement request',
        ] as $key => $label) {
            $this->db->table('request_types')->insert(['form_key' => $key, 'label' => $label]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('request_types');
    }
}
