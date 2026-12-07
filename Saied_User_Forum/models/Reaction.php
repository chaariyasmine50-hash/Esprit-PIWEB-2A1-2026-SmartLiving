<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;
use RuntimeException;

final class Reaction
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function toggle(string $targetType, int $targetId, int $userId, string $reaction): array
    {
        if (!in_array($targetType, ['post', 'comment'], true) || !in_array($reaction, ['like', 'dislike'], true) || $targetId < 1) {
            throw new \InvalidArgumentException('Invalid reaction.');
        }

        $reactionTable = $targetType === 'post' ? 'post_reactions' : 'comment_reactions';
        $targetColumn = $targetType === 'post' ? 'post_id' : 'comment_id';
        $this->db->beginTransaction();
        try {
            if ($targetType === 'post') {
                $target = $this->db->prepare('SELECT id FROM posts WHERE id = :id AND status = \'published\' FOR UPDATE');
            } else {
                $target = $this->db->prepare(
                    'SELECT c.id FROM comments c JOIN posts p ON p.id = c.post_id
                     WHERE c.id = :id AND c.status = \'published\' AND p.status = \'published\' FOR UPDATE'
                );
            }
            $target->execute(['id' => $targetId]);
            if (!$target->fetchColumn()) {
                throw new RuntimeException('This content is no longer available.');
            }

            $currentStmt = $this->db->prepare(
                "SELECT reaction FROM {$reactionTable} WHERE {$targetColumn} = :target_id AND user_id = :user_id FOR UPDATE"
            );
            $currentStmt->execute(['target_id' => $targetId, 'user_id' => $userId]);
            $current = $currentStmt->fetchColumn();

            if ($current === $reaction) {
                $delete = $this->db->prepare(
                    "DELETE FROM {$reactionTable} WHERE {$targetColumn} = :target_id AND user_id = :user_id"
                );
                $delete->execute(['target_id' => $targetId, 'user_id' => $userId]);
                $current = null;
            } elseif ($current !== false) {
                $update = $this->db->prepare(
                    "UPDATE {$reactionTable} SET reaction = :reaction WHERE {$targetColumn} = :target_id AND user_id = :user_id"
                );
                $update->execute(['reaction' => $reaction, 'target_id' => $targetId, 'user_id' => $userId]);
                $current = $reaction;
            } else {
                $insert = $this->db->prepare(
                    "INSERT INTO {$reactionTable} ({$targetColumn}, user_id, reaction) VALUES (:target_id, :user_id, :reaction)"
                );
                $insert->execute(['target_id' => $targetId, 'user_id' => $userId, 'reaction' => $reaction]);
                $current = $reaction;
            }

            $counts = $this->db->prepare(
                "SELECT
                    SUM(reaction = 'like') AS likes,
                    SUM(reaction = 'dislike') AS dislikes
                 FROM {$reactionTable} WHERE {$targetColumn} = :target_id"
            );
            $counts->execute(['target_id' => $targetId]);
            $totals = $counts->fetch();
            $this->db->commit();
            return [
                'likes' => (int) ($totals['likes'] ?? 0),
                'dislikes' => (int) ($totals['dislikes'] ?? 0),
                'reaction' => $current,
            ];
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
