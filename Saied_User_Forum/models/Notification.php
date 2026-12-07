<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

final class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM notifications WHERE user_id = :notification_user AND read_at IS NULL)
                + (SELECT COUNT(*) FROM user_warnings WHERE user_id = :warning_user AND read_at IS NULL)'
        );
        $stmt->execute(['notification_user' => $userId, 'warning_user' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function forUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.id, n.type, n.message, n.read_at, n.created_at, n.actor_id,
                    n.post_id, n.comment_id, p.title AS post_title, \'notification\' AS source
             FROM notifications n
             LEFT JOIN posts p ON p.id = n.post_id
             WHERE n.user_id = :notification_user
             UNION ALL
             SELECT w.id, \'warning\' AS type, w.reason AS message, w.read_at, w.created_at,
                    w.admin_id AS actor_id, NULL AS post_id, NULL AS comment_id,
                    NULL AS post_title, \'warning\' AS source
             FROM user_warnings w
             WHERE w.user_id = :warning_user
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('notification_user', $userId, PDO::PARAM_INT);
        $stmt->bindValue('warning_user', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(
        int $userId,
        ?int $actorId,
        string $type,
        string $message,
        ?int $postId = null,
        ?int $commentId = null,
        ?string $eventKey = null
    ): void {
        if ($userId < 1 || ($actorId !== null && $actorId === $userId)) {
            return;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (user_id, actor_id, type, event_key, post_id, comment_id, message)
             VALUES (:user_id, :actor_id, :type, :event_key, :post_id, :comment_id, :message)
             ON DUPLICATE KEY UPDATE event_key = VALUES(event_key)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'actor_id' => $actorId,
            'type' => $type,
            'event_key' => $eventKey,
            'post_id' => $postId,
            'comment_id' => $commentId,
            'message' => mb_substr($message, 0, 255),
        ]);
    }

    public function createReaction(string $targetType, int $targetId, int $actorId, string $reaction): void
    {
        if (!in_array($targetType, ['post', 'comment'], true) || $targetId < 1) {
            return;
        }
        $stmt = $targetType === 'post'
            ? $this->db->prepare('SELECT user_id FROM posts WHERE id = :id')
            : $this->db->prepare('SELECT user_id, post_id FROM comments WHERE id = :id');
        $stmt->execute(['id' => $targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            return;
        }
        $postId = $targetType === 'post' ? $targetId : (int) $target['post_id'];
        $this->create(
            (int) $target['user_id'],
            $actorId,
            'reaction',
            'Someone reacted to your ' . $targetType . ' with ' . $reaction . '.',
            $postId,
            $targetType === 'comment' ? $targetId : null,
            'reaction:' . $targetType . ':' . $targetId . ':' . $actorId
        );
    }

    public function markRead(int $userId, int $id, string $source): bool
    {
        if ($id < 1) {
            return false;
        }
        if ($source === 'warning') {
            $stmt = $this->db->prepare(
                'UPDATE user_warnings SET read_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND user_id = :user_id AND read_at IS NULL'
            );
        } elseif ($source === 'notification') {
            $stmt = $this->db->prepare(
                'UPDATE notifications SET read_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND user_id = :user_id AND read_at IS NULL'
            );
        } else {
            return false;
        }
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllRead(int $userId): void
    {
        $notification = $this->db->prepare(
            'UPDATE notifications SET read_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND read_at IS NULL'
        );
        $notification->execute(['user_id' => $userId]);
        $warning = $this->db->prepare(
            'UPDATE user_warnings SET read_at = CURRENT_TIMESTAMP
             WHERE user_id = :user_id AND read_at IS NULL'
        );
        $warning->execute(['user_id' => $userId]);
    }
}
