<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

/**
 * Smart Living's single user model. The existing users.id and password_hash are
 * deliberately retained so forum posts, comments and logins keep working.
 */
final class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function identityTaken(string $email, string $username, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE (email = :email OR username = :username) AND id <> :id LIMIT 1');
        $stmt->execute(['email' => $email, 'username' => $username, 'id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    public function publicProfile(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.name, u.username, u.role, u.points, u.created_at,
                    u.biography, u.profile_image_path, u.cover_image_path,
                    (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id AND p.status = \'published\') AS post_count,
                    (SELECT COUNT(*) FROM comments c WHERE c.user_id = u.id AND c.status = \'published\') AS comment_count
             FROM users u WHERE u.id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function createAccount(array $data, string $passwordHash, string $role = 'user', string $status = 'active', int $points = 0): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, first_name, last_name, name, email, password_hash, role, status, points)
             VALUES (:username, :first_name, :last_name, :name, :email, :password_hash, :role, :status, :points)'
        );
        $stmt->execute([
            'username' => trim((string) $data['username']),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'name' => trim((string) $data['first_name']) . ' ' . trim((string) $data['last_name']),
            'email' => trim((string) $data['email']),
            'password_hash' => $passwordHash,
            'role' => $role,
            'status' => $status,
            'points' => $points,
        ]);
        $id = (int) $this->db->lastInsertId();
        (new Achievement())->awardRegistration($id);
        return $id;
    }

    public function updateIdentity(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, first_name = :first_name, last_name = :last_name,
             name = :name, email = :email WHERE id = :id'
        );
        $stmt->execute([
            'username' => trim((string) $data['username']),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'name' => trim((string) $data['first_name']) . ' ' . trim((string) $data['last_name']),
            'email' => trim((string) $data['email']),
            'id' => $id,
        ]);
    }

    public function updateSelfProfile(
        int $id,
        array $data,
        string $biography,
        string $language,
        string $theme,
        ?string $profileImagePath,
        ?string $coverImagePath
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, first_name = :first_name, last_name = :last_name,
             name = :name, email = :email, biography = :biography,
             preferred_language = :preferred_language, theme_preference = :theme_preference,
             profile_image_path = COALESCE(:profile_image_path, profile_image_path),
             cover_image_path = COALESCE(:cover_image_path, cover_image_path)
             WHERE id = :id'
        );
        $stmt->execute([
            'username' => trim((string) $data['username']),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'name' => trim((string) $data['first_name']) . ' ' . trim((string) $data['last_name']),
            'email' => trim((string) $data['email']),
            'biography' => $biography,
            'preferred_language' => $language,
            'theme_preference' => $theme,
            'profile_image_path' => $profileImagePath,
            'cover_image_path' => $coverImagePath,
            'id' => $id,
        ]);
    }

    public function setLanguagePreference(int $id, string $language): void
    {
        $stmt = $this->db->prepare('UPDATE users SET preferred_language = :language WHERE id = :id');
        $stmt->execute(['language' => $language, 'id' => $id]);
    }

    public function setThemePreference(int $id, string $theme): void
    {
        $stmt = $this->db->prepare('UPDATE users SET theme_preference = :theme WHERE id = :id');
        $stmt->execute(['theme' => $theme, 'id' => $id]);
    }

    public function updateManaged(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET username = :username, first_name = :first_name, last_name = :last_name,
             name = :name, email = :email, role = :role, status = :status, points = :points WHERE id = :id'
        );
        $stmt->execute([
            'username' => trim((string) $data['username']),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'name' => trim((string) $data['first_name']) . ' ' . trim((string) $data['last_name']),
            'email' => trim((string) $data['email']),
            'role' => (string) $data['role'],
            'status' => (string) $data['status'],
            'points' => (int) $data['points'],
            'id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $plainPassword): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => password_hash($plainPassword, PASSWORD_DEFAULT), 'id' => $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE users SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    public function recordLogin(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function isBanned(int $id): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM users WHERE id = :id AND
              (status = \'blocked\' OR (banned_at IS NOT NULL
              AND (banned_until IS NULL OR banned_until > CURRENT_TIMESTAMP)))'
        );
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function dashboardStats(): array
    {
        return $this->db->query(
            'SELECT COUNT(*) AS total_users,
                COALESCE(SUM(last_login_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)), 0) AS active_users,
                COALESCE(SUM(status = \'active\' AND (banned_at IS NULL OR
                    (banned_until IS NOT NULL AND banned_until <= CURRENT_TIMESTAMP))), 0) AS active_accounts,
                COALESCE(SUM(status = \'blocked\'), 0) AS blocked_users,
                COALESCE(SUM(role = \'admin\'), 0) AS total_admins,
                COALESCE(SUM(role = \'user\'), 0) AS total_regular_users,
                COALESCE(SUM(banned_at IS NOT NULL
                    AND (banned_until IS NULL OR banned_until > CURRENT_TIMESTAMP)), 0) AS banned_users
             FROM users'
        )->fetch();
    }

    public function latestRegistrations(int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, username, role, status, points, created_at
             FROM users ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function allForAdmin(string $search = '', string $role = '', string $status = ''): array
    {
        $sql = 'SELECT u.id, u.name, u.username, u.first_name, u.last_name, u.email,
                       u.role, u.status, u.points, u.created_at, u.last_login_at,
                       u.banned_at, u.banned_until, u.ban_reason,
                       (SELECT COUNT(*) FROM user_warnings w WHERE w.user_id = u.id) AS warning_count
                FROM users u';
        $params = [];
        $conditions = [];
        if ($search !== '') {
            $conditions[] = '(u.name LIKE :name OR u.username LIKE :username OR u.email LIKE :email
                OR u.first_name LIKE :first_name OR u.last_name LIKE :last_name)';
            $term = '%' . $search . '%';
            $params['name'] = $term;
            $params['username'] = $term;
            $params['email'] = $term;
            $params['first_name'] = $term;
            $params['last_name'] = $term;
        }
        if (in_array($role, ['user', 'admin'], true)) {
            $conditions[] = 'u.role = :role';
            $params['role'] = $role;
        }
        if (in_array($status, ['active', 'blocked'], true)) {
            $conditions[] = 'u.status = :status';
            $params['status'] = $status;
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY u.created_at DESC, u.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function ban(int $userId, int $adminId, ?int $days, string $reason): void
    {
        $bannedUntil = $days === null ? null : (new \DateTimeImmutable('now'))->modify('+' . $days . ' days')->format('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'UPDATE users SET banned_at = CURRENT_TIMESTAMP, banned_until = :banned_until,
             ban_reason = :reason, banned_by = :admin_id WHERE id = :id AND role <> \'admin\''
        );
        $stmt->execute(['banned_until' => $bannedUntil, 'reason' => $reason, 'admin_id' => $adminId, 'id' => $userId]);
    }

    public function unban(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET banned_at = NULL, banned_until = NULL, ban_reason = NULL, banned_by = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    public function createWarning(int $userId, int $adminId, string $reason): void
    {
        $stmt = $this->db->prepare('INSERT INTO user_warnings (user_id, admin_id, reason) VALUES (:user_id, :admin_id, :reason)');
        $stmt->execute(['user_id' => $userId, 'admin_id' => $adminId, 'reason' => $reason]);
    }

    public function warningHistory(int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT w.*, u.name AS user_name, u.email AS user_email, a.name AS admin_name
             FROM user_warnings w JOIN users u ON u.id = w.user_id
             LEFT JOIN users a ON a.id = w.admin_id ORDER BY w.created_at DESC LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function warningsForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT w.*, a.name AS admin_name FROM user_warnings w
             LEFT JOIN users a ON a.id = w.admin_id WHERE w.user_id = :user_id ORDER BY w.created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function unreadWarningCount(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM user_warnings WHERE user_id = :user_id AND read_at IS NULL');
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markWarningsRead(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE user_warnings SET read_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND read_at IS NULL');
        $stmt->execute(['user_id' => $userId]);
    }
}
