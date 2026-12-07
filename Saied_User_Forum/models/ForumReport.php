<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

final class ForumReport
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function create(int $reporterId, string $targetType, int $targetId, string $reason, string $details): bool
    {
        $targetColumn = $targetType === 'comment' ? 'comment_id' : 'post_id';
        $existing = $this->db->prepare(
            'SELECT id FROM forum_reports
             WHERE reporter_id = :reporter_id AND ' . $targetColumn . ' = :target_id AND status = \'open\'
             LIMIT 1'
        );
        $existing->execute(['reporter_id' => $reporterId, 'target_id' => $targetId]);
        if ($existing->fetchColumn()) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO forum_reports (reporter_id, post_id, comment_id, reason, details)
             VALUES (:reporter_id, :post_id, :comment_id, :reason, :details)'
        );
        $stmt->execute([
            'reporter_id' => $reporterId,
            'post_id' => $targetType === 'post' ? $targetId : null,
            'comment_id' => $targetType === 'comment' ? $targetId : null,
            'reason' => $reason,
            'details' => $details !== '' ? $details : null,
        ]);
        return true;
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT r.*, reporter.name AS reporter_name, reviewer.name AS reviewer_name,
                    p.title AS post_title, c.content AS comment_content,
                    COALESCE(r.post_id, c.post_id) AS discussion_id
             FROM forum_reports r
             JOIN users reporter ON reporter.id = r.reporter_id
             LEFT JOIN users reviewer ON reviewer.id = r.reviewed_by
             LEFT JOIN posts p ON p.id = r.post_id
             LEFT JOIN comments c ON c.id = r.comment_id
             ORDER BY FIELD(r.status, \'open\', \'reviewed\', \'resolved\', \'dismissed\'), r.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function review(int $id, string $status, int $reviewerId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE forum_reports
             SET status = :status, reviewed_by = :reviewer_id,
                 reviewed_at = IF(:timestamp_status = \'open\', NULL, CURRENT_TIMESTAMP)
             WHERE id = :id'
        );
        return $stmt->execute([
            'status' => $status,
            'timestamp_status' => $status,
            'reviewer_id' => $reviewerId,
            'id' => $id,
        ]);
    }
}
