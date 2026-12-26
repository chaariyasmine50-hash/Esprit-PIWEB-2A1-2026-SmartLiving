<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PostModel.php';
require_once __DIR__ . '/../services/ForumImage.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ForumModerationController.php';

/**
 * PostController - forum posts (front office and back office).
 *
 * Rules:
 *  - visitors can read the published posts; publishing, commenting and reacting need an account;
 *  - anti-spam: a citizen can publish at most MAX_PER_DAY posts in 24 hours;
 *  - a citizen banned from the forum cannot publish;
 *  - the author (or an admin) can edit or delete a post; deleting it also deletes its comments and images;
 *  - a hidden post is only visible to the administrators (and to its author, with a notice);
 *  - every new post of a citizen gives POST_POINTS green points (Green Rewards);
 *  - one optional image (JPG / PNG / WEBP, 5 MB max) per post, that can be replaced or removed.
 */
class PostController
{
    private PDO $db;
    private AuthController $auth;

    public const MAX_PER_DAY = 5;
    public const POST_POINTS = 2;
    public const TOPICS = ['ideas' => 'Ideas', 'environment' => 'Environment', 'events' => 'Events', 'questions' => 'Questions', 'other' => 'Other'];
    public const SORTS = ['newest' => 'Newest', 'oldest' => 'Oldest', 'popular' => 'Most active', 'liked' => 'Most liked'];
    public const STATUSES = ['published' => 'Published', 'hidden' => 'Hidden'];

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    /** SELECT with author, counters and the reaction of the viewer (bound as :viewer) */
    private function select(): string
    {
        return "SELECT p.*, u.first_name, u.last_name,
                (SELECT COUNT(*) FROM comment c WHERE c.post_id = p.id AND c.status = 'published') AS comment_count,
                (SELECT COUNT(*) FROM post_reaction r WHERE r.post_id = p.id AND r.reaction = 'like') AS like_count,
                (SELECT COUNT(*) FROM post_reaction r WHERE r.post_id = p.id AND r.reaction = 'dislike') AS dislike_count,
                (SELECT r.reaction FROM post_reaction r WHERE r.post_id = p.id AND r.user_id = :viewer) AS user_reaction
            FROM post p JOIN users u ON u.id = p.user_id";
    }

    public function findById(int $id, int $viewerId = 0): ?PostModel
    {
        $stmt = $this->db->prepare($this->select() . ' WHERE p.id = :id');
        $stmt->execute(['viewer' => $viewerId, 'id' => $id]);
        $row = $stmt->fetch();
        return $row ? PostModel::fromArray($row) : null;
    }

    /**
     * @param bool $withHidden true in the back office (all posts), false in the front office
     * @return PostModel[]
     */
    public function search(string $q = '', string $topic = '', int $authorId = 0, string $sort = 'newest', bool $withHidden = false, int $viewerId = 0, string $status = ''): array
    {
        $where = [];
        $params = ['viewer' => $viewerId];
        if (!$withHidden) {
            $where[] = "p.status = 'published'";
        } elseif (isset(self::STATUSES[$status])) {
            $where[] = 'p.status = :status';
            $params['status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(p.title LIKE :q1 OR p.content LIKE :q2 OR CONCAT(u.first_name, " ", u.last_name) LIKE :q3)';
            $params += ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        if (isset(self::TOPICS[$topic])) {
            $where[] = 'p.topic = :topic';
            $params['topic'] = $topic;
        }
        if ($authorId > 0) {
            $where[] = 'p.user_id = :author';
            $params['author'] = $authorId;
        }
        $order = [
            'oldest'  => 'p.created_at ASC, p.id ASC',
            'popular' => 'comment_count DESC, p.created_at DESC',
            'liked'   => 'like_count DESC, p.created_at DESC',
        ][$sort] ?? 'p.created_at DESC, p.id DESC';
        $stmt = $this->db->prepare($this->select() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $order);
        $stmt->execute($params);
        return array_map(fn(array $r) => PostModel::fromArray($r), $stmt->fetchAll());
    }

    /** Community statistics shown at the top of the forum */
    public function getStats(): array
    {
        $row = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM post WHERE status = 'published') AS posts,
                    (SELECT COUNT(*) FROM comment c JOIN post p ON p.id = c.post_id WHERE c.status = 'published' AND p.status = 'published') AS comments,
                    (SELECT COUNT(*) FROM post p WHERE p.status = 'published' AND (p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                        OR EXISTS (SELECT 1 FROM comment c WHERE c.post_id = p.id AND c.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)))) AS active,
                    (SELECT COUNT(*) FROM users WHERE role = 'user') AS members,
                    (SELECT COUNT(*) FROM post WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS week"
        )->fetch();
        return array_map('intval', $row);
    }

