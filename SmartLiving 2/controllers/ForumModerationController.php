<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ForumWarningModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * ForumModerationController - moderation of the community forum (back office).
 *
 * Rules:
 *  - a warning needs a reason of 5 to 1000 characters; the citizen sees it in the forum
 *    ("My warnings") until he marks it as read;
 *  - a ban is temporary (1, 7, 30 or 90 days) or permanent, always with a reason (5 to 1000 characters);
 *  - only citizens (role "user") can be warned or banned, never an administrator;
 *  - a banned citizen can still read the forum (and use the other modules), but cannot publish,
 *    comment or react until the ban ends or an administrator unbans him.
 */
class ForumModerationController
{
    private PDO $db;
    private AuthController $auth;

    public const BAN_DURATIONS = ['1' => '1 day', '7' => '7 days', '30' => '30 days', '90' => '90 days', 'permanent' => 'Permanent'];

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // BAN state (used by posts, comments and reactions)
    // ==============================================================

    /** The active forum ban of a user, or null: ['until' => ?string, 'reason' => string, 'since' => string] */
    public static function activeBan(PDO $db, int $userId): ?array
    {
        $stmt = $db->prepare(
            'SELECT forum_banned_at, forum_banned_until, forum_ban_reason FROM users
             WHERE id = :id AND forum_banned_at IS NOT NULL
               AND (forum_banned_until IS NULL OR forum_banned_until > NOW())'
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ? ['since' => (string) $row['forum_banned_at'], 'until' => $row['forum_banned_until'], 'reason' => (string) $row['forum_ban_reason']] : null;
    }

    public function getBan(int $userId): ?array
    {
        return self::activeBan($this->db, $userId);
    }

    // ==============================================================
    // MEMBERS (back office list)
    // ==============================================================

    /** Citizens with their forum activity, warnings and ban state */
    public function getMembers(string $q = ''): array
    {
        $sql = "SELECT u.id, u.username, u.first_name, u.last_name, u.email, u.status, u.created_at,
                    u.forum_banned_at, u.forum_banned_until, u.forum_ban_reason,
                    (u.forum_banned_at IS NOT NULL AND (u.forum_banned_until IS NULL OR u.forum_banned_until > NOW())) AS is_banned,
                    (SELECT COUNT(*) FROM post p WHERE p.user_id = u.id) AS post_count,
                    (SELECT COUNT(*) FROM comment c WHERE c.user_id = u.id) AS comment_count,
                    (SELECT COUNT(*) FROM forum_warning w WHERE w.user_id = u.id) AS warning_count
                FROM users u WHERE u.role = 'user'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (u.username LIKE :q1 OR u.email LIKE :q2 OR CONCAT(u.first_name, " ", u.last_name) LIKE :q3)';
            $params = ['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY is_banned DESC, u.first_name, u.last_name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Citizen targeted by a moderation action (never an administrator) */
    private function findCitizen(int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT id, first_name, last_name FROM users WHERE id = :id AND role = 'user'");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch() ?: null;
    }

    private static function validReason(string $reason): bool
    {
        return mb_strlen($reason) >= 5 && mb_strlen($reason) <= 1000;
    }

    // ==============================================================
    // WARNINGS
    // ==============================================================

    public function warn(int $userId, int $adminId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $reason = trim((string) ($post['reason'] ?? ''));
        if (!$this->findCitizen($userId)) {
            return ["Only citizens can be warned or banned."];
        }
        if (!self::validReason($reason)) {
            return ["The reason must contain 5 to 1000 characters."];
        }
        $this->db->prepare('INSERT INTO forum_warning (user_id, admin_id, reason) VALUES (:u, :a, :r)')
            ->execute(['u' => $userId, 'a' => $adminId, 'r' => $reason]);
        return [];
    }

    /** @return ForumWarningModel[] all warnings (history for the back office) */
    public function getWarningHistory(int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT w.*, u.first_name AS user_first_name, u.last_name AS user_last_name,
                    a.first_name AS admin_first_name, a.last_name AS admin_last_name
             FROM forum_warning w JOIN users u ON u.id = w.user_id LEFT JOIN users a ON a.id = w.admin_id
             ORDER BY w.created_at DESC, w.id DESC LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(fn(array $r) => ForumWarningModel::fromArray($r), $stmt->fetchAll());
    }

    /** @return ForumWarningModel[] warnings of one citizen */
    public function getWarningsForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT w.*, a.first_name AS admin_first_name, a.last_name AS admin_last_name
             FROM forum_warning w LEFT JOIN users a ON a.id = w.admin_id
             WHERE w.user_id = :u ORDER BY w.created_at DESC, w.id DESC'
        );
        $stmt->execute(['u' => $userId]);
        return array_map(fn(array $r) => ForumWarningModel::fromArray($r), $stmt->fetchAll());
    }

    public function countUnreadWarnings(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM forum_warning WHERE user_id = :u AND read_at IS NULL');
        $stmt->execute(['u' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /** Marks one warning (id > 0) or all the warnings of the user as read */
    public function markWarningsRead(int $userId, int $warningId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($warningId > 0) {
            $stmt = $this->db->prepare('UPDATE forum_warning SET read_at = NOW() WHERE id = :id AND user_id = :u AND read_at IS NULL');
            $stmt->execute(['id' => $warningId, 'u' => $userId]);
        } else {
            $stmt = $this->db->prepare('UPDATE forum_warning SET read_at = NOW() WHERE user_id = :u AND read_at IS NULL');
            $stmt->execute(['u' => $userId]);
        }
        return [];
    }

    // ==============================================================
    // BANS
    // ==============================================================

    public function ban(int $userId, int $adminId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $reason   = trim((string) ($post['reason'] ?? ''));
        $duration = (string) ($post['duration'] ?? '');
        if (!$this->findCitizen($userId)) {
            return ["Only citizens can be warned or banned."];
        }
        if (!isset(self::BAN_DURATIONS[$duration])) {
            return ["Choose a valid ban duration."];
        }
        if (!self::validReason($reason)) {
            return ["The reason must contain 5 to 1000 characters."];
        }
        $until = $duration === 'permanent' ? null : date('Y-m-d H:i:s', strtotime('+' . (int) $duration . ' days'));
        $this->db->prepare(
            'UPDATE users SET forum_banned_at = NOW(), forum_banned_until = :until, forum_ban_reason = :reason, forum_banned_by = :admin
             WHERE id = :id'
        )->execute(['until' => $until, 'reason' => $reason, 'admin' => $adminId, 'id' => $userId]);
        // the citizen is told why in his warnings
        $text = ($until === null ? 'Permanent forum ban' : 'Forum ban until ' . date('d M Y H:i', strtotime($until))) . ': ' . $reason;
        $this->db->prepare('INSERT INTO forum_warning (user_id, admin_id, reason) VALUES (:u, :a, :r)')
            ->execute(['u' => $userId, 'a' => $adminId, 'r' => mb_substr($text, 0, 1000)]);
        return [];
    }

    public function unban(int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!$this->findCitizen($userId)) {
            return ["Only citizens can be warned or banned."];
        }
        $this->db->prepare(
            'UPDATE users SET forum_banned_at = NULL, forum_banned_until = NULL, forum_ban_reason = NULL, forum_banned_by = NULL WHERE id = :id'
        )->execute(['id' => $userId]);
        return [];
    }
}
