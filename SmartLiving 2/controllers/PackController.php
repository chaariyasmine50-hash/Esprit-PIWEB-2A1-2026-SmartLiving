<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/PackModel.php';
require_once __DIR__ . '/AuthController.php';

class PackController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // READ
    // ==============================================================

    /**
     * All packs ordered by level, with their number of rewards and their goal
     * (goal = points of the most expensive reward of the pack).
     * @return PackModel[]
     */
    public function getAll(string $keyword = ''): array
    {
        $sql = 'SELECT p.*, COUNT(r.id) AS reward_count, COALESCE(MAX(r.required_points), 0) AS goal
                FROM pack p LEFT JOIN reward r ON r.pack_id = p.id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE p.name LIKE :kw';
            $params['kw'] = '%' . $keyword . '%';
        }
        $sql .= ' GROUP BY p.id ORDER BY p.level ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => PackModel::fromArray($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?PackModel
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, COUNT(r.id) AS reward_count, COALESCE(MAX(r.required_points), 0) AS goal
             FROM pack p LEFT JOIN reward r ON r.pack_id = p.id
             WHERE p.id = :id GROUP BY p.id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? PackModel::fromArray($row) : null;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM pack')->fetchColumn();
    }

    // ==============================================================
    // BUSINESS: the citizen's journey through the packs
    // ==============================================================

    /**
     * For every pack: is it unlocked, completed, and how far is the user?
     * Rule: the first pack is always open; the next one opens when the user
     * reaches the goal of the previous pack.
     */
    public function getJourney(int $userPoints): array
    {
        $journey  = [];
        $previous = 0;      // goal of the previous pack
        $unlocked = true;   // first pack is always unlocked

        foreach ($this->getAll() as $pack) {
            $goal  = max($pack->getGoal(), $previous);
            $range = max($goal - $previous, 1);
            $done  = $pack->getRewardCount() > 0 && $userPoints >= $goal;

            $journey[] = [
                'pack'      => $pack,
                'unlocked'  => $unlocked,
                'completed' => $unlocked && $done,
                'start'     => $previous,
                'goal'      => $goal,
                'percent'   => (int) max(0, min(100, round(($userPoints - $previous) * 100 / $range))),
            ];

            $unlocked = $unlocked && $done;
            $previous = $goal;
        }
        return $journey;
    }

    /**
     * Journey step of one pack (null if the pack does not exist)
     */
    public function getStep(int $packId, int $userPoints): ?array
    {
        $journey = $this->getJourney($userPoints);
        foreach ($journey as $i => $step) {
            if ($step['pack']->getId() === $packId) {
                $step['next'] = $journey[$i + 1]['pack'] ?? null;
                return $step;
            }
        }
        return null;
    }

    /**
     * Leaderboard: the citizens with the most green points
     */
    public function leaderboard(int $limit = 3): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, first_name, last_name, points FROM users
             WHERE role = 'user' AND status = 'active'
             ORDER BY points DESC, created_at ASC LIMIT :lim"
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ==============================================================
    // VALIDATION
    // ==============================================================

    private function validate(array $post, int $excludeId = 0): array
    {
        $errors = [];
        $name        = trim((string) ($post['name'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $level       = trim((string) ($post['level'] ?? ''));
        $color       = trim((string) ($post['color'] ?? ''));

        if ($name === '' || $level === '') {
            $errors[] = "Name and level are required.";
        }
        if ($name !== '' && (mb_strlen($name) < 3 || mb_strlen($name) > 100)) {
            $errors[] = "The name must be 3 to 100 characters.";
        }
        if (mb_strlen($description) > 500) {
            $errors[] = "The description must be at most 500 characters.";
        }
        if ($level !== '' && !preg_match('/^[1-9][0-9]?$/', $level)) {
            $errors[] = "The level must be a whole number between 1 and 99.";
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $errors[] = "Invalid color.";
        }

        if (empty($errors)) {
            $stmt = $this->db->prepare('SELECT id FROM pack WHERE name = :name AND id <> :id LIMIT 1');
            $stmt->execute(['name' => $name, 'id' => $excludeId]);
            if ($stmt->fetch()) {
                $errors[] = "A pack with this name already exists.";
            }
            $stmt = $this->db->prepare('SELECT id FROM pack WHERE level = :level AND id <> :id LIMIT 1');
            $stmt->execute(['level' => (int) $level, 'id' => $excludeId]);
            if ($stmt->fetch()) {
                $errors[] = "Another pack already uses level " . (int) $level . ".";
            }
        }
        return $errors;
    }

    // ==============================================================
    // CREATE / UPDATE / DELETE (admin)
    // ==============================================================

    public function create(array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $errors = $this->validate($post);
        if (!empty($errors)) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO pack (name, description, level, color) VALUES (:name, :description, :level, :color)'
        );
        $stmt->execute([
            'name'        => trim($post['name']),
            'description' => trim((string) ($post['description'] ?? '')),
            'level'       => (int) $post['level'],
            'color'       => strtoupper(trim($post['color'])),
        ]);
        return [];
    }

    public function update(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!$this->findById($id)) {
            return ["Pack not found."];
        }
        $errors = $this->validate($post, $id);
        if (!empty($errors)) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE pack SET name = :name, description = :description, level = :level, color = :color WHERE id = :id'
        );
        $stmt->execute([
            'name'        => trim($post['name']),
            'description' => trim((string) ($post['description'] ?? '')),
            'level'       => (int) $post['level'],
            'color'       => strtoupper(trim($post['color'])),
            'id'          => $id,
        ]);
        return [];
    }

    /**
     * Deleting a pack also deletes its rewards (composition, ON DELETE CASCADE)
     */
    public function delete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $stmt = $this->db->prepare('DELETE FROM pack WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() ? [] : ["Pack not found."];
    }
}
