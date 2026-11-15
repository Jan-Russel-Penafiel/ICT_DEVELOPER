<?php

declare(strict_types=1);

namespace App\Models;

/**
 * TaskNoteModel
 * Manages notes and comments on tasks
 */
final class TaskNoteModel extends BaseIctModel
{
    protected $table = 'task_notes';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'request_id',
        'author_user_id',
        'note_type',
        'note',
        'is_edited',
    ];

    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';

    /**
     * Get all notes for a request
     */
    public function getNotesForRequest(int $requestId): array
    {
        return $this->select('task_notes.*, u.username as author_username')
            ->join('users u', 'u.id = task_notes.author_user_id')
            ->where('task_notes.request_id', $requestId)
            ->orderBy('task_notes.created_at', 'ASC')
            ->findAll();
    }

    /**
     * Add a general note
     */
    public function addGeneralNote(int $requestId, int $authorUserId, string $note): int|false
    {
        return $this->insert([
            'request_id' => $requestId,
            'author_user_id' => $authorUserId,
            'note_type' => 'general',
            'note' => $note,
        ]);
    }

    /**
     * Check if note can be edited (within 15 minutes)
     */
    public function canEditNote(int $noteId, int $userId): bool
    {
        $note = $this->find($noteId);

        if ($note === null) {
            return false;
        }

        // Check if user is the author
        if ((int) $note['author_user_id'] !== $userId) {
            return false;
        }

        // Check if within 15 minutes
        $createdAt = strtotime($note['created_at']);
        $now = time();
        $fifteenMinutes = 15 * 60;

        return ($now - $createdAt) <= $fifteenMinutes;
    }

    /**
     * Edit a note
     */
    public function editNote(int $noteId, string $newNote): bool
    {
        return $this->update($noteId, [
            'note' => $newNote,
            'is_edited' => 1,
        ]);
    }

    /**
     * Get notes grouped by type
     */
    public function getNotesGroupedByType(int $requestId): array
    {
        $notes = $this->getNotesForRequest($requestId);

        $grouped = [
            'assignment' => [],
            'status_update' => [],
            'general' => [],
        ];

        foreach ($notes as $note) {
            $type = $note['note_type'];
            if (isset($grouped[$type])) {
                $grouped[$type][] = $note;
            }
        }

        return $grouped;
    }

    /**
     * Count notes for a request
     */
    public function countNotesForRequest(int $requestId): int
    {
        return $this->where('request_id', $requestId)->countAllResults();
    }
}
