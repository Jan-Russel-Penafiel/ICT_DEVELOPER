<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

final class ActivityLogModel extends Model
{
    protected $table = 'activity_logs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'user_id',
        'action',
        'module',
        'record_id',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = '';
    protected $deletedField = '';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    public function getAllWithUsers(int $limit = 100, int $offset = 0): array
    {
        return $this->getFiltered([], $limit, $offset);
    }

    public function getByUserGroups(array $groups, int $limit = 100, int $offset = 0): array
    {
        return $groups === [] ? [] : $this->getFiltered(['groups' => $groups], $limit, $offset);
    }

    public function getByModule(string $module, int $limit = 100, int $offset = 0): array
    {
        return $this->getFiltered(['module' => $module], $limit, $offset);
    }

    public function getByUser(int $userId, int $limit = 100, int $offset = 0): array
    {
        return $this->getFiltered(['user_id' => $userId], $limit, $offset);
    }

    public function getFiltered(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        return $this->selectActor($this->filteredQuery($filters)->select('activity_logs.*'))
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    public function countFiltered(array $filters = []): int
    {
        return $this->filteredQuery($filters)->countAllResults();
    }

    public function getActiveUsers(): array
    {
        $builder = $this->db->table('users actor')
            ->select('actor.id')
            ->whereIn('actor.id', $this->db->table($this->table)->select('user_id'))
            ->orderBy('actor.username', 'ASC');

        return $this->selectActor($builder)->get()->getResultArray();
    }

    private function selectActor(BaseBuilder $builder): BaseBuilder
    {
        $roles = $this->db->table('auth_groups_users membership')
            ->select('GROUP_CONCAT(DISTINCT membership.' . $this->db->escapeIdentifiers('group') . ')', false)
            ->where('membership.user_id = actor.id', null, false);
        $email = $this->emailIdentities()
            ->selectMin('email_identity.secret')
            ->where('email_identity.user_id = actor.id', null, false);

        return $builder->select("actor.username, COALESCE(NULLIF(actor.full_name, ''), actor.username) AS full_name")
            ->selectSubquery($email, 'email')
            ->selectSubquery($roles, 'roles');
    }

    private function emailIdentities(): BaseBuilder
    {
        return $this->db->table('auth_identities email_identity')->where('email_identity.type', 'email_password');
    }

    private function filteredQuery(array $filters): BaseBuilder
    {
        $builder = $this->db->table($this->table)
            ->join('users actor', 'actor.id = activity_logs.user_id', 'left');

        foreach (['module', 'action', 'user_id'] as $field) {
            if (isset($filters[$field])) {
                $builder->where('activity_logs.' . $field, $filters[$field]);
            }
        }

        if (! empty($filters['groups'])) {
            $members = $this->db->table('auth_groups_users')
                ->select('user_id')
                ->whereIn('group', $filters['groups']);
            $builder->whereIn('activity_logs.user_id', $members);
        }

        if (! empty($filters['date_from'])) {
            $builder->where('activity_logs.created_at >=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $builder->where('activity_logs.created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $term = mb_substr(trim($filters['search']), 0, 100);
            $emailMatches = $this->emailIdentities()->select('email_identity.user_id')->like('email_identity.secret', $term);
            $roleMatches = $this->db->table('auth_groups_users')->select('user_id')->like('group', $term);

            $builder->groupStart()
                ->like('activity_logs.description', $term)
                ->orLike('actor.username', $term)
                ->orLike('actor.full_name', $term)
                ->orWhereIn('activity_logs.user_id', $emailMatches)
                ->orWhereIn('activity_logs.user_id', $roleMatches)
                ->groupEnd();
        }

        return $builder;
    }
}
