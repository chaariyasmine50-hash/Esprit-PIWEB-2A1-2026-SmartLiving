<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/IncidentCategory.php';
require_once __DIR__ . '/AuthController.php';

class IncidentCategoryController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    /**
     * @return IncidentCategory[]
     */
    public function findAll(): array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM incident_category ORDER BY id DESC');
            $stmt->execute();

            return array_map(
                fn(array $row) => IncidentCategory::fromArray($row),
                $stmt->fetchAll()
            );
        } catch (PDOException) {
            error_log('IncidentCategory list query failed.');
            throw new RuntimeException('Unable to load incident categories.');
        }
    }

    /**
     * @return IncidentCategory[]
     */
    public function findActive(): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM incident_category WHERE is_active = :is_active ORDER BY name ASC'
            );
            $stmt->execute(['is_active' => 1]);

            return array_map(
                fn(array $row) => IncidentCategory::fromArray($row),
                $stmt->fetchAll()
            );
        } catch (PDOException) {
            error_log('IncidentCategory active-list query failed.');
            throw new RuntimeException('Unable to load active incident categories.');
        }
    }

    public function findById(int $id): ?IncidentCategory
    {
        if ($id < 1) {
            return null;
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM incident_category WHERE id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
        } catch (PDOException) {
            error_log('IncidentCategory lookup query failed.');
            throw new RuntimeException('Unable to load the incident category.');
        }

        return $row ? IncidentCategory::fromArray($row) : null;
    }

    /**
     * Returns an empty array on success, otherwise a list of safe user-facing errors.
     */
    public function create(array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }

        [$errors, $categoryData] = $this->normalizeInput($data);
        if ($errors) {
            return $errors;
        }
        try {
            if ($this->nameExists($categoryData['name'])) {
                return ['A category with this name already exists.'];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO incident_category (name, description, is_active)
                 VALUES (:name, :description, :is_active)'
            );
            $stmt->execute($categoryData);
        } catch (PDOException $error) {
            if ($this->isConstraintViolation($error)) {
                return ['A category with this name already exists.'];
            }
            error_log('IncidentCategory create query failed.');
            return ['Unable to create the category. Please try again.'];
        }

        return [];
    }

    /**
     * Returns an empty array on success, otherwise a list of safe user-facing errors.
     */
    public function update(int $id, array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }
        if ($id < 1 || !$this->findById($id)) {
            return ['Category not found.'];
        }

        [$errors, $categoryData] = $this->normalizeInput($data);
        if ($errors) {
            return $errors;
        }
        try {
            if ($this->nameExists($categoryData['name'], $id)) {
                return ['A category with this name already exists.'];
            }

            $categoryData['id'] = $id;
            $stmt = $this->db->prepare(
                'UPDATE incident_category
                 SET name = :name, description = :description, is_active = :is_active
                 WHERE id = :id'
            );
            $stmt->execute($categoryData);
        } catch (PDOException $error) {
            if ($this->isConstraintViolation($error)) {
                return ['A category with this name already exists.'];
            }
            error_log('IncidentCategory update query failed.');
            return ['Unable to update the category. Please try again.'];
        }

        return [];
    }

    /**
     * Returns an empty array on success, otherwise a list of safe user-facing errors.
     */
    public function delete(int $id, array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }
        if ($id < 1 || !$this->findById($id)) {
            return ['Category not found.'];
        }

        try {
            $usage = $this->db->prepare(
                'SELECT COUNT(*) FROM incident WHERE category_id = :category_id'
            );
            $usage->execute(['category_id' => $id]);
            if ((int) $usage->fetchColumn() > 0) {
                return ['This category cannot be deleted because incidents use it.'];
            }

            $stmt = $this->db->prepare(
                'DELETE FROM incident_category WHERE id = :id'
            );
            $stmt->execute(['id' => $id]);
        } catch (PDOException $error) {
            if ($this->isConstraintViolation($error)) {
                return ['This category cannot be deleted because incidents use it.'];
            }
            error_log('IncidentCategory delete query failed.');
            return ['Unable to delete the category. Please try again.'];
        }

        return $stmt->rowCount() === 1 ? [] : ['Category not found.'];
    }

    private function authorizeMutation(array $data): array
    {
        if (!AuthController::hasRole('admin')) {
            return ['Only administrators can manage categories.'];
        }
        $token = $data['csrf_token'] ?? null;
        if (!is_string($token) || !$this->auth->verifyCsrfToken($token)) {
            return ['Invalid security token. Please try again.'];
        }

        return [];
    }

    /**
     * @return array{0: string[], 1: array{name: string, description: ?string, is_active: int}}
     */
    private function normalizeInput(array $data): array
    {
        $errors = [];
        $nameValue = $data['name'] ?? null;
        $descriptionValue = $data['description'] ?? '';
        $activeValue = $data['is_active'] ?? null;

        $name = is_string($nameValue) ? trim($nameValue) : '';
        $description = is_string($descriptionValue) ? trim($descriptionValue) : '';

        if ($name === '') {
            $errors[] = 'Category name is required.';
        } else {
            $nameLength = mb_strlen($name, 'UTF-8');
            if ($nameLength < 3 || $nameLength > 100) {
                $errors[] = 'Category name must be between 3 and 100 characters.';
            }
        }
        if (!is_string($descriptionValue) && $descriptionValue !== null) {
            $errors[] = 'Description is invalid.';
        } elseif (mb_strlen($description, 'UTF-8') > 1000) {
            $errors[] = 'Description must not exceed 1000 characters.';
        }
        if (!in_array($activeValue, ['0', '1'], true)) {
            $errors[] = 'Category status is invalid.';
        }

        return [
            $errors,
            [
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'is_active' => $activeValue === '1' ? 1 : 0,
            ],
        ];
    }

    private function nameExists(string $name, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM incident_category
             WHERE name = :name AND id <> :exclude_id LIMIT 1'
        );
        $stmt->execute(['name' => $name, 'exclude_id' => $excludeId]);

        return (bool) $stmt->fetchColumn();
    }

    private function isConstraintViolation(PDOException $error): bool
    {
        return (string) $error->getCode() === '23000';
    }
}
