<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTriadsRole extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('auth_groups')) {
            return;
        }

        $table = $this->db->table('auth_groups');
        $existing = $table->where('group', 'triads')->get()->getRow();
        if ($existing === null) {
            $table->insert([
                'group' => 'triads',
                'title' => 'Triads (ICT In-charge)',
                'description' => 'Supervises incoming ICT requests and assigns them to MIT or MIS chairpersons.',
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('auth_groups')) {
            $this->db->table('auth_groups')->where('group', 'triads')->delete();
        }
    }
}
