<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EventParticipationModel.php';
require_once __DIR__ . '/AuthController.php';

class EventParticipationController
{
    private PDO $db;
    private AuthController $auth;

    public const MAX_TICKETS = 5;

    private const SELECT = "SELECT p.*, e.title AS event_title, e.event_date, e.location AS event_location,
            e.points AS event_points, u.first_name, u.last_name, u.email
        FROM event_participation p
        JOIN green_event e ON e.id = p.event_id
        JOIN users u ON u.id = p.user_id";

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // READ
    // ==============================================================

    public function findById(int $id): ?EventParticipationModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? EventParticipationModel::fromArray($row) : null;
    }

    /**
     * The registration of a user for an event (null if he never registered)
     */
    public function findForUser(int $eventId, int $userId): ?EventParticipationModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.event_id = :event AND p.user_id = :user');
        $stmt->execute(['event' => $eventId, 'user' => $userId]);
        $row = $stmt->fetch();
        return $row ? EventParticipationModel::fromArray($row) : null;
    }

    /**
     * @return EventParticipationModel[]
     */
    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.user_id = :user ORDER BY e.event_date DESC');
        $stmt->execute(['user' => $userId]);
        return array_map(fn(array $row) => EventParticipationModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * @return EventParticipationModel[]
     */
    public function getByEvent(int $eventId, string $status = ''): array
    {
        $sql = self::SELECT . ' WHERE p.event_id = :event';
        $params = ['event' => $eventId];
        if (in_array($status, ['registered', 'attended', 'cancelled'], true)) {
            $sql .= ' AND p.status = :status';
            $params['status'] = $status;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY p.registered_at ASC');
        $stmt->execute($params);
        return array_map(fn(array $row) => EventParticipationModel::fromArray($row), $stmt->fetchAll());
    }

    // ==============================================================
    // CITIZEN: register / cancel
    // ==============================================================

    private function newTicketCode(): string
    {
        return 'GE-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Register the user to an event with a number of tickets.
     * Rules: active future event, 1 to 5 tickets, enough seats left, one registration per user.
     * The seats are checked inside a transaction (FOR UPDATE) so two people cannot take the last seat.
     */
    public function register(int $eventId, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $tickets = trim((string) ($post['number_of_tickets'] ?? ''));
        if (!preg_match('/^[1-9]$/', $tickets) || (int) $tickets > self::MAX_TICKETS) {
            return ["Choose between 1 and " . self::MAX_TICKETS . " tickets."];
        }
        $tickets = (int) $tickets;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM green_event WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event) {
                throw new RuntimeException("Event not found.");
            }
            if ($event['status'] !== 'active') {
                throw new RuntimeException("This event has been cancelled.");
            }
            if (strtotime($event['event_date']) <= time()) {
                throw new RuntimeException("This event is already over.");
            }

            $existing = $this->findForUser($eventId, $userId);
            if ($existing && $existing->getStatus() !== 'cancelled') {
                throw new RuntimeException("You are already registered for this event.");
            }

            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(number_of_tickets), 0) FROM event_participation
                 WHERE event_id = :id AND status <> 'cancelled'"
            );
            $stmt->execute(['id' => $eventId]);
            $left = (int) $event['capacity'] - (int) $stmt->fetchColumn();
            if ($tickets > $left) {
                throw new RuntimeException($left > 0 ? "Only $left seat(s) left for this event." : "This event is full.");
            }

            if ($existing) {
                // he cancelled before: reactivate his registration with a new ticket
                $stmt = $this->db->prepare(
                    "UPDATE event_participation SET number_of_tickets = :tickets, ticket_code = :code,
                            status = 'registered', registered_at = NOW() WHERE id = :id"
                );
                $stmt->execute(['tickets' => $tickets, 'code' => $this->newTicketCode(), 'id' => $existing->getId()]);
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO event_participation (number_of_tickets, ticket_code, event_id, user_id)
                     VALUES (:tickets, :code, :event, :user)'
                );
                $stmt->execute(['tickets' => $tickets, 'code' => $this->newTicketCode(), 'event' => $eventId, 'user' => $userId]);
            }
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        }
    }

    /**
     * The user changes the number of tickets of his own registration.
     * Rules: still "registered", event active and not started, 1 to 5 tickets,
     * and the extra tickets must fit in the seats left (checked with FOR UPDATE).
     */
    public function update(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $tickets = trim((string) ($post['number_of_tickets'] ?? ''));
        if (!preg_match('/^[1-9]$/', $tickets) || (int) $tickets > self::MAX_TICKETS) {
            return ["Choose between 1 and " . self::MAX_TICKETS . " tickets."];
        }
        $tickets = (int) $tickets;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM event_participation WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $p = $stmt->fetch();
            if (!$p || (int) $p['user_id'] !== $userId) {
                throw new RuntimeException("Registration not found.");
            }
            if ($p['status'] !== 'registered') {
                throw new RuntimeException("This registration cannot be changed anymore.");
            }

            $stmt = $this->db->prepare('SELECT * FROM green_event WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => (int) $p['event_id']]);
            $event = $stmt->fetch();
            if (!$event || $event['status'] !== 'active') {
                throw new RuntimeException("This event has been cancelled.");
            }
            if (strtotime($event['event_date']) <= time()) {
                throw new RuntimeException("The event already started: you cannot change your registration anymore.");
            }
            if ($tickets === (int) $p['number_of_tickets']) {
                throw new RuntimeException("You already have this number of tickets.");
            }

            // seats taken by the OTHER participants
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(number_of_tickets), 0) FROM event_participation
                 WHERE event_id = :event AND status <> 'cancelled' AND id <> :id"
            );
            $stmt->execute(['event' => (int) $p['event_id'], 'id' => $id]);
            $left = (int) $event['capacity'] - (int) $stmt->fetchColumn();
            if ($tickets > $left) {
                throw new RuntimeException("Only $left seat(s) available for your registration.");
            }

            $stmt = $this->db->prepare('UPDATE event_participation SET number_of_tickets = :tickets WHERE id = :id');
            $stmt->execute(['tickets' => $tickets, 'id' => $id]);
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        }
    }

    /**
     * The user cancels his own registration (only before the event)
     */
    public function cancel(int $id, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p || $p->getUserId() !== $userId) {
            return ["Registration not found."];
        }
        if ($p->getStatus() !== 'registered') {
            return ["This registration cannot be cancelled anymore."];
        }
        if (strtotime($p->getEventDate()) <= time()) {
            return ["The event already started: you cannot cancel anymore."];
        }
        $stmt = $this->db->prepare("UPDATE event_participation SET status = 'cancelled' WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return [];
    }

    // ==============================================================
    // ADMIN: attendance (gives green points) and cancellation
    // ==============================================================

    /**
     * Mark a participant as present: he earns the green points of the event.
     * $attended = false undoes it and takes the points back.
     */
    public function setAttendance(int $id, bool $attended, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p) {
            return ["Registration not found."];
        }
        if ($attended && $p->getStatus() !== 'registered') {
            return ["Only registered participants can be marked as present."];
        }
        if (!$attended && $p->getStatus() !== 'attended') {
            return ["This participant was not marked as present."];
        }
        if ($attended && strtotime($p->getEventDate()) > time()) {
            return ["Attendance can only be taken once the event has started."];
        }

        $this->db->beginTransaction();
        $stmt = $this->db->prepare('UPDATE event_participation SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $attended ? 'attended' : 'registered', 'id' => $id]);

        $sql = $attended
            ? 'UPDATE users SET points = points + :pts WHERE id = :user'
            : 'UPDATE users SET points = GREATEST(points - :pts, 0) WHERE id = :user';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['pts' => $p->getEventPoints(), 'user' => $p->getUserId()]);
        $this->db->commit();
        return [];
    }

    public function adminCancel(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $p = $this->findById($id);
        if (!$p) {
            return ["Registration not found."];
        }
        if ($p->getStatus() !== 'registered') {
            return ["Only a registered participant can be cancelled."];
        }
        $stmt = $this->db->prepare("UPDATE event_participation SET status = 'cancelled' WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return [];
    }
}
