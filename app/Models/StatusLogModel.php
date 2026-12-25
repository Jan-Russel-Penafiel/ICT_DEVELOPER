<?php

declare(strict_types=1);

namespace App\Models;

final class StatusLogModel extends BaseIctModel
{
    protected $table = 'status_logs';
    protected $useTimestamps = false;
    protected $allowedFields = ['entity_type', 'entity_id', 'from_status', 'to_status', 'user_id', 'created_at'];

    public function record(string $entityType, int $entityId, string $toStatus, ?string $fromStatus = null, ?int $userId = null): bool
    {
        return (bool) $this->insert([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'user_id' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function forEntity(string $entityType, int $entityId): array
    {
        return $this->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('created_at', 'ASC')
            ->findAll();
    }

    public function latestForEntity(string $entityType, int $entityId): ?array
    {
        return $this->select('id, to_status, user_id')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function idPrintAuthors(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $latest = $this->db->table('status_logs')->selectMax('id')
            ->where('entity_type', 'id_request')->whereIn('entity_id', $ids)
            ->whereIn('to_status', ['verified', 'printed'])->groupBy('entity_id');
        $groups = $this->db->prefixTable('auth_groups_users');
        $rows = $this->select('entity_id, to_status, status_logs.created_at, actor.full_name, actor.username')
            ->select('(SELECT GROUP_CONCAT(agu.`group`) FROM ' . $groups . ' agu WHERE agu.user_id = actor.id) roles', false)
            ->join('users actor', 'actor.id = status_logs.user_id')
            ->whereIn('status_logs.id', $latest)->findAll();

        return array_column($rows, null, 'entity_id');
    }
}
