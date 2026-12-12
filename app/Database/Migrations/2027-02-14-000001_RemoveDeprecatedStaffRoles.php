<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;
use Throwable;

final class RemoveDeprecatedStaffRoles extends Migration
{
    private const REMOVED_GROUPS = [
        'registrar',
        'cashier',
        'admin',
        'superadmin',
        'superuser',
    ];

    private const GROUP_DEFINITIONS = [
        'registrar' => ['title' => 'Registrar', 'description' => 'Campus ID release work.'],
        'cashier' => ['title' => 'Cashier', 'description' => 'Campus replacement payments.'],
        'admin' => ['title' => 'Administrator', 'description' => 'System configuration and all queues.'],
        'superadmin' => ['title' => 'Super Administrator', 'description' => 'Complete system access with all permissions.'],
    ];

    public function up(): void
    {
        $this->db->transBegin();

        try {
            $groupUserTable = config('Auth')->tables['groups_users'];
            if ($this->db->tableExists($groupUserTable)) {
                $this->db->table($groupUserTable)
                    ->whereIn('group', self::REMOVED_GROUPS)
                    ->delete();
            }

            if ($this->db->tableExists('auth_groups')) {
                $this->db->table('auth_groups')
                    ->whereIn('group', self::REMOVED_GROUPS)
                    ->delete();
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Removing deprecated staff role memberships failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('auth_groups')) {
            return;
        }

        // Memberships stay removed; rollback must not reassign any users.
        foreach (self::GROUP_DEFINITIONS as $group => $definition) {
            $existing = $this->db->table('auth_groups')
                ->where('group', $group)
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('auth_groups')->insert([
                    'group' => $group,
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                ]);
            }
        }
    }
}