    /** Statistics of the back office dashboard */
    public function getAdminStats(): array
    {
        $row = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM post) AS posts,
                    (SELECT COUNT(*) FROM post WHERE status = 'hidden') AS hidden_posts,
                    (SELECT COUNT(*) FROM comment) AS comments,
                    (SELECT COUNT(*) FROM comment WHERE status = 'hidden') AS hidden_comments,
                    (SELECT COUNT(*) FROM post_reaction) + (SELECT COUNT(*) FROM comment_reaction) AS reactions,
                    (SELECT COUNT(*) FROM post_reaction WHERE reaction = 'like') + (SELECT COUNT(*) FROM comment_reaction WHERE reaction = 'like') AS likes,
                    (SELECT COUNT(*) FROM post_reaction WHERE reaction = 'dislike') + (SELECT COUNT(*) FROM comment_reaction WHERE reaction = 'dislike') AS dislikes,
                    (SELECT COUNT(DISTINCT a.user_id) FROM (
                        SELECT user_id FROM post WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        UNION ALL SELECT user_id FROM comment WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        UNION ALL SELECT user_id FROM post_reaction WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        UNION ALL SELECT user_id FROM comment_reaction WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) a) AS active_users,
                    (SELECT COUNT(*) FROM users WHERE role = 'user' AND forum_banned_at IS NOT NULL
                        AND (forum_banned_until IS NULL OR forum_banned_until > NOW())) AS banned_users,
                    (SELECT COUNT(*) FROM forum_warning) AS warnings,
                    (SELECT COUNT(*) FROM post WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS week"
        )->fetch();
        return array_map('intval', $row);
    }

    /** Public profile of an author (citizens and administrators) */
    public function getAuthor(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.first_name, u.last_name, u.role, u.points, u.created_at,
                    (SELECT COUNT(*) FROM post p WHERE p.user_id = u.id AND p.status = 'published') AS post_count,
                    (SELECT COUNT(*) FROM comment c WHERE c.user_id = u.id AND c.status = 'published') AS comment_count,
                    (SELECT COUNT(*) FROM post_reaction r JOIN post p ON p.id = r.post_id
                        WHERE p.user_id = u.id AND r.reaction = 'like') AS likes_received
             FROM users u WHERE u.id = :id"
        );
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    // ==============================================================
    // VALIDATION
    // ==============================================================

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

    // ==============================================================
    // CREATE / UPDATE / DELETE
    // ==============================================================

    /**
     * @param bool $isAdmin an administrator: no daily limit, no points, can choose the status
     * @return array{0: string[], 1: int}
     */
    public function create(array $post, ?array $file, int $userId, bool $isAdmin = false): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return [["Invalid security token. Please try again."], 0];
        }
        if (!$isAdmin && ($ban = $this->banError($userId))) {
            return [[$ban], 0];
        }
        $errors = $this->validate($post);
        if (!$isAdmin) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM post WHERE user_id = :u AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)');
            $stmt->execute(['u' => $userId]);
            if ((int) $stmt->fetchColumn() >= self::MAX_PER_DAY) {
                $errors[] = "You can publish at most " . self::MAX_PER_DAY . " posts per day. Please try again tomorrow.";
            }
        }
        $status = $isAdmin && isset(self::STATUSES[(string) ($post['status'] ?? '')]) ? (string) $post['status'] : 'published';
        if ($errors) {
            return [$errors, 0];
        }
        try {
            $image = ForumImage::store($file);
        } catch (RuntimeException $e) {
            return [[$e->getMessage()], 0];
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO post (title, content, topic, image_path, status, user_id) VALUES (:t, :c, :topic, :img, :status, :u)')->execute([
                't' => trim((string) $post['title']), 'c' => trim((string) $post['content']), 'topic' => (string) $post['topic'],
                'img' => $image, 'status' => $status, 'u' => $userId,
            ]);
            $id = (int) $this->db->lastInsertId();
            if (!$isAdmin) {
                $this->db->prepare('UPDATE users SET points = points + :p WHERE id = :u')->execute(['p' => self::POST_POINTS, 'u' => $userId]);
            }
            $this->db->commit();
            return [[], $id];
        } catch (Throwable $e) {
            $this->db->rollBack();
            ForumImage::discard($image);
            return [["The post could not be published."], 0];
        }
    }

    /** The author or an administrator edits a post (image: keep, replace or remove) */
    public function update(int $id, int $userId, bool $isAdmin, array $post, ?array $file): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p || (!$isAdmin && $p->getUserId() !== $userId)) {
            return ["You can only edit your own posts."];
        }
        if (!$isAdmin && ($ban = $this->banError($userId))) {
            return [$ban];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $oldImage = $p->getImagePath();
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
        $status = $isAdmin && isset(self::STATUSES[(string) ($post['status'] ?? '')]) ? (string) $post['status'] : $p->getStatus();

        $this->db->prepare(
            'UPDATE post SET title = :t, content = :c, topic = :topic, image_path = :img, status = :status, updated_at = NOW() WHERE id = :id'
        )->execute([
            't' => trim((string) $post['title']), 'c' => trim((string) $post['content']), 'topic' => (string) $post['topic'],
            'img' => $image, 'status' => $status, 'id' => $id,
        ]);
        if ($oldImage !== $image) {
            ForumImage::discard($oldImage);
        }
        return [];
    }

    /** The author or an admin deletes a post (its comments and reactions: ON DELETE CASCADE) */
    public function delete(int $id, int $userId, bool $isAdmin, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p || (!$isAdmin && $p->getUserId() !== $userId)) {
            return ["You can only delete your own posts."];
        }
        $stmt = $this->db->prepare('SELECT image_path FROM comment WHERE post_id = :id AND image_path IS NOT NULL');
        $stmt->execute(['id' => $id]);
        $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $this->db->prepare('DELETE FROM post WHERE id = :id')->execute(['id' => $id]);
        ForumImage::discard($p->getImagePath());
        foreach ($images as $img) {
            ForumImage::discard($img);
        }
        return [];
    }

    /** Administrator: hide or publish a post */
    public function setStatus(int $id, string $status, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!isset(self::STATUSES[$status])) {
            return ["Invalid status."];
        }
        if (!$this->findById($id)) {
            return ["This post does not exist."];
        }
        $this->db->prepare('UPDATE post SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
        return [];
    }

    // ==============================================================
    // REACTIONS (like / dislike) - posts and comments
    // ==============================================================

    /**
     * Same reaction again = removed; the other one = changed.
     * @return array{likes: int, dislikes: int, reaction: ?string}
     * @throws RuntimeException with a message for the user
     */
    public function react(string $type, int $targetId, int $userId, string $reaction): array
    {
        if (!in_array($type, ['post', 'comment'], true) || !in_array($reaction, ['like', 'dislike'], true) || $targetId < 1) {
            throw new RuntimeException('Invalid reaction.');
        }
        if ($ban = $this->banError($userId)) {
            throw new RuntimeException($ban);
        }
        $table  = $type === 'post' ? 'post_reaction' : 'comment_reaction';
        $column = $type === 'post' ? 'post_id' : 'comment_id';

        $this->db->beginTransaction();
        try {
            $check = $type === 'post'
                ? $this->db->prepare("SELECT id FROM post WHERE id = :id AND status = 'published' FOR UPDATE")
                : $this->db->prepare("SELECT c.id FROM comment c JOIN post p ON p.id = c.post_id
                                      WHERE c.id = :id AND c.status = 'published' AND p.status = 'published' FOR UPDATE");
            $check->execute(['id' => $targetId]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('This content is no longer available.');
            }
            $stmt = $this->db->prepare("SELECT reaction FROM $table WHERE $column = :t AND user_id = :u FOR UPDATE");
            $stmt->execute(['t' => $targetId, 'u' => $userId]);
            $current = $stmt->fetchColumn();

            if ($current === $reaction) {
                $this->db->prepare("DELETE FROM $table WHERE $column = :t AND user_id = :u")->execute(['t' => $targetId, 'u' => $userId]);
                $current = null;
            } elseif ($current !== false) {
                $this->db->prepare("UPDATE $table SET reaction = :r WHERE $column = :t AND user_id = :u")
                    ->execute(['r' => $reaction, 't' => $targetId, 'u' => $userId]);
                $current = $reaction;
            } else {
                $this->db->prepare("INSERT INTO $table ($column, user_id, reaction) VALUES (:t, :u, :r)")
                    ->execute(['t' => $targetId, 'u' => $userId, 'r' => $reaction]);
                $current = $reaction;
            }
            $count = $this->db->prepare("SELECT COALESCE(SUM(reaction = 'like'), 0) likes, COALESCE(SUM(reaction = 'dislike'), 0) dislikes FROM $table WHERE $column = :t");
            $count->execute(['t' => $targetId]);
            $totals = $count->fetch();
            $this->db->commit();
            return ['likes' => (int) $totals['likes'], 'dislikes' => (int) $totals['dislikes'], 'reaction' => $current];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e instanceof RuntimeException ? $e : new RuntimeException('Your reaction could not be saved.');
        }
    }

    /** Can this viewer see the image? (published content, its author, or an admin) */
    public function canSeeImage(string $name, int $viewerId, bool $isAdmin): bool
    {
        if ($isAdmin) {
            return true;
        }
        $stmt = $this->db->prepare(
            "SELECT 1 FROM post p WHERE p.image_path = :n1 AND (p.status = 'published' OR p.user_id = :v1)
             UNION SELECT 1 FROM comment c JOIN post p ON p.id = c.post_id
             WHERE c.image_path = :n2 AND ((c.status = 'published' AND p.status = 'published') OR c.user_id = :v2)"
        );
        $stmt->execute(['n1' => $name, 'v1' => $viewerId, 'n2' => $name, 'v2' => $viewerId]);
        return (bool) $stmt->fetchColumn();
    }
}
