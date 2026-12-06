<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/IncidentNotification.php';
require_once __DIR__ . '/AuthController.php';

class NotificationController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    public function countUnreadForUser(int $userId): int
    {
        if (!$this->isCurrentCitizen($userId)) {
            return 0;
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM incident_notification n
                 INNER JOIN incident i ON i.id = n.incident_id AND i.userId = n.user_id
                 WHERE n.user_id = :user_id AND n.read_at IS NULL'
            );
            $stmt->execute(['user_id' => $userId]);

            return (int) $stmt->fetchColumn();
        } catch (PDOException) {
            error_log('Unread notification count query failed.');
            throw new RuntimeException('Unable to load notification count.');
        }
    }

    /**
     * @return IncidentNotification[]
     */
    public function findForUser(int $userId): array
    {
        if (!$this->isCurrentCitizen($userId)) {
            return [];
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT n.id, n.incident_id, n.user_id, n.status, n.created_at, n.read_at,
                        i.title AS incident_title
                 FROM incident_notification n
                 INNER JOIN incident i ON i.id = n.incident_id AND i.userId = n.user_id
                 WHERE n.user_id = :user_id
                 ORDER BY n.created_at DESC, n.id DESC'
            );
            $stmt->execute(['user_id' => $userId]);

            return array_map(
                static fn(array $row): IncidentNotification => IncidentNotification::fromArray($row),
                $stmt->fetchAll()
            );
        } catch (PDOException) {
            error_log('Citizen notification list query failed.');
            throw new RuntimeException('Unable to load notifications.');
        }
    }

    public function markAsRead(int $notificationId, int $userId, array $data): array
    {
        if (!$this->isCurrentCitizen($userId)) {
            return ['You are not authorized to access these notifications.'];
        }
        $token = $data['csrf_token'] ?? null;
        if (!is_string($token) || !$this->auth->verifyCsrfToken($token)) {
            return ['Invalid security token. Please try again.'];
        }
        if ($notificationId < 1) {
            return ['Notification not found.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT n.id, n.read_at
                 FROM incident_notification n
                 INNER JOIN incident i ON i.id = n.incident_id AND i.userId = n.user_id
                 WHERE n.id = :notification_id AND n.user_id = :user_id
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([
                'notification_id' => $notificationId,
                'user_id' => $userId,
            ]);
            $notification = $stmt->fetch();
            if (!$notification) {
                $this->db->rollBack();
                return ['Notification not found.'];
            }

            if ($notification['read_at'] === null) {
                $update = $this->db->prepare(
                    'UPDATE incident_notification
                     SET read_at = CURRENT_TIMESTAMP
                     WHERE id = :notification_id AND user_id = :user_id AND read_at IS NULL'
                );
                $update->execute([
                    'notification_id' => $notificationId,
                    'user_id' => $userId,
                ]);
            }
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            error_log('Notification read-state update failed.');
            return ['Unable to mark the notification as read.'];
        }

        return [];
    }

    private function isCurrentCitizen(int $userId): bool
    {
        return $userId > 0
            && AuthController::hasRole('user')
            && $userId === (int) ($_SESSION['user_id'] ?? 0);
    }

    private function rollbackIfNeeded(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }
}
