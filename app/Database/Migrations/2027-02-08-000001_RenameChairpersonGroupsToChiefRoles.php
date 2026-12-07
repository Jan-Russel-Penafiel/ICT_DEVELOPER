<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

class RenameChairpersonGroupsToChiefRoles extends Migration
{
    private const ROLE_RENAMES = [
        'mit_chairperson' => [
            'group' => 'chief_ict',
            'title' => 'Chief - Information Communication Technology',
            'description' => 'Manages the Information Communication Technology department.',
            'legacyTitle' => 'MIT Chairperson',
            'legacyDescription' => 'Manages MIT department staff and assignments.',
        ],
        'mis_chairperson' => [
            'group' => 'chief_mis',
            'title' => 'Chief - Management Information System',
            'description' => 'Manages the Management Information System department.',
            'legacyTitle' => 'MIS Chairperson',
            'legacyDescription' => 'Manages MIS department staff and assignments.',
        ],
    ];

    public function up(): void
    {
        $this->db->transBegin();

        try {
            foreach (self::ROLE_RENAMES as $legacyGroup => $role) {
                $this->renameMemberships($legacyGroup, $role['group']);
                $this->renameGroupDefinition(
                    $legacyGroup,
                    $role['group'],
                    $role['title'],
                    $role['description']
                );
            }

            if ($this->db->tableExists('auth_groups')) {
                $this->db->table('auth_groups')
                    ->where('group', 'triads')
                    ->update(['description' => 'Supervises incoming ICT requests and assigns them to the department chiefs.']);
                $this->db->table('auth_groups')
                    ->where('group', 'superstaff')
                    ->update(['description' => 'Combined Chief - Information Communication Technology and Chief - Management Information System permissions.']);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Renaming the department role groups failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        $this->db->transBegin();

        try {
            foreach (self::ROLE_RENAMES as $legacyGroup => $role) {
                $this->renameMemberships($role['group'], $legacyGroup);
                $this->renameGroupDefinition(
                    $role['group'],
                    $legacyGroup,
                    $role['legacyTitle'],
                    $role['legacyDescription']
                );
            }

            if ($this->db->tableExists('auth_groups')) {
                $this->db->table('auth_groups')
                    ->where('group', 'triads')
                    ->update(['description' => 'Supervises incoming ICT requests and assigns them to MIT or MIS chairpersons.']);
                $this->db->table('auth_groups')
                    ->where('group', 'superstaff')
                    ->update(['description' => 'Combined MIT and MIS chairperson permissions for departmental oversight.']);
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Reverting the department role group names failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function renameMemberships(string $from, string $to): void
    {
        if (! $this->db->tableExists('auth_groups_users')) {
            return;
        }

        $table = $this->db->table('auth_groups_users');
        $memberships = $table->where('group', $from)->get()->getResultArray();

        foreach ($memberships as $membership) {
            $alreadyAssigned = $table
                ->where('user_id', $membership['user_id'])
                ->where('group', $to)
                ->countAllResults();

            $table->where('user_id', $membership['user_id'])
                ->where('group', $from);

            if ($alreadyAssigned > 0) {
                $table->delete();
            } else {
                $table->update(['group' => $to]);
            }
        }
    }

    private function renameGroupDefinition(
        string $from,
        string $to,
        string $title,
        string $description
    ): void {
        if (! $this->db->tableExists('auth_groups')) {
            return;
        }

        $table = $this->db->table('auth_groups');
        $existing = $table->where('group', $to)->get()->getRowArray();

        if ($existing === null) {
            $table->insert([
                'group' => $to,
                'title' => $title,
                'description' => $description,
            ]);
        } else {
            $table->where('group', $to)->update([
                'title' => $title,
                'description' => $description,
            ]);
        }

        $table->where('group', $from)->delete();
    }
}
