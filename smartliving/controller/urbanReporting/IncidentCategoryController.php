<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/urbanReporting/IncidentCategory.php';

class IncidentCategoryController {
    public function listCategories(): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT ic.*, COUNT(i.id) AS incidents_count
            FROM incident_categories ic
            LEFT JOIN incidents i ON i.category_id = ic.id
            GROUP BY ic.id
            ORDER BY ic.id DESC
        ";
        return $db->query($sql)->fetchAll();
    }

    public function getCategoryById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("SELECT * FROM incident_categories WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addCategory(IncidentCategory $category): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            INSERT INTO incident_categories (name, description, icon, severity_level)
            VALUES (:name, :description, :icon, :severity_level)
        ");
        return $stmt->execute([
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'icon' => $category->getIcon(),
            'severity_level' => $category->getSeverityLevel()
        ]);
    }

    public function updateCategory(IncidentCategory $category, int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            UPDATE incident_categories SET
                name = :name,
                description = :description,
                icon = :icon,
                severity_level = :severity_level
            WHERE id = :id
        ");
        return $stmt->execute([
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'icon' => $category->getIcon(),
            'severity_level' => $category->getSeverityLevel(),
            'id' => $id
        ]);
    }

    public function deleteCategory(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("DELETE FROM incident_categories WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
?>
