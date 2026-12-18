<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PostModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * PostController - forum posts.
 *
 * Rules:
 *  - anti-spam: a citizen can publish at most MAX_PER_DAY posts in 24 hours;
 *  - only the author can edit his post; the author or an admin can delete it (its comments go with it);
 *  - every new post gives POST_POINTS green points to its author.
 */
class PostController
{
    private PDO $db;
    private AuthController $auth;

    public const MAX_PER_DAY = 5;
    public const POST_POINTS = 2;
    public const TOPICS = ['ideas' => 'Ideas', 'environment' => 'Environment', 'events' => 'Events', 'questions' => 'Questions', 'other' => 'Other'];

    private const SELECT = 'SELECT p.*, u.first_name, u.last_name,
            (SELECT COUNT(*) FROM comment c WHERE c.post_id = p.id) AS comment_count
        FROM post p JOIN users u ON u.id = p.user_id';

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    public function findById(int $id): ?PostModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? PostModel::fromArray($row) : null;
    }

    /** @return PostModel[] */
    public function search(string $q = '', string $topic = '', int $userId = 0): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.title LIKE :q1 OR p.content LIKE :q2)';
            $params += ['q1' => "%$q%", 'q2' => "%$q%"];
        }
        if (isset(self::TOPICS[$topic])) {
            $where[] = 'p.topic = :topic';
            $params['topic'] = $topic;
        }
        if ($userId > 0) {
            $where[] = 'p.user_id = :u';
            $params['u'] = $userId;
        }
        $stmt = $this->db->prepare(self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.created_at DESC');
        $stmt->execute($params);
        return array_map(fn(array $r) => PostModel::fromArray($r), $stmt->fetchAll());
    }

    public function getStats(): array
    {
        $row = $this->db->query("SELECT (SELECT COUNT(*) FROM post) posts, (SELECT COUNT(*) FROM comment) comments,
            (SELECT COUNT(*) FROM post WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) week")->fetch();
        return ['posts' => (int) $row['posts'], 'comments' => (int) $row['comments'], 'week' => (int) $row['week']];
    }

    public function validate(array $post): array
    {
        $errors = [];
        $title = trim((string) ($post['title'] ?? ''));
        $content = trim((string) ($post['content'] ?? ''));
        if (mb_strlen($title) < 5 || mb_strlen($title) > 150) {
            $errors[] = "The title must contain 5 to 150 characters.";
        }
        if (mb_strlen($content) < 10 || mb_strlen($content) > 5000) {
            $errors[] = "The message must contain 10 to 5000 characters.";
        }
        if (!isset(self::TOPICS[(string) ($post['topic'] ?? '')])) {
            $errors[] = "Please choose a topic.";
        }
        return $errors;
    }

    /** @return array{0: string[], 1: int} */
    public function create(array $post, int $userId): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return [["Invalid security token. Please try again."], 0];
        }
        $errors = $this->validate($post);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM post WHERE user_id = :u AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $stmt->execute(['u' => $userId]);
        if ((int) $stmt->fetchColumn() >= self::MAX_PER_DAY) {
            $errors[] = "You can publish at most " . self::MAX_PER_DAY . " posts per day. Please try again tomorrow.";
        }
        if ($errors) {
            return [$errors, 0];
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO post (title, content, topic, user_id) VALUES (:t, :c, :topic, :u)')->execute([
                't' => trim((string) $post['title']), 'c' => trim((string) $post['content']), 'topic' => (string) $post['topic'], 'u' => $userId,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->prepare('UPDATE users SET points = points + :p WHERE id = :u')->execute(['p' => self::POST_POINTS, 'u' => $userId]);
            $this->db->commit();
            return [[], $id];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return [["The post could not be published."], 0];
        }
    }

    public function update(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p || $p->getUserId() !== $userId) {
            return ["You can only edit your own posts."];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $this->db->prepare('UPDATE post SET title = :t, content = :c, topic = :topic, updated_at = NOW() WHERE id = :id')->execute([
            't' => trim((string) $post['title']), 'c' => trim((string) $post['content']), 'topic' => (string) $post['topic'], 'id' => $id,
        ]);
        return [];
    }

    /** The author or an admin can delete a post (its comments: ON DELETE CASCADE) */
    public function delete(int $id, int $userId, bool $isAdmin, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p || (!$isAdmin && $p->getUserId() !== $userId)) {
            return ["You can only delete your own posts."];
        }
        $this->db->prepare('DELETE FROM post WHERE id = :id')->execute(['id' => $id]);
        return [];
    }
}
