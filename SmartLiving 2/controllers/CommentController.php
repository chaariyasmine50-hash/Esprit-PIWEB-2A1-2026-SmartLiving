<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CommentModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * CommentController - comments of a forum post (Post 1 --- * Comment).
 * Rules: 2 to 1000 characters; the author or an admin can delete a comment.
 */
class CommentController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    /** @return CommentModel[] oldest first */
    public function getByPost(int $postId): array
    {
        $stmt = $this->db->prepare('SELECT c.*, u.first_name, u.last_name FROM comment c JOIN users u ON u.id = c.user_id WHERE c.post_id = :p ORDER BY c.created_at, c.id');
        $stmt->execute(['p' => $postId]);
        return array_map(fn(array $r) => CommentModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?CommentModel
    {
        $stmt = $this->db->prepare('SELECT * FROM comment WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CommentModel::fromArray($row) : null;
    }

    public function add(int $postId, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $content = trim((string) ($post['content'] ?? ''));
        if (mb_strlen($content) < 2 || mb_strlen($content) > 1000) {
            return ["The comment must contain 2 to 1000 characters."];
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM post WHERE id = :id');
        $stmt->execute(['id' => $postId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return ["This post does not exist anymore."];
        }
        $this->db->prepare('INSERT INTO comment (content, post_id, user_id) VALUES (:c, :p, :u)')->execute(['c' => $content, 'p' => $postId, 'u' => $userId]);
        return [];
    }

    public function delete(int $id, int $userId, bool $isAdmin, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $c = $this->findById($id);
        if (!$c || (!$isAdmin && $c->getUserId() !== $userId)) {
            return ["You can only delete your own comments."];
        }
        $this->db->prepare('DELETE FROM comment WHERE id = :id')->execute(['id' => $id]);
        return [];
    }
}
