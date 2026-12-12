<?php

declare(strict_types=1);

namespace App\Models;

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

    /**
     * Get all activity logs with user information
     */
    public function getAllWithUsers(int $limit = 100, int $offset = 0): array
    {
        return $this->select('activity_logs.*, users.username, COALESCE(NULLIF(users.full_name, \'\'), users.username) AS full_name, auth_identities.secret as email, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->groupBy('activity_logs.id')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Get activity logs for specific user groups
     */
    public function getByUserGroups(array $groups, int $limit = 100, int $offset = 0): array
    {
        return $this->select('activity_logs.*, users.username, COALESCE(NULLIF(users.full_name, \'\'), users.username) AS full_name, auth_identities.secret as email, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->whereIn('auth_groups_users.group', $groups)
            ->groupBy('activity_logs.id')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Get activity logs by module
     */
    public function getByModule(string $module, int $limit = 100, int $offset = 0): array
    {
        return $this->select('activity_logs.*, users.username, COALESCE(NULLIF(users.full_name, \'\'), users.username) AS full_name, auth_identities.secret as email, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->where('activity_logs.module', $module)
            ->groupBy('activity_logs.id')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Get activity logs by user
     */
    public function getByUser(int $userId, int $limit = 100, int $offset = 0): array
    {
        return $this->select('activity_logs.*, users.username, COALESCE(NULLIF(users.full_name, \'\'), users.username) AS full_name, auth_identities.secret as email, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left')
            ->where('activity_logs.user_id', $userId)
            ->groupBy('activity_logs.id')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Get activity logs with filters
     */
    public function getFiltered(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $builder = $this->select('activity_logs.*, users.username, COALESCE(NULLIF(users.full_name, \'\'), users.username) AS full_name, auth_identities.secret as email, GROUP_CONCAT(DISTINCT auth_groups_users.group SEPARATOR \',\') AS roles')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left');

        if (!empty($filters['module'])) {
            $builder->where('activity_logs.module', $filters['module']);
        }

        if (!empty($filters['action'])) {
            $builder->where('activity_logs.action', $filters['action']);
        }

        if (!empty($filters['user_id'])) {
            $builder->where('activity_logs.user_id', $filters['user_id']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('activity_logs.created_at >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('activity_logs.created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['search'])) {
            $searchTerm = mb_substr(trim((string) $filters['search']), 0, 100);
            $builder->groupStart()
                ->like('activity_logs.description', $searchTerm)
                ->orLike('auth_identities.secret', $searchTerm)
                ->orLike('users.username', $searchTerm)
                ->orLike('users.full_name', $searchTerm)
                ->orLike('auth_groups_users.group', $searchTerm)
                ->groupEnd();
        }

        return $builder->groupBy('activity_logs.id')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->orderBy('activity_logs.id', 'DESC')
            ->limit($limit, $offset)
            ->findAll();
    }

    /**
     * Count filtered logs
     */
    public function countFiltered(array $filters = []): int
    {
        $builder = $this->builder()
            ->select('COUNT(DISTINCT activity_logs.id) AS total', false)
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->join('auth_identities', 'auth_identities.user_id = users.id AND auth_identities.type = "email_password"', 'left')
            ->join('auth_groups_users', 'auth_groups_users.user_id = users.id', 'left');

        if (!empty($filters['module'])) {
            $builder->where('activity_logs.module', $filters['module']);
        }

        if (!empty($filters['action'])) {
            $builder->where('activity_logs.action', $filters['action']);
        }

        if (!empty($filters['user_id'])) {
            $builder->where('activity_logs.user_id', $filters['user_id']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('activity_logs.created_at >=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('activity_logs.created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        if (!empty($filters['search'])) {
            $searchTerm = mb_substr(trim((string) $filters['search']), 0, 100);
            $builder->groupStart()
                ->like('activity_logs.description', $searchTerm)
                ->orLike('auth_identities.secret', $searchTerm)
                ->orLike('users.username', $searchTerm)
                ->orLike('users.full_name', $searchTerm)
                ->orLike('auth_groups_users.group', $searchTerm)
                ->groupEnd();
        }

        return (int) ($builder->get()->getRow()->total ?? 0);
    }
}
