<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ComplaintModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * ComplaintController - business logic of the complaints (Complaint 1 --- 1..* Response).
 *
 * Rules:
 *  - a citizen can have at most MAX_ACTIVE complaints that are not closed;
 *  - creating a complaint ALSO creates its first response (automatic acknowledgement), in one transaction,
 *    so a complaint never exists without at least one response (multiplicity 1..*);
 *  - the citizen can edit / delete his complaint only while it is "open" and the municipality has not answered;
 *  - the status "resolved" (or "closed") needs a final response from the municipality;
 *  - the citizen rates the answer (1 to 5) once the complaint is resolved: this closes it.
 */
class ComplaintController
{
    private PDO $db;
    private AuthController $auth;

    public const MAX_ACTIVE = 5;

    public const CATEGORIES = [
        'roads'        => 'Roads & pavements',
        'lighting'     => 'Street lighting',
        'waste'        => 'Waste collection',
        'water'        => 'Water & sewage',
        'noise'        => 'Noise',
        'green_spaces' => 'Parks & green spaces',
        'transport'    => 'Public transport',
        'other'        => 'Other',
    ];

    public const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];

    public const STATUSES = [
        'open'        => 'Open',
        'in_progress' => 'In progress',
        'resolved'    => 'Resolved',
        'closed'      => 'Closed',
    ];

    private const SELECT = "SELECT c.*, u.first_name, u.last_name, u.email,
            (SELECT COUNT(*) FROM response r WHERE r.complaint_id = c.id) AS response_count,
            (SELECT COUNT(*) FROM response r WHERE r.complaint_id = c.id AND r.author_type = 'admin') AS admin_response_count,
            (SELECT MAX(r.created_at) FROM response r WHERE r.complaint_id = c.id) AS last_activity
        FROM complaint c
        JOIN users u ON u.id = c.user_id";

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // READ
    // ==============================================================

    public function findById(int $id): ?ComplaintModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE c.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ComplaintModel::fromArray($row) : null;
    }

    /**
     * Search with optional filters. $userId > 0 limits to the complaints of one citizen.
     * @return ComplaintModel[]
     */
    public function search(string $q = '', string $status = '', string $category = '', string $priority = '', int $userId = 0): array
    {
        $where  = [];
        $params = [];

        if ($userId > 0) {
            $where[] = 'c.user_id = :user';
            $params['user'] = $userId;
        }
        if ($q !== '') {
            // EMULATE_PREPARES is off: a named parameter cannot be used twice, so we use 4 names
            $where[] = '(c.subject LIKE :q1 OR c.reference LIKE :q2 OR c.location LIKE :q3 OR CONCAT(u.first_name, " ", u.last_name) LIKE :q4)';
            $like = '%' . $q . '%';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (isset(self::STATUSES[$status])) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }
        if (isset(self::CATEGORIES[$category])) {
            $where[] = 'c.category = :category';
            $params['category'] = $category;
        }
        if (isset(self::PRIORITIES[$priority])) {
            $where[] = 'c.priority = :priority';
            $params['priority'] = $priority;
        }

        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY FIELD(c.status, 'open', 'in_progress', 'resolved', 'closed'), FIELD(c.priority, 'high', 'medium', 'low'), c.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => ComplaintModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * Counters for the dashboards. $userId > 0 = only one citizen.
     */
    public function getStats(int $userId = 0): array
    {
        $sql = "SELECT
                SUM(status = 'open') AS open_count,
                SUM(status = 'in_progress') AS progress_count,
                SUM(status = 'resolved') AS resolved_count,
                SUM(status = 'closed') AS closed_count,
                AVG(satisfaction_rating) AS avg_rating,
                COUNT(satisfaction_rating) AS rating_count
            FROM complaint" . ($userId > 0 ? ' WHERE user_id = :user' : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute($userId > 0 ? ['user' => $userId] : []);
        $row = $stmt->fetch() ?: [];

        return [
            'open'         => (int) ($row['open_count'] ?? 0),
            'in_progress'  => (int) ($row['progress_count'] ?? 0),
            'resolved'     => (int) ($row['resolved_count'] ?? 0),
            'closed'       => (int) ($row['closed_count'] ?? 0),
            'avg_rating'   => $row['avg_rating'] !== null ? round((float) $row['avg_rating'], 1) : null,
            'rating_count' => (int) ($row['rating_count'] ?? 0),
        ];
    }

    public function countActiveForUser(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM complaint WHERE user_id = :user AND status <> 'closed'");
        $stmt->execute(['user' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    // VALIDATION (same rules as data-rules in the views)
    // ==============================================================

    public function validate(array $post): array
    {
        $errors  = [];
        $subject = trim((string) ($post['subject'] ?? ''));
        $desc    = trim((string) ($post['description'] ?? ''));
        $cat     = (string) ($post['category'] ?? '');
        $loc     = trim((string) ($post['location'] ?? ''));

        if (mb_strlen($subject) < 5 || mb_strlen($subject) > 150) {
            $errors[] = "The subject must contain 5 to 150 characters.";
        }
        if (mb_strlen($desc) < 20 || mb_strlen($desc) > 2000) {
            $errors[] = "The description must contain 20 to 2000 characters.";
        }
        if (!isset(self::CATEGORIES[$cat])) {
            $errors[] = "Please choose a valid category.";
        }
        if (mb_strlen($loc) > 150) {
            $errors[] = "The location must contain at most 150 characters.";
        }
        return $errors;
    }

    // ==============================================================
    // CITIZEN: create / edit / delete / rate
    // ==============================================================

    private function newReference(): string
    {
        return 'CP-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Creates the complaint AND its first response (automatic acknowledgement) in one transaction.
     * @return array{0: string[], 1: int} [errors, id of the new complaint]
     */
    public function create(array $post, int $userId): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return [["Invalid security token. Please try again."], 0];
        }
        $errors = $this->validate($post);
        if ($this->countActiveForUser($userId) >= self::MAX_ACTIVE) {
            $errors[] = "You already have " . self::MAX_ACTIVE . " complaints in progress. Wait until one is closed before filing a new one.";
        }
        if ($errors) {
            return [$errors, 0];
        }

        $reference = $this->newReference();
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO complaint (reference, subject, description, category, location, user_id)
                 VALUES (:reference, :subject, :description, :category, :location, :user)'
            );
            $location = trim((string) ($post['location'] ?? ''));
            $stmt->execute([
                'reference'   => $reference,
                'subject'     => trim((string) $post['subject']),
                'description' => trim((string) $post['description']),
                'category'    => (string) $post['category'],
                'location'    => $location !== '' ? $location : null,
                'user'        => $userId,
            ]);
            $id = (int) $this->db->lastInsertId();

            // multiplicity 1..* : the first response is created with the complaint
            $ack = $this->db->prepare(
                "INSERT INTO response (content, author_type, complaint_id) VALUES (:content, 'system', :complaint)"
            );
            $ack->execute([
                'content'   => "We have received your complaint $reference. Our team will review it within 48 hours.",
                'complaint' => $id,
            ]);

            $this->db->commit();
            return [[], $id];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return [["The complaint could not be saved. Please try again."], 0];
        }
    }

    /**
     * Check that the complaint belongs to the citizen and can still be changed.
     */
    private function editableFor(int $id, int $userId): ?string
    {
        $c = $this->findById($id);
        if (!$c || $c->getUserId() !== $userId) {
            return "Complaint not found.";
        }
        if (!$c->isEditableByCitizen()) {
            return "The municipality is already working on this complaint: it cannot be changed anymore.";
        }
        return null;
    }

    public function update(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($error = $this->editableFor($id, $userId)) {
            return [$error];
        }
        $errors = $this->validate($post);
        if ($errors) {
            return $errors;
        }
        $location = trim((string) ($post['location'] ?? ''));
        $stmt = $this->db->prepare(
            'UPDATE complaint SET subject = :subject, description = :description, category = :category, location = :location
             WHERE id = :id AND user_id = :user'
        );
        $stmt->execute([
            'subject'     => trim((string) $post['subject']),
            'description' => trim((string) $post['description']),
            'category'    => (string) $post['category'],
            'location'    => $location !== '' ? $location : null,
            'id'          => $id,
            'user'        => $userId,
        ]);
        return [];
    }

    public function deleteByCitizen(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($error = $this->editableFor($id, $userId)) {
            return [$error];
        }
        $stmt = $this->db->prepare('DELETE FROM complaint WHERE id = :id AND user_id = :user');
        $stmt->execute(['id' => $id, 'user' => $userId]);
        return [];
    }

    /**
     * The citizen rates the answer (1 to 5 stars). Only on a resolved complaint; it closes it.
     */
    public function rate(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $c = $this->findById($id);
        if (!$c || $c->getUserId() !== $userId) {
            return ["Complaint not found."];
        }
        if ($c->getStatus() !== 'resolved') {
            return ["You can rate the answer only when the complaint is resolved."];
        }
        $rating = (string) ($post['rating'] ?? '');
        if (!preg_match('/^[1-5]$/', $rating)) {
            return ["Please choose a rating between 1 and 5 stars."];
        }
        $stmt = $this->db->prepare("UPDATE complaint SET satisfaction_rating = :rating, status = 'closed' WHERE id = :id");
        $stmt->execute(['rating' => (int) $rating, 'id' => $id]);
        return [];
    }

    // ==============================================================
    // ADMIN: status / priority, delete
    // ==============================================================

    public function adminUpdate(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $c = $this->findById($id);
        if (!$c) {
            return ["Complaint not found."];
        }
        $status   = (string) ($post['status'] ?? '');
        $priority = (string) ($post['priority'] ?? '');
        $errors   = [];

        if (!isset(self::STATUSES[$status])) {
            $errors[] = "Please choose a valid status.";
        }
        if (!isset(self::PRIORITIES[$priority])) {
            $errors[] = "Please choose a valid priority.";
        }
        if (!$errors && in_array($status, ['resolved', 'closed'], true) && !$this->hasFinalResponse($id)) {
            $errors[] = "Send a final answer to the citizen before marking the complaint as " . strtolower(self::STATUSES[$status]) . ".";
        }
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare('UPDATE complaint SET status = :status, priority = :priority WHERE id = :id');
        $stmt->execute(['status' => $status, 'priority' => $priority, 'id' => $id]);
        return [];
    }

    public function adminDelete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $stmt = $this->db->prepare('DELETE FROM complaint WHERE id = :id'); // responses: ON DELETE CASCADE
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0 ? [] : ["Complaint not found."];
    }

    public function hasFinalResponse(int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM response WHERE complaint_id = :id AND author_type = 'admin' AND is_final = 1");
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
