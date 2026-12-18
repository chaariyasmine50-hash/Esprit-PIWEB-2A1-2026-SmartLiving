<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GreenEventModel.php';
require_once __DIR__ . '/AuthController.php';

class GreenEventController
{
    private PDO $db;
    private AuthController $auth;

    public const CATEGORIES = [
        'cleanup'       => 'Clean-up',
        'tree_planting' => 'Tree planting',
        'recycling'     => 'Recycling',
        'awareness'     => 'Awareness',
        'cycling'       => 'Green mobility',
    ];
    public const STATUSES = ['active', 'cancelled'];

    // base query: every event with its booked tickets and its number of participants
    private const SELECT = "SELECT e.*,
            COALESCE(SUM(CASE WHEN p.status <> 'cancelled' THEN p.number_of_tickets END), 0) AS booked_tickets,
            COUNT(CASE WHEN p.status <> 'cancelled' THEN p.id END) AS participant_count
        FROM green_event e
        LEFT JOIN event_participation p ON p.event_id = e.id";

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // READ
    // ==============================================================

    /**
     * @param string $when 'upcoming', 'past' or 'all'
     * @return GreenEventModel[]
     */
    public function search(string $keyword = '', string $category = '', string $when = 'upcoming', bool $withCancelled = false): array
    {
        $sql = self::SELECT . ' WHERE 1 = 1';
        $params = [];

        if ($keyword !== '') {
            $sql .= ' AND (e.title LIKE :kw1 OR e.location LIKE :kw2)';
            $params['kw1'] = '%' . $keyword . '%';
            $params['kw2'] = '%' . $keyword . '%';
        }
        if (array_key_exists($category, self::CATEGORIES)) {
            $sql .= ' AND e.category = :category';
            $params['category'] = $category;
        }
        if ($when === 'upcoming') {
            $sql .= ' AND e.event_date >= NOW()';
        } elseif ($when === 'past') {
            $sql .= ' AND e.event_date < NOW()';
        }
        if (!$withCancelled) {
            $sql .= " AND e.status = 'active'";
        }
        $sql .= ' GROUP BY e.id ORDER BY ' . ($when === 'past' ? 'e.event_date DESC' : 'e.event_date ASC');

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => GreenEventModel::fromArray($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?GreenEventModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.id = :id GROUP BY e.id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? GreenEventModel::fromArray($row) : null;
    }

    /**
     * Numbers for the back office
     */
    public function getStats(): array
    {
        $row = $this->db->query(
            "SELECT
                (SELECT COUNT(*) FROM green_event WHERE event_date >= NOW() AND status = 'active') AS upcoming,
                (SELECT COUNT(*) FROM event_participation WHERE status <> 'cancelled') AS registrations,
                (SELECT COUNT(*) FROM event_participation WHERE status = 'attended') AS attended,
                (SELECT COALESCE(SUM(e.points), 0) FROM event_participation p JOIN green_event e ON e.id = p.event_id
                  WHERE p.status = 'attended') AS points_given"
        )->fetch();

        return array_map('intval', $row);
    }

    // ==============================================================
    // VALIDATION
    // ==============================================================

    private function validate(array $post, ?GreenEventModel $current = null): array
    {
        $errors = [];
        $title       = trim((string) ($post['title'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $category    = (string) ($post['category'] ?? '');
        $location    = trim((string) ($post['location'] ?? ''));
        $date        = trim((string) ($post['event_date'] ?? ''));
        $capacity    = trim((string) ($post['capacity'] ?? ''));
        $points      = trim((string) ($post['points'] ?? ''));

        if ($title === '' || $location === '' || $date === '' || $capacity === '' || $points === '') {
            $errors[] = "Title, location, date, capacity and points are required.";
        }
        if ($title !== '' && (mb_strlen($title) < 3 || mb_strlen($title) > 150)) {
            $errors[] = "The title must be 3 to 150 characters.";
        }
        if (mb_strlen($description) > 1000) {
            $errors[] = "The description must be at most 1000 characters.";
        }
        if (!array_key_exists($category, self::CATEGORIES)) {
            $errors[] = "Invalid category.";
        }
        if ($location !== '' && (mb_strlen($location) < 3 || mb_strlen($location) > 150)) {
            $errors[] = "The location must be 3 to 150 characters.";
        }

        if ($date !== '') {
            $d = DateTime::createFromFormat('Y-m-d\TH:i', $date);
            if (!$d || $d->format('Y-m-d\TH:i') !== $date) {
                $errors[] = "Invalid date.";
            } else {
                // a new event, or a moved event, must be in the future
                $unchanged = $current && date('Y-m-d\TH:i', strtotime($current->getEventDate())) === $date;
                if (!$unchanged && $d->getTimestamp() <= time()) {
                    $errors[] = "The event date must be in the future.";
                }
            }
        }

        if ($capacity !== '' && !preg_match('/^[1-9][0-9]{0,3}$/', $capacity)) {
            $errors[] = "The capacity must be a whole number between 1 and 9999.";
        } elseif ($current && (int) $capacity < $current->getBookedTickets()) {
            $errors[] = "The capacity cannot be lower than the " . $current->getBookedTickets() . " tickets already booked.";
        }
        if ($points !== '' && (!preg_match('/^[0-9]{1,3}$/', $points) || (int) $points > 500)) {
            $errors[] = "Green points must be a whole number between 0 and 500.";
        }

        if ($current !== null && !in_array((string) ($post['status'] ?? ''), self::STATUSES, true)) {
            $errors[] = "Invalid status.";
        }
        return $errors;
    }

    // ==============================================================
    // CREATE / UPDATE / DELETE (admin)
    // ==============================================================

    public function create(array $post, int $organizerId): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $errors = $this->validate($post);
        if (!empty($errors)) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO green_event (title, description, category, location, event_date, capacity, points, organizer_id)
             VALUES (:title, :description, :category, :location, :event_date, :capacity, :points, :organizer)'
        );
        $stmt->execute([
            'title'       => trim($post['title']),
            'description' => trim((string) ($post['description'] ?? '')),
            'category'    => $post['category'],
            'location'    => trim($post['location']),
            'event_date'  => str_replace('T', ' ', $post['event_date']) . ':00',
            'capacity'    => (int) $post['capacity'],
            'points'      => (int) $post['points'],
            'organizer'   => $organizerId,
        ]);
        return [];
    }

    public function update(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $current = $this->findById($id);
        if (!$current) {
            return ["Event not found."];
        }
        $errors = $this->validate($post, $current);
        if (!empty($errors)) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE green_event SET title = :title, description = :description, category = :category,
                    location = :location, event_date = :event_date, capacity = :capacity, points = :points, status = :status
             WHERE id = :id'
        );
        $stmt->execute([
            'title'       => trim($post['title']),
            'description' => trim((string) ($post['description'] ?? '')),
            'category'    => $post['category'],
            'location'    => trim($post['location']),
            'event_date'  => str_replace('T', ' ', $post['event_date']) . ':00',
            'capacity'    => (int) $post['capacity'],
            'points'      => (int) $post['points'],
            'status'      => $post['status'],
            'id'          => $id,
        ]);
        return [];
    }

    /**
     * Deleting an event also deletes its participations (ON DELETE CASCADE).
     * Business rule: an event where people already attended cannot be deleted
     * (their green points come from it); cancel it instead.
     */
    public function delete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM event_participation WHERE event_id = :id AND status = 'attended'");
        $stmt->execute(['id' => $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ["This event has attendees who earned points: it cannot be deleted."];
        }
        $stmt = $this->db->prepare('DELETE FROM green_event WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() ? [] : ["Event not found."];
    }
}
