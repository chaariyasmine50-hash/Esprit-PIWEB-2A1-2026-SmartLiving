<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/AuthController.php';

class TaskController
{
    public const STATUSES = ['TODO', 'IN_PROGRESS', 'DONE'];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    /**
     * Returns only tasks for an incident the current viewer may access.
     *
     * @return Task[]
     */
    public function findForIncident(int $incidentId, ?int $viewerId = null, bool $isAdmin = false): array
    {
        if ($incidentId < 1 || (!$isAdmin && ($viewerId === null || $viewerId < 1))) {
            return [];
        }
        if ($isAdmin && !AuthController::hasRole('admin')) {
            return [];
        }
        if (!$isAdmin && (
            !AuthController::hasRole('user')
            || $viewerId !== (int) ($_SESSION['user_id'] ?? 0)
        )) {
            return [];
        }

        $sql = 'SELECT t.*, i.title AS incident_title
                FROM task t
                INNER JOIN incident i ON i.id = t.incidentId
                WHERE i.id = :incident_id';
        $params = ['incident_id' => $incidentId];
        if (!$isAdmin) {
            $sql .= ' AND i.userId = :user_id';
            $params['user_id'] = $viewerId;
        }
        $sql .= ' ORDER BY t.dueDate IS NULL, t.dueDate ASC, t.id ASC';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            return array_map(
                static fn(array $row): Task => Task::fromArray($row),
                $stmt->fetchAll()
            );
        } catch (PDOException) {
            error_log('Task incident-list query failed.');
            throw new RuntimeException('Unable to load tasks for this incident.');
        }
    }

    public function findByIdForIncident(int $taskId, int $incidentId): ?Task
    {
        if ($taskId < 1 || $incidentId < 1 || !AuthController::hasRole('admin')) {
            return null;
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT t.*, i.title AS incident_title
                 FROM task t
                 INNER JOIN incident i ON i.id = t.incidentId
                 WHERE t.id = :task_id AND t.incidentId = :incident_id
                 LIMIT 1'
            );
            $stmt->execute(['task_id' => $taskId, 'incident_id' => $incidentId]);
            $row = $stmt->fetch();
        } catch (PDOException) {
            error_log('Task detail query failed.');
            throw new RuntimeException('Unable to load the task.');
        }

        return $row ? Task::fromArray($row) : null;
    }

    public function create(int $incidentId, array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }
        if ($incidentId < 1) {
            return ['Incident not found.'];
        }

        [$errors, $taskData] = $this->normalizeInput($data, true);
        if ($errors) {
            return $errors;
        }

        try {
            $this->db->beginTransaction();
            if (!$this->lockIncidentForTask($incidentId)) {
                $this->db->rollBack();
                return ['Incident not found.'];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO task
                    (title, description, assignedTeam, dueDate, status, incidentId)
                 VALUES
                    (:title, :description, :assigned_team, :due_date, :status, :incident_id)'
            );
            $stmt->execute([
                'title' => $taskData['title'],
                'description' => $taskData['description'],
                'assigned_team' => $taskData['assignedTeam'],
                'due_date' => $taskData['dueDate'],
                'status' => 'TODO',
                'incident_id' => $incidentId,
            ]);
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            error_log('Task create database operation failed.');
            return ['Unable to create the task. Please try again.'];
        }

        return [];
    }

    public function update(int $taskId, int $incidentId, array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }
        if (!$this->findByIdForIncident($taskId, $incidentId)) {
            return ['Task not found for this incident.'];
        }

        [$errors, $taskData] = $this->normalizeInput($data, false);
        if ($errors) {
            return $errors;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE task
                 SET title = :title, description = :description,
                     assignedTeam = :assigned_team, dueDate = :due_date, status = :status
                 WHERE id = :task_id AND incidentId = :incident_id'
            );
            $stmt->execute([
                'title' => $taskData['title'],
                'description' => $taskData['description'],
                'assigned_team' => $taskData['assignedTeam'],
                'due_date' => $taskData['dueDate'],
                'status' => $taskData['status'],
                'task_id' => $taskId,
                'incident_id' => $incidentId,
            ]);
        } catch (PDOException) {
            error_log('Task update database operation failed.');
            return ['Unable to update the task. Please try again.'];
        }

        return [];
    }

    public function delete(int $taskId, int $incidentId, array $data): array
    {
        $errors = $this->authorizeMutation($data);
        if ($errors) {
            return $errors;
        }
        if (!$this->findByIdForIncident($taskId, $incidentId)) {
            return ['Task not found for this incident.'];
        }

        try {
            $stmt = $this->db->prepare(
                'DELETE FROM task WHERE id = :task_id AND incidentId = :incident_id'
            );
            $stmt->execute(['task_id' => $taskId, 'incident_id' => $incidentId]);
        } catch (PDOException) {
            error_log('Task delete database operation failed.');
            return ['Unable to delete the task. Please try again.'];
        }

        return $stmt->rowCount() === 1 ? [] : ['Task not found for this incident.'];
    }

    /**
     * @return array{active: int, overdue: int}
     */
    public function getAnalyticsStats(): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT
                    COALESCE(SUM(CASE
                        WHEN status IN (:todo_active, :progress_active) THEN 1
                        ELSE 0
                    END), 0) AS active,
                    COALESCE(SUM(CASE
                        WHEN status IN (:todo_overdue, :progress_overdue)
                          AND dueDate IS NOT NULL
                          AND dueDate < CURRENT_TIMESTAMP THEN 1
                        ELSE 0
                    END), 0) AS overdue
                 FROM task'
            );
            $stmt->execute([
                'todo_active' => 'TODO',
                'progress_active' => 'IN_PROGRESS',
                'todo_overdue' => 'TODO',
                'progress_overdue' => 'IN_PROGRESS',
            ]);
            $row = $stmt->fetch();

            return [
                'active' => (int) ($row['active'] ?? 0),
                'overdue' => (int) ($row['overdue'] ?? 0),
            ];
        } catch (PDOException) {
            error_log('Task analytics query failed.');
            throw new RuntimeException('Unable to load task analytics.');
        }
    }

    private function authorizeMutation(array $data): array
    {
        if (!AuthController::hasRole('admin')) {
            return ['Only administrators can manage tasks.'];
        }

        $token = $data['csrf_token'] ?? null;
        if (!is_string($token) || !$this->auth->verifyCsrfToken($token)) {
            return ['Invalid security token. Please try again.'];
        }

        return [];
    }

    /**
     * @return array{0: string[], 1: array{title: string, description: ?string, assignedTeam: ?string, dueDate: ?string, status: string}}
     */
    private function normalizeInput(array $data, bool $isCreate): array
    {
        $errors = [];
        $titleValue = $data['title'] ?? null;
        $descriptionValue = $data['description'] ?? '';
        $teamValue = $data['assignedTeam'] ?? '';
        $dueDateValue = $data['dueDate'] ?? '';
        $title = is_string($titleValue) ? trim($titleValue) : '';
        $description = is_string($descriptionValue) ? trim($descriptionValue) : '';
        $team = is_string($teamValue) ? trim($teamValue) : '';

        if ($title === '') {
            $errors[] = 'Task title is required.';
        } elseif (mb_strlen($title, 'UTF-8') > 150) {
            $errors[] = 'Task title must not exceed 150 characters.';
        }
        if (!is_string($descriptionValue) && $descriptionValue !== null) {
            $errors[] = 'Task description is invalid.';
        } elseif (strlen($description) > 65535) {
            $errors[] = 'Task description is too long.';
        }
        if (!is_string($teamValue) && $teamValue !== null) {
            $errors[] = 'Assigned team is invalid.';
        } elseif (mb_strlen($team, 'UTF-8') > 100) {
            $errors[] = 'Assigned team must not exceed 100 characters.';
        }

        $dueDate = $this->normalizeDueDate($dueDateValue, $errors);
        $status = 'TODO';
        if (!$isCreate) {
            $statusValue = $data['status'] ?? null;
            if (!is_string($statusValue) || !in_array($statusValue, self::STATUSES, true)) {
                $errors[] = 'Choose a valid task status.';
            } else {
                $status = $statusValue;
            }
        }

        return [
            $errors,
            [
                'title' => $title,
                'description' => $description !== '' ? $description : null,
                'assignedTeam' => $team !== '' ? $team : null,
                'dueDate' => $dueDate,
                'status' => $status,
            ],
        ];
    }

    private function normalizeDueDate($value, array &$errors): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            $errors[] = 'Due date is invalid.';
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $value) {
            $errors[] = 'Enter a valid due date.';
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function lockIncidentForTask(int $incidentId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM incident WHERE id = :id LIMIT 1 FOR UPDATE');
        $stmt->execute(['id' => $incidentId]);

        return (bool) $stmt->fetchColumn();
    }

    private function rollbackIfNeeded(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }
}
