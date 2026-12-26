<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CommentModel.php';
require_once __DIR__ . '/../services/ForumImage.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ForumModerationController.php';

/**
 * CommentController - comments of the forum posts.
 *
 * Rules:
 *  - 2 to 1000 characters, one optional image (JPG / PNG / WEBP, 5 MB max);
 *  - only on a published post, and not when the citizen is banned from the forum;
 *  - the author (or an admin) can edit it (text and image) or delete it;
 *  - an admin can hide / publish it; a hidden comment is only shown to admins (and its author).
 */
class CommentController
{
    private PDO $db;
    private AuthController $auth;

    public const STATUSES = ['published' => 'Published', 'hidden' => 'Hidden'];

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    private function select(): string
    {
        return "SELECT c.*, u.first_name, u.last_name, p.title AS post_title,
                (SELECT COUNT(*) FROM comment_reaction r WHERE r.comment_id = c.id AND r.reaction = 'like') AS like_count,
                (SELECT COUNT(*) FROM comment_reaction r WHERE r.comment_id = c.id AND r.reaction = 'dislike') AS dislike_count,
                (SELECT r.reaction FROM comment_reaction r WHERE r.comment_id = c.id AND r.user_id = :viewer) AS user_reaction
            FROM comment c JOIN users u ON u.id = c.user_id JOIN post p ON p.id = c.post_id";
    }

    /**
     * Comments of a post. Visitors see the published ones; the author also sees his hidden ones; admins see all.
     * @return CommentModel[]
     */
    public function getByPost(int $postId, int $viewerId = 0, bool $isAdmin = false): array
    {
        $sql = $this->select() . ' WHERE c.post_id = :post';
        $params = ['viewer' => $viewerId, 'post' => $postId];
        if (!$isAdmin) {
            $sql .= " AND (c.status = 'published' OR c.user_id = :me)";
            $params['me'] = $viewerId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY c.created_at ASC, c.id ASC');
        $stmt->execute($params);
        return array_map(fn(array $r) => CommentModel::fromArray($r), $stmt->fetchAll());
    }

    /** @return CommentModel[] all comments (back office) */
    public function search(string $q = '', string $status = ''): array
    {
        $where = [];
        $params = ['viewer' => 0];
        if ($q !== '') {
            $where[] = '(c.content LIKE :q1 OR p.title LIKE :q2 OR CONCAT(u.first_name, " ", u.last_name) LIKE :q3)';
            $params += ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        if (isset(self::STATUSES[$status])) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }
        $stmt = $this->db->prepare($this->select() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.created_at DESC, c.id DESC');
        $stmt->execute($params);
        return array_map(fn(array $r) => CommentModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?CommentModel
    {
        $stmt = $this->db->prepare($this->select() . ' WHERE c.id = :id');
        $stmt->execute(['viewer' => 0, 'id' => $id]);
        $row = $stmt->fetch();
        return $row ? CommentModel::fromArray($row) : null;
    }

    private function validateContent(array $post): ?string
    {
        $content = trim((string) ($post['content'] ?? ''));
        if (mb_strlen($content) < 2 || mb_strlen($content) > 1000) {
            return "The comment must contain 2 to 1000 characters.";
        }
        return null;
    }

    private function banError(int $userId): ?string
    {
        $ban = ForumModerationController::activeBan($this->db, $userId);
        if (!$ban) {
            return null;
        }
        return $ban['until'] === null
            ? "You are banned from the forum. You cannot publish, comment or react."
            : "You are banned from the forum until " . date('d M Y H:i', strtotime((string) $ban['until'])) . ".";
    }

    /** @param bool $isAdmin admins can comment a hidden post and choose the status */
    public function add(int $postId, int $userId, array $post, ?array $file, bool $isAdmin = false): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!$isAdmin && ($ban = $this->banError($userId))) {
            return [$ban];
        }
        if ($error = $this->validateContent($post)) {
            return [$error];
        }
        $stmt = $this->db->prepare('SELECT status FROM post WHERE id = :id');
        $stmt->execute(['id' => $postId]);
        $postStatus = $stmt->fetchColumn();
        if ($postStatus === false || (!$isAdmin && $postStatus !== 'published')) {
            return ["This post does not exist."];
        }
        $status = $isAdmin && isset(self::STATUSES[(string) ($post['status'] ?? '')]) ? (string) $post['status'] : 'published';
        try {
            $image = ForumImage::store($file);
        } catch (RuntimeException $e) {
            return [$e->getMessage()];
        }
        $this->db->prepare('INSERT INTO comment (content, image_path, status, post_id, user_id) VALUES (:c, :img, :s, :p, :u)')->execute([
            'c' => trim((string) $post['content']), 'img' => $image, 's' => $status, 'p' => $postId, 'u' => $userId,
        ]);
        return [];
    }

    /** The author or an admin edits a comment (image: keep, replace or remove) */
    public function update(int $id, int $userId, bool $isAdmin, array $post, ?array $file): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $c = $this->findById($id);
        if (!$c || (!$isAdmin && $c->getUserId() !== $userId)) {
            return ["You can only edit your own comments."];
        }
        if (!$isAdmin && ($ban = $this->banError($userId))) {
            return [$ban];
        }
        if ($error = $this->validateContent($post)) {
            return [$error];
        }
        $oldImage = $c->getImagePath();
        $image = $oldImage;
        try {
            $new = ForumImage::store($file);
        } catch (RuntimeException $e) {
            return [$e->getMessage()];
        }
        if ($new !== null) {
            $image = $new;
        } elseif (($post['remove_image'] ?? '') === '1') {
            $image = null;
        }
        $status = $isAdmin && isset(self::STATUSES[(string) ($post['status'] ?? '')]) ? (string) $post['status'] : $c->getStatus();
        $this->db->prepare('UPDATE comment SET content = :c, image_path = :img, status = :s, updated_at = NOW() WHERE id = :id')->execute([
            'c' => trim((string) $post['content']), 'img' => $image, 's' => $status, 'id' => $id,
        ]);
        if ($oldImage !== $image) {
            ForumImage::discard($oldImage);
        }
        return [];
    }

    /** The author of the comment or an admin can delete it */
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
        ForumImage::discard($c->getImagePath());
        return [];
    }

    /** Administrator: hide or publish a comment */
    public function setStatus(int $id, string $status, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!isset(self::STATUSES[$status])) {
            return ["Invalid status."];
        }
        if (!$this->findById($id)) {
            return ["This comment does not exist."];
        }
        $this->db->prepare('UPDATE comment SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
        return [];
    }
}
