<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/urbanReporting/Incident.php';

class IncidentController {
    /**
     * Explicit JOIN: Incident.category_id = IncidentCategory.id
     */
    public function listIncidents(): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT i.*,
                   ic.name AS category_name,
                   ic.icon AS category_icon,
                   ic.severity_level AS category_severity,
                   u.full_name AS reporter_name,
                   u.avatar_color AS reporter_color
            FROM incidents i
            INNER JOIN incident_categories ic ON i.category_id = ic.id
            LEFT JOIN users u ON i.user_id = u.id
            ORDER BY i.created_at DESC
        ";
        return $db->query($sql)->fetchAll();
    }

    public function getIncidentById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            SELECT i.*, ic.name AS category_name, u.full_name AS reporter_name
            FROM incidents i
            INNER JOIN incident_categories ic ON i.category_id = ic.id
            LEFT JOIN users u ON i.user_id = u.id
            WHERE i.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addIncident(Incident $incident): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            INSERT INTO incidents (title, description, location, latitude, longitude, status, priority, category_id, user_id)
            VALUES (:title, :description, :location, :latitude, :longitude, :status, :priority, :category_id, :user_id)
        ");
        return $stmt->execute([
            'title' => $incident->getTitle(),
            'description' => $incident->getDescription(),
            'location' => $incident->getLocation(),
            'latitude' => $incident->getLatitude(),
            'longitude' => $incident->getLongitude(),
            'status' => $incident->getStatus(),
            'priority' => $incident->getPriority(),
            'category_id' => $incident->getCategoryId(),
            'user_id' => $incident->getUserId()
        ]);
    }

    public function updateIncident(Incident $incident, int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            UPDATE incidents SET
                title = :title,
                description = :description,
                location = :location,
                latitude = :latitude,
                longitude = :longitude,
                status = :status,
                priority = :priority,
                category_id = :category_id
            WHERE id = :id
        ");
        return $stmt->execute([
            'title' => $incident->getTitle(),
            'description' => $incident->getDescription(),
            'location' => $incident->getLocation(),
            'latitude' => $incident->getLatitude(),
            'longitude' => $incident->getLongitude(),
            'status' => $incident->getStatus(),
            'priority' => $incident->getPriority(),
            'category_id' => $incident->getCategoryId(),
            'id' => $id
        ]);
    }

    public function deleteIncident(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("DELETE FROM incidents WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
?>
