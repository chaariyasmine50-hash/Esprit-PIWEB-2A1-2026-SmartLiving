<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/RewardModel.php';
require_once __DIR__ . '/AuthController.php';

class RewardController
{
    private PDO $db;
    private AuthController $auth;

    public const ICONS = ['gift', 'leaf', 'star', 'tag', 'heart', 'calendar', 'home'];

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // READ
    // ==============================================================

    /**
     * @return RewardModel[]
     */
    public function search(string $keyword = '', int $packId = 0): array
    {
        $sql = 'SELECT r.*, p.name AS pack_name FROM reward r JOIN pack p ON p.id = r.pack_id WHERE 1 = 1';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' AND (r.name LIKE :kw1 OR r.description LIKE :kw2)';
            $params['kw1'] = '%' . $keyword . '%';
            $params['kw2'] = '%' . $keyword . '%';
        }
        if ($packId > 0) {
            $sql .= ' AND r.pack_id = :pack';
            $params['pack'] = $packId;
        }
        $sql .= ' ORDER BY p.level ASC, r.required_points ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => RewardModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * @return RewardModel[]
     */
    public function getByPack(int $packId): array
    {
        return $this->search('', $packId);
    }

    public function findById(int $id): ?RewardModel
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, p.name AS pack_name FROM reward r JOIN pack p ON p.id = r.pack_id WHERE r.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? RewardModel::fromArray($row) : null;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM reward')->fetchColumn();
    }

    // ==============================================================
    // VALIDATION
    // ==============================================================

    private function validate(array $post, int $excludeId = 0): array
    {
        $errors = [];
        $name        = trim((string) ($post['name'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $points      = trim((string) ($post['required_points'] ?? ''));
        $icon        = (string) ($post['icon'] ?? '');
        $packId      = (int) ($post['pack_id'] ?? 0);

        if ($name === '' || $points === '' || $packId === 0) {
            $errors[] = "Name, required points and pack are required.";
        }
        if ($name !== '' && (mb_strlen($name) < 3 || mb_strlen($name) > 150)) {
            $errors[] = "The name must be 3 to 150 characters.";
        }
        if (mb_strlen($description) > 500) {
            $errors[] = "The description must be at most 500 characters.";
        }
        if ($points !== '' && !preg_match('/^[1-9][0-9]{0,5}$/', $points)) {
            $errors[] = "Required points must be a whole number between 1 and 999999.";
        }
        if (!in_array($icon, self::ICONS, true)) {
            $errors[] = "Invalid icon.";
        }

        if ($packId > 0) {
            $stmt = $this->db->prepare('SELECT id FROM pack WHERE id = :id');
            $stmt->execute(['id' => $packId]);
            if (!$stmt->fetch()) {
                $errors[] = "The selected pack does not exist.";
            }
        }

        // Business rule: two rewards of the same pack cannot have the same level of points
        if (empty($errors)) {
            $stmt = $this->db->prepare(
                'SELECT id FROM reward WHERE pack_id = :pack AND required_points = :points AND id <> :id LIMIT 1'
            );
            $stmt->execute(['pack' => $packId, 'points' => (int) $points, 'id' => $excludeId]);
            if ($stmt->fetch()) {
                $errors[] = "This pack already has a reward at " . (int) $points . " points.";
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
            'INSERT INTO reward (name, description, required_points, icon, pack_id)
             VALUES (:name, :description, :points, :icon, :pack)'
        );
        $stmt->execute([
            'name'        => trim($post['name']),
            'description' => trim((string) ($post['description'] ?? '')),
            'points'      => (int) $post['required_points'],
            'icon'        => $post['icon'],
            'pack'        => (int) $post['pack_id'],
        ]);
        return [];
    }

    public function update(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if (!$this->findById($id)) {
            return ["Reward not found."];
        }
        $errors = $this->validate($post, $id);
        if (!empty($errors)) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE reward SET name = :name, description = :description, required_points = :points,
                    icon = :icon, pack_id = :pack WHERE id = :id'
        );
        $stmt->execute([
            'name'        => trim($post['name']),
            'description' => trim((string) ($post['description'] ?? '')),
            'points'      => (int) $post['required_points'],
            'icon'        => $post['icon'],
            'pack'        => (int) $post['pack_id'],
            'id'          => $id,
        ]);
        return [];
    }

    public function delete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $stmt = $this->db->prepare('DELETE FROM reward WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() ? [] : ["Reward not found."];
    }
}
