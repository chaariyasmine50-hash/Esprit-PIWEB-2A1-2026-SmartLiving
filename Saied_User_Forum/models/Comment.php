<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

final class Comment
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function forPost(int $postId, ?int $userId = null): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, u.name AS author_name, u.profile_image_path AS author_profile_image,
                    (SELECT COUNT(*) FROM comment_reactions r WHERE r.comment_id = c.id AND r.reaction = \'like\') AS like_count,
                    (SELECT COUNT(*) FROM comment_reactions r WHERE r.comment_id = c.id AND r.reaction = \'dislike\') AS dislike_count,
                    (SELECT r.reaction FROM comment_reactions r WHERE r.comment_id = c.id AND r.user_id = :viewer_id) AS user_reaction
             FROM comments c JOIN users u ON u.id = c.user_id
             WHERE c.post_id = :post_id AND c.status = \'published\'
             ORDER BY c.created_at ASC'
        );
        $stmt->execute(['post_id' => $postId, 'viewer_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT c.*, u.name AS author_name, p.title AS post_title
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN posts p ON p.id = c.post_id
             ORDER BY c.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, u.name AS author_name, p.title AS post_title
             FROM comments c
             JOIN users u ON u.id = c.user_id
             JOIN posts p ON p.id = c.post_id
             WHERE c.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(
        int $postId,
        int $userId,
        string $content,
        string $status = 'published',
        ?string $imagePath = null,
        ?int $parentId = null
    ): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO comments (post_id, user_id, content, status, image_path, parent_id)
             VALUES (:post_id, :user_id, :content, :status, :image_path, :parent_id)'
        );
        $stmt->execute([
            'post_id' => $postId,
            'user_id' => $userId,
            'content' => $content,
            'status' => $status,
            'image_path' => $imagePath,
            'parent_id' => $parentId,
        ]);
        $id = (int) $this->db->lastInsertId();
        (new Achievement())->refreshForUser($userId);
        return $id;
    }

    public function update(int $id, string $content, ?string $imagePath = null, bool $replaceImage = false): bool
    {
        $sql = 'UPDATE comments SET content = :content';
        $params = ['content' => $content, 'id' => $id];
        if ($replaceImage) {
            $sql .= ', image_path = :image_path';
            $params['image_path'] = $imagePath;
        }
        $sql .= ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        return $this->db->prepare($sql)->execute($params);
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE comments SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM comments WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
