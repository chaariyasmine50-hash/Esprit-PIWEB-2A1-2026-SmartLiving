<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CampaignModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * CampaignController - solidarity campaigns (admin CRUD + lists).
 *
 * Rules:
 *  - goal between 1 and 1 000 000; the end date of a new campaign must be in the future;
 *  - the goal cannot be set below what was already collected;
 *  - a campaign that already received donations cannot be deleted: close it instead.
 */
class CampaignController
{
    private PDO $db;
    private AuthController $auth;

    public const TYPES = ['money' => 'Money', 'food' => 'Food', 'clothes' => 'Clothes', 'books' => 'Books', 'other' => 'Other items'];
    public const STATUSES = ['active' => 'Active', 'closed' => 'Closed'];

    private const SELECT = 'SELECT c.*, COALESCE(SUM(d.amount), 0) AS collected_amount, COUNT(d.id) AS donation_count
        FROM campaign c LEFT JOIN donation d ON d.campaign_id = c.id';

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    public function findById(int $id): ?CampaignModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE c.id = :id GROUP BY c.id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? CampaignModel::fromArray($row) : null;
    }

    /** @return CampaignModel[]  $openOnly = active and not ended */
    public function search(string $q = '', string $type = '', bool $openOnly = false): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.title LIKE :q1 OR c.description LIKE :q2)';
            $params += ['q1' => "%$q%", 'q2' => "%$q%"];
        }
        if (isset(self::TYPES[$type])) {
            $where[] = 'c.type = :type';
            $params['type'] = $type;
        }
        if ($openOnly) {
            $where[] = "c.status = 'active' AND c.end_date >= CURDATE()";
        }
        $stmt = $this->db->prepare(self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY c.id ORDER BY c.status, c.end_date');
        $stmt->execute($params);
        return array_map(fn(array $r) => CampaignModel::fromArray($r), $stmt->fetchAll());
    }

    public function getStats(): array
    {
        $row = $this->db->query("SELECT
            (SELECT COUNT(*) FROM campaign WHERE status = 'active' AND end_date >= CURDATE()) open_count,
            (SELECT COUNT(*) FROM donation) donations,
            (SELECT COALESCE(SUM(d.amount), 0) FROM donation d JOIN campaign c ON c.id = d.campaign_id WHERE c.type = 'money') money,
            (SELECT COUNT(DISTINCT user_id) FROM donation) donors")->fetch();
        return ['open' => (int) $row['open_count'], 'donations' => (int) $row['donations'], 'money' => (float) $row['money'], 'donors' => (int) $row['donors']];
    }

    public function validate(array $post, ?CampaignModel $existing = null): array
    {
        $errors = [];
        $title = trim((string) ($post['title'] ?? ''));
        $desc  = trim((string) ($post['description'] ?? ''));
        $goal  = trim((string) ($post['goal_amount'] ?? ''));
        $end   = trim((string) ($post['end_date'] ?? ''));

        if (mb_strlen($title) < 5 || mb_strlen($title) > 150) {
            $errors[] = "The title must contain 5 to 150 characters.";
        }
        if (mb_strlen($desc) < 15 || mb_strlen($desc) > 2000) {
            $errors[] = "The description must contain 15 to 2000 characters.";
        }
        if (!isset(self::TYPES[(string) ($post['type'] ?? '')])) {
            $errors[] = "Please choose a type.";
        }
        if (!is_numeric($goal) || (float) $goal < 1 || (float) $goal > 1000000) {
            $errors[] = "The goal must be a number between 1 and 1 000 000.";
        } elseif ($existing && (float) $goal < $existing->getCollectedAmount()) {
            $errors[] = "The goal cannot be lower than what was already collected (" . $existing->format($existing->getCollectedAmount()) . ").";
        }
        $d = DateTime::createFromFormat('Y-m-d', $end);
        if (!$d || $d->format('Y-m-d') !== $end) {
            $errors[] = "Please give a valid end date.";
        } elseif (!$existing && $end < date('Y-m-d')) {
            $errors[] = "The end date must be today or later.";
        }
        if ($existing && !isset(self::STATUSES[(string) ($post['status'] ?? '')])) {
            $errors[] = "Please choose a valid status.";
        }
        if ($existing && $existing->getDonationCount() > 0 && ($post['type'] ?? '') !== $existing->getType()) {
            $errors[] = "The type cannot change once the campaign received donations.";
        }
        return $errors;
    }

    public function save(array $post, ?CampaignModel $existing = null): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $errors = $this->validate($post, $existing);
        if ($errors) {
            return $errors;
        }
        $params = [
            'title' => trim((string) $post['title']), 'desc' => trim((string) $post['description']),
            'type' => (string) $post['type'], 'goal' => round((float) $post['goal_amount'], 2), 'end' => (string) $post['end_date'],
        ];
        if ($existing) {
            $params['status'] = (string) $post['status'];
            $params['id'] = $existing->getId();
            $this->db->prepare('UPDATE campaign SET title = :title, description = :desc, type = :type, goal_amount = :goal, end_date = :end, status = :status WHERE id = :id')->execute($params);
        } else {
            $this->db->prepare('INSERT INTO campaign (title, description, type, goal_amount, end_date) VALUES (:title, :desc, :type, :goal, :end)')->execute($params);
        }
        return [];
    }

    public function delete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $c = $this->findById($id);
        if (!$c) {
            return ["Campaign not found."];
        }
        if ($c->getDonationCount() > 0) {
            return ["This campaign already received donations: close it instead of deleting it."];
        }
        $this->db->prepare('DELETE FROM campaign WHERE id = :id')->execute(['id' => $id]);
        return [];
    }
}
