<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Incident.php';
require_once __DIR__ . '/../services/IncidentPriorityRecommender.php';
require_once __DIR__ . '/../services/IncidentDuplicateDetector.php';
require_once __DIR__ . '/AuthController.php';

class IncidentController
{
    public const STATUSES = ['SUBMITTED', 'IN_PROGRESS', 'RESOLVED', 'REJECTED'];
    public const PRIORITIES = ['LOW', 'MEDIUM', 'HIGH'];
    public const RESOLVED_POINTS = 10; // green points given to the citizen (Green Rewards)

    private PDO $db;
    private AuthController $auth;
    private IncidentPriorityRecommender $priorityRecommender;
    private IncidentDuplicateDetector $duplicateDetector;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
        $this->priorityRecommender = new IncidentPriorityRecommender();
        $this->duplicateDetector = new IncidentDuplicateDetector($this->db);
    }

    /**
     * @return array<int, array{incident: Incident, categoryName: ?string, citizenName: string, username: string}>
     */
    public function findAllForUser(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT i.*, c.name AS category_name, u.first_name, u.last_name, u.username
                 FROM incident i
                 LEFT JOIN incident_category c ON c.id = i.category_id
                 LEFT JOIN users u ON u.id = i.userId
                 WHERE i.userId = :user_id
                 ORDER BY i.createdAt DESC, i.id DESC'
            );
            $stmt->execute(['user_id' => $userId]);

            return $this->mapRows($stmt->fetchAll());
        } catch (PDOException) {
            error_log('Incident citizen-list query failed.');
            throw new RuntimeException('Unable to load your incidents.');
        }
    }

    /**
     * @param array{q?: string, status?: string, category_id?: string} $filters
     * @return array<int, array{incident: Incident, categoryName: ?string, citizenName: string, username: string, suggestedPriority: string, priorityReason: string, potentialDuplicate: bool}>
     */
    public function findAllAdmin(array $filters = []): array
    {
        $sql = 'SELECT i.*, c.name AS category_name, u.first_name, u.last_name, u.username
                FROM incident i
                LEFT JOIN incident_category c ON c.id = i.category_id
                LEFT JOIN users u ON u.id = i.userId
                WHERE 1 = 1';
        $params = [];

        $keyword = trim(is_string($filters['q'] ?? null) ? $filters['q'] : '');
        if ($keyword !== '') {
            $sql .= ' AND (i.title LIKE :title OR i.description LIKE :description
                       OR i.location LIKE :location OR u.username LIKE :username
                       OR u.first_name LIKE :first_name OR u.last_name LIKE :last_name)';
            $pattern = '%' . $keyword . '%';
            $params += [
                'title' => $pattern,
                'description' => $pattern,
                'location' => $pattern,
                'username' => $pattern,
                'first_name' => $pattern,
                'last_name' => $pattern,
            ];
        }

        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :status';
            $params['status'] = $status;
        }

        $categoryValue = $filters['category_id'] ?? '';
        $categoryId = is_string($categoryValue) || is_int($categoryValue)
            ? filter_var($categoryValue, FILTER_VALIDATE_INT)
            : false;
        if ($categoryId !== false && $categoryId > 0) {
            $sql .= ' AND i.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $sql .= ' ORDER BY i.createdAt DESC, i.id DESC';
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            $records = $this->mapRows($stmt->fetchAll());
            $duplicateIds = $this->duplicateDetector->findPotentialDuplicateIdsForRecords($records);
            foreach ($records as &$record) {
                $incident = $record['incident'];
                $suggestion = $this->priorityRecommender->recommend(
                    $record['categoryName'],
                    $incident->getTitle(),
                    $incident->getDescription() ?? ''
                );
                $record['suggestedPriority'] = $suggestion['priority'];
                $record['priorityReason'] = $suggestion['reason'];
                $record['potentialDuplicate'] = isset($duplicateIds[$incident->getId()]);
            }
            unset($record);

            return $records;
        } catch (PDOException) {
            error_log('Incident administrator-list query failed.');
            throw new RuntimeException('Unable to load incidents.');
        }
    }

    /**
     * Returns only non-private fields for incidents with valid map coordinates.
     *
     * @return array<int, array{id: int, title: string, categoryName: ?string, priority: ?string, status: string, location: ?string, latitude: float, longitude: float}>
     */
    public function findMapIncidents(array $filters = []): array
    {
        if (!AuthController::hasRole('admin')) {
            return [];
        }

        $sql = 'SELECT i.id, i.title, c.name AS category_name, i.priority, i.status,
                       i.location, i.latitude, i.longitude
                FROM incident i
                LEFT JOIN incident_category c ON c.id = i.category_id
                WHERE i.latitude BETWEEN -90 AND 90
                  AND i.longitude BETWEEN -180 AND 180';
        $params = [];

        $categoryValue = $filters['category_id'] ?? '';
        $categoryId = is_string($categoryValue) || is_int($categoryValue)
            ? filter_var($categoryValue, FILTER_VALIDATE_INT)
            : false;
        if ($categoryId !== false && $categoryId > 0) {
            $sql .= ' AND i.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $priority = is_string($filters['priority'] ?? null) ? $filters['priority'] : '';
        if ($priority !== '' && in_array($priority, self::PRIORITIES, true)) {
            $sql .= ' AND i.priority = :priority';
            $params['priority'] = $priority;
        }

        $status = is_string($filters['status'] ?? null) ? $filters['status'] : '';
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $sql .= ' AND i.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY i.createdAt DESC, i.id DESC';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $incidents = [];
            foreach ($stmt->fetchAll() as $row) {
                $latitude = (float) $row['latitude'];
                $longitude = (float) $row['longitude'];
                if (!is_finite($latitude) || !is_finite($longitude)
                    || $latitude < -90 || $latitude > 90
                    || $longitude < -180 || $longitude > 180) {
                    continue;
                }

                $incidents[] = [
                    'id' => (int) $row['id'],
                    'title' => (string) $row['title'],
                    'categoryName' => isset($row['category_name']) ? (string) $row['category_name'] : null,
                    'priority' => isset($row['priority']) ? (string) $row['priority'] : null,
                    'status' => (string) $row['status'],
                    'location' => isset($row['location']) ? (string) $row['location'] : null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ];
            }

            return $incidents;
        } catch (PDOException) {
            error_log('Incident map query failed.');
            throw new RuntimeException('Unable to load the city incident map.');
        }
    }

    /**
     * Returns null when the incident does not exist or is not visible to the viewer.
     *
     * @return array{incident: Incident, categoryName: ?string, citizenName: string, username: string}|null
     */
    public function findById(int $id, ?int $viewerId = null, bool $isAdmin = false): ?array
    {
        if ($id < 1 || (!$isAdmin && ($viewerId === null || $viewerId < 1))) {
            return null;
        }

        $sql = 'SELECT i.*, c.name AS category_name, u.first_name, u.last_name, u.username
                FROM incident i
                LEFT JOIN incident_category c ON c.id = i.category_id
                LEFT JOIN users u ON u.id = i.userId
                WHERE i.id = :id';
        $params = ['id' => $id];
        if (!$isAdmin) {
            $sql .= ' AND i.userId = :user_id';
            $params['user_id'] = $viewerId;
        }
        $sql .= ' LIMIT 1';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
        } catch (PDOException) {
            error_log('Incident detail query failed.');
            throw new RuntimeException('Unable to load the incident.');
        }

        if (!$row) {
            return null;
        }

        return $this->mapRow($row);
    }

    /**
     * Resolves a photo only after its incident has passed the same ownership check as its detail page.
     *
     * @return array{path: string, mime: string, size: int}|null
     */
    public function getAuthorizedPhoto(int $id, ?int $viewerId, bool $isAdmin): ?array
    {
        $record = $this->findById($id, $viewerId, $isAdmin);
        $filename = $record ? $record['incident']->getPhoto() : null;
        if ($filename === null || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
            return null;
        }

        try {
            $directory = $this->uploadDirectory();
        } catch (RuntimeException) {
            return null;
        }
        $path = realpath($directory . DIRECTORY_SEPARATOR . $filename);
        if ($path === false || dirname($path) !== $directory || !is_file($path)) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);
        $size = filesize($path);
        if (!is_string($mime) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $size === false) {
            return null;
        }

        return ['path' => $path, 'mime' => $mime, 'size' => $size];
    }

    /**
     * @return array{errors: array<int, string>, potentialDuplicate: bool}
     */
    public function create(array $data, array $file, int $userId, bool $confirmDuplicate = false): array
    {
        $errors = $this->authorizeMutation($data, 'user');
        if ($errors) {
            return $this->createResult($errors);
        }
        if ($userId < 1) {
            return $this->createResult(['Your account could not be verified. Please sign in again.']);
        }
        try {
            if (!$this->userExists($userId)) {
                return $this->createResult(['Your account could not be verified. Please sign in again.']);
            }
        } catch (RuntimeException) {
            return $this->createResult(['Unable to verify your account. Please try again.']);
        }

        [$errors, $incidentData] = $this->normalizeCitizenInput($data);
        if ($errors) {
            return $this->createResult($errors);
        }

        $storedPhoto = null;
        try {
            $this->db->beginTransaction();
            if (!$this->activeCategoryExists($incidentData['category_id'])) {
                $this->db->rollBack();
                return $this->createResult(['Choose an active incident category.']);
            }

            if ($this->duplicateDetector->isPotentialDuplicate($incidentData) && !$confirmDuplicate) {
                $this->db->rollBack();
                return $this->createResult([], true);
            }

            [$uploadErrors, $storedPhoto] = $this->storeUploadedPhoto($file);
            if ($uploadErrors) {
                $this->db->rollBack();
                return $this->createResult($uploadErrors);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO incident
                    (title, description, photo, latitude, longitude, location, status, priority, userId, category_id)
                 VALUES
                    (:title, :description, :photo, :latitude, :longitude, :location, :status, NULL, :user_id, :category_id)'
            );
            $stmt->execute([
                'title' => $incidentData['title'],
                'description' => $incidentData['description'],
                'photo' => $storedPhoto,
                'latitude' => $incidentData['latitude'],
                'longitude' => $incidentData['longitude'],
                'location' => $incidentData['location'],
                'status' => 'SUBMITTED',
                'user_id' => $userId,
                'category_id' => $incidentData['category_id'],
            ]);
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            $this->removeStoredPhoto($storedPhoto);
            error_log('Incident create database operation failed.');
            return $this->createResult(['Unable to submit the incident. Please try again.']);
        } catch (RuntimeException) {
            $this->rollbackIfNeeded();
            $this->removeStoredPhoto($storedPhoto);
            return $this->createResult(['Unable to store the incident photo. Please try again.']);
        }

        return $this->createResult();
    }

    /**
     * @return array{errors: array<int, string>, potentialDuplicate: bool}
     */
    private function createResult(array $errors = [], bool $potentialDuplicate = false): array
    {
        return ['errors' => $errors, 'potentialDuplicate' => $potentialDuplicate];
    }

    /**
     * Citizens may update only their own SUBMITTED incidents.
     */
    public function updateOwn(int $id, array $data, array $file, int $userId): array
    {
        $errors = $this->authorizeMutation($data, 'user');
        if ($errors) {
            return $errors;
        }
        if ($id < 1 || $userId < 1) {
            return ['Incident not found.'];
        }

        [$errors, $incidentData] = $this->normalizeCitizenInput($data);
        if ($errors) {
            return $errors;
        }

        $newPhoto = null;
        $oldPhoto = null;
        try {
            $this->db->beginTransaction();
            $current = $this->lockOwnedIncident($id, $userId);
            if (!$current) {
                $this->db->rollBack();
                return ['Incident not found.'];
            }
            if ($current['status'] !== 'SUBMITTED') {
                $this->db->rollBack();
                return ['An incident can only be edited while its status is SUBMITTED.'];
            }
            if (!$this->activeCategoryExists($incidentData['category_id'])) {
                $this->db->rollBack();
                return ['Choose an active incident category.'];
            }

            [$uploadErrors, $newPhoto] = $this->storeUploadedPhoto($file);
            if ($uploadErrors) {
                $this->db->rollBack();
                return $uploadErrors;
            }
            $oldPhoto = $current['photo'];

            $stmt = $this->db->prepare(
                'UPDATE incident
                 SET title = :title, description = :description, location = :location,
                     latitude = :latitude, longitude = :longitude, category_id = :category_id,
                     photo = :photo
                 WHERE id = :id AND userId = :user_id AND status = :status'
            );
            $stmt->execute([
                'title' => $incidentData['title'],
                'description' => $incidentData['description'],
                'location' => $incidentData['location'],
                'latitude' => $incidentData['latitude'],
                'longitude' => $incidentData['longitude'],
                'category_id' => $incidentData['category_id'],
                'photo' => $newPhoto ?? $oldPhoto,
                'id' => $id,
                'user_id' => $userId,
                'status' => 'SUBMITTED',
            ]);
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            $this->removeStoredPhoto($newPhoto);
            error_log('Incident update database operation failed.');
            return ['Unable to update the incident. Please try again.'];
        } catch (RuntimeException) {
            $this->rollbackIfNeeded();
            $this->removeStoredPhoto($newPhoto);
            return ['Unable to store the incident photo. Please try again.'];
        }

        if ($newPhoto !== null && $oldPhoto !== null) {
            $this->removeStoredPhoto($oldPhoto);
        }

        return [];
    }

    /**
     * Deletes only the owner's SUBMITTED incident.
     */
    public function deleteOwn(int $id, array $data, int $userId): array
    {
        $errors = $this->authorizeMutation($data, 'user');
        if ($errors) {
            return $errors;
        }
        if ($id < 1 || $userId < 1) {
            return ['Incident not found.'];
        }

        $photo = null;
        try {
            $this->db->beginTransaction();
            $current = $this->lockOwnedIncident($id, $userId);
            if (!$current) {
                $this->db->rollBack();
                return ['Incident not found.'];
            }
            if ($current['status'] !== 'SUBMITTED') {
                $this->db->rollBack();
                return ['An incident can only be deleted while its status is SUBMITTED.'];
            }

            $task = $this->db->prepare(
                'SELECT id FROM task WHERE incidentId = :incident_id LIMIT 1'
            );
            $task->execute(['incident_id' => $id]);
            if ($task->fetchColumn()) {
                $this->db->rollBack();
                return ['This incident cannot be deleted because it has an assigned task.'];
            }

            $photo = $current['photo'];
            $stmt = $this->db->prepare(
                'DELETE FROM incident WHERE id = :id AND userId = :user_id AND status = :status'
            );
            $stmt->execute(['id' => $id, 'user_id' => $userId, 'status' => 'SUBMITTED']);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return ['Incident not found.'];
            }
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            error_log('Incident delete database operation failed.');
            return ['Unable to delete the incident. Please try again.'];
        }

        $this->removeStoredPhoto($photo);
        return [];
    }

    /**
     * Administrators alone may change status and priority.
     */
    public function updateByAdmin(int $id, array $data): array
    {
        $errors = $this->authorizeMutation($data, 'admin');
        if ($errors) {
            return $errors;
        }
        if ($id < 1) {
            return ['Incident not found.'];
        }

        $status = is_string($data['status'] ?? null) ? $data['status'] : '';
        $priority = is_string($data['priority'] ?? null) ? $data['priority'] : '';
        if (!in_array($status, self::STATUSES, true)) {
            return ['Choose a valid incident status.'];
        }
        if (!in_array($priority, self::PRIORITIES, true)) {
            return ['Choose a valid incident priority.'];
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT status, userId FROM incident WHERE id = :id FOR UPDATE'
            );
            $stmt->execute(['id' => $id]);
            $incidentRow = $stmt->fetch();
            if (!$incidentRow) {
                $this->db->rollBack();
                return ['Incident not found.'];
            }
            $currentStatus = (string) $incidentRow['status'];
            if (!$this->isValidTransition($currentStatus, $status)) {
                $this->db->rollBack();
                return ['That status transition is not allowed.'];
            }

            $update = $this->db->prepare(
                'UPDATE incident SET status = :status, priority = :priority WHERE id = :id'
            );
            $update->execute(['status' => $status, 'priority' => $priority, 'id' => $id]);
            if ($currentStatus !== $status) {
                $notification = $this->db->prepare(
                    'INSERT INTO incident_notification (incident_id, user_id, status)
                     VALUES (:incident_id, :user_id, :status)
                     ON DUPLICATE KEY UPDATE id = id'
                );
                $notification->execute([
                    'incident_id' => $id,
                    'user_id' => (int) $incidentRow['userId'],
                    'status' => $status,
                ]);
                // Integration with Green Rewards: +10 green points the first time
                // an incident is resolved (the RESOLVED notification is unique per incident).
                if ($status === 'RESOLVED' && $notification->rowCount() === 1) {
                    $points = $this->db->prepare('UPDATE users SET points = points + :p WHERE id = :u');
                    $points->execute(['p' => self::RESOLVED_POINTS, 'u' => (int) $incidentRow['userId']]);
                }
            }
            $this->db->commit();
        } catch (PDOException) {
            $this->rollbackIfNeeded();
            error_log('Incident administrator update or notification failed.');
            return ['Unable to update the incident and notify its owner. Apply the notification migration if needed, then try again.'];
        }

        return [];
    }

    /**
     * @return array{SUBMITTED: int, IN_PROGRESS: int, RESOLVED: int, REJECTED: int}
     */
    public function getStatusStats(): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT status, COUNT(*) AS total
                 FROM incident
                 WHERE status IN (:submitted, :in_progress, :resolved, :rejected)
                 GROUP BY status'
            );
            $stmt->execute([
                'submitted' => 'SUBMITTED',
                'in_progress' => 'IN_PROGRESS',
                'resolved' => 'RESOLVED',
                'rejected' => 'REJECTED',
            ]);
            $stats = array_fill_keys(self::STATUSES, 0);
            foreach ($stmt->fetchAll() as $row) {
                $stats[$row['status']] = (int) $row['total'];
            }

            return $stats;
        } catch (PDOException) {
            error_log('Incident status statistics query failed.');
            throw new RuntimeException('Unable to load incident statistics.');
        }
    }

    /**
     * @return array{
     *   summary: array{total: int, pending: int, inProgress: int, resolved: int, resolutionRate: float},
     *   byMonth: array<int, array{year: int, month: int, total: int}>,
     *   byCategory: array<int, array{categoryName: ?string, total: int}>,
     *   byStatus: array<int, array{label: string, total: int}>,
     *   byPriority: array<int, array{label: ?string, total: int}>
     * }
     */
    public function getAnalyticsData(): array
    {
        try {
            $summaryStmt = $this->db->prepare(
                'SELECT COUNT(*) AS total,
                        COALESCE(SUM(CASE WHEN status = :submitted THEN 1 ELSE 0 END), 0) AS pending,
                        COALESCE(SUM(CASE WHEN status = :in_progress THEN 1 ELSE 0 END), 0) AS in_progress,
                        COALESCE(SUM(CASE WHEN status = :resolved THEN 1 ELSE 0 END), 0) AS resolved
                 FROM incident'
            );
            $summaryStmt->execute([
                'submitted' => 'SUBMITTED',
                'in_progress' => 'IN_PROGRESS',
                'resolved' => 'RESOLVED',
            ]);
            $summaryRow = $summaryStmt->fetch();
            $total = (int) ($summaryRow['total'] ?? 0);
            $resolved = (int) ($summaryRow['resolved'] ?? 0);

            $monthStart = (new DateTimeImmutable('first day of this month 00:00:00'))->modify('-11 months');
            $monthEnd = $monthStart->modify('+12 months');
            $monthStmt = $this->db->prepare(
                'SELECT YEAR(createdAt) AS report_year, MONTH(createdAt) AS report_month, COUNT(*) AS total
                 FROM incident
                 WHERE createdAt >= :start_date AND createdAt < :end_date
                 GROUP BY YEAR(createdAt), MONTH(createdAt)'
            );
            $monthStmt->execute([
                'start_date' => $monthStart->format('Y-m-d H:i:s'),
                'end_date' => $monthEnd->format('Y-m-d H:i:s'),
            ]);
            $monthlyCounts = [];
            foreach ($monthStmt->fetchAll() as $row) {
                $key = (int) $row['report_year'] . '-' . (int) $row['report_month'];
                $monthlyCounts[$key] = (int) $row['total'];
            }

            $byMonth = [];
            for ($offset = 0; $offset < 12; $offset++) {
                $month = $monthStart->modify('+' . $offset . ' months');
                $year = (int) $month->format('Y');
                $monthNumber = (int) $month->format('n');
                $byMonth[] = [
                    'year' => $year,
                    'month' => $monthNumber,
                    'total' => $monthlyCounts[$year . '-' . $monthNumber] ?? 0,
                ];
            }

            $categoryStmt = $this->db->prepare(
                'SELECT c.name AS category_name, COUNT(*) AS total
                 FROM incident i
                 LEFT JOIN incident_category c ON c.id = i.category_id
                 GROUP BY c.id, c.name
                 ORDER BY total DESC, c.name ASC'
            );
            $categoryStmt->execute();

            $statusStmt = $this->db->prepare(
                'SELECT status AS label, COUNT(*) AS total
                 FROM incident
                 GROUP BY status
                 ORDER BY total DESC, status ASC'
            );
            $statusStmt->execute();

            $priorityStmt = $this->db->prepare(
                'SELECT priority AS label, COUNT(*) AS total
                 FROM incident
                 GROUP BY priority
                 ORDER BY total DESC, priority ASC'
            );
            $priorityStmt->execute();

            return [
                'summary' => [
                    'total' => $total,
                    'pending' => (int) ($summaryRow['pending'] ?? 0),
                    'inProgress' => (int) ($summaryRow['in_progress'] ?? 0),
                    'resolved' => $resolved,
                    'resolutionRate' => $total > 0 ? round($resolved * 100 / $total, 1) : 0.0,
                ],
                'byMonth' => $byMonth,
                'byCategory' => array_map(
                    static fn(array $row): array => [
                        'categoryName' => isset($row['category_name']) ? (string) $row['category_name'] : null,
                        'total' => (int) $row['total'],
                    ],
                    $categoryStmt->fetchAll()
                ),
                'byStatus' => array_map(
                    static fn(array $row): array => [
                        'label' => (string) $row['label'],
                        'total' => (int) $row['total'],
                    ],
                    $statusStmt->fetchAll()
                ),
                'byPriority' => array_map(
                    static fn(array $row): array => [
                        'label' => isset($row['label']) ? (string) $row['label'] : null,
                        'total' => (int) $row['total'],
                    ],
                    $priorityStmt->fetchAll()
                ),
            ];
        } catch (PDOException) {
            error_log('Urban reporting analytics query failed.');
            throw new RuntimeException('Unable to load urban reporting analytics.');
        }
    }

    private function authorizeMutation(array $data, string $role): array
    {
        if (!AuthController::hasRole($role)) {
            return ['You are not authorized to change incidents.'];
        }
        $token = $data['csrf_token'] ?? null;
        if (!is_string($token) || !$this->auth->verifyCsrfToken($token)) {
            return ['Invalid security token. Please try again.'];
        }

        return [];
    }

    /**
     * @return array{0: string[], 1: array{title: string, description: string, location: string, category_id: int, latitude: ?float, longitude: ?float}}
     */
    private function normalizeCitizenInput(array $data): array
    {
        $errors = [];
        $titleValue = $data['title'] ?? null;
        $descriptionValue = $data['description'] ?? null;
        $locationValue = $data['location'] ?? null;
        $categoryValue = $data['category_id'] ?? null;
        $latitudeValue = $data['latitude'] ?? '';
        $longitudeValue = $data['longitude'] ?? '';

        $title = is_string($titleValue) ? trim($titleValue) : '';
        $description = is_string($descriptionValue) ? trim($descriptionValue) : '';
        $location = is_string($locationValue) ? trim($locationValue) : '';

        $titleLength = mb_strlen($title, 'UTF-8');
        if ($titleLength < 5 || $titleLength > 150) {
            $errors[] = 'Title must be between 5 and 150 characters.';
        }
        if (mb_strlen($description, 'UTF-8') < 20) {
            $errors[] = 'Description must be at least 20 characters.';
        }
        if ($location === '' || mb_strlen($location, 'UTF-8') > 255) {
            $errors[] = 'Location is required and must not exceed 255 characters.';
        }

        $categoryId = is_string($categoryValue) || is_int($categoryValue)
            ? filter_var($categoryValue, FILTER_VALIDATE_INT)
            : false;
        if ($categoryId === false || $categoryId < 1) {
            $errors[] = 'Choose a valid incident category.';
            $categoryId = 0;
        }

        $latitude = $this->normalizeCoordinate($latitudeValue, -90, 90, 'Latitude', $errors);
        $longitude = $this->normalizeCoordinate($longitudeValue, -180, 180, 'Longitude', $errors);
        if (($latitude === null) !== ($longitude === null)) {
            $errors[] = 'Enter both latitude and longitude, or leave both empty.';
        }

        return [
            $errors,
            [
                'title' => $title,
                'description' => $description,
                'location' => $location,
                'category_id' => (int) $categoryId,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ],
        ];
    }

    private function normalizeCoordinate($value, float $minimum, float $maximum, string $label, array &$errors): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            $errors[] = $label . ' is invalid.';
            return null;
        }
        $normalized = trim((string) $value);
        if ($normalized === '' || !is_numeric($normalized)) {
            $errors[] = $label . ' must be a valid number.';
            return null;
        }
        $coordinate = (float) $normalized;
        if (!is_finite($coordinate) || $coordinate < $minimum || $coordinate > $maximum) {
            $errors[] = $label . ' is outside its valid range.';
            return null;
        }

        return $coordinate;
    }

    private function isValidTransition(string $current, string $next): bool
    {
        if (!in_array($current, self::STATUSES, true)) {
            return false;
        }
        if ($current === $next) {
            return true;
        }
        $transitions = [
            'SUBMITTED' => ['IN_PROGRESS', 'REJECTED'],
            'IN_PROGRESS' => ['RESOLVED', 'REJECTED'],
            'RESOLVED' => [],
            'REJECTED' => [],
        ];

        return in_array($next, $transitions[$current] ?? [], true);
    }

    private function activeCategoryExists(int $categoryId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM incident_category
             WHERE id = :id AND is_active = :is_active
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $categoryId, 'is_active' => 1]);

        return (bool) $stmt->fetchColumn();
    }

    private function userExists(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $userId]);
        } catch (PDOException) {
            error_log('Incident user verification query failed.');
            throw new RuntimeException('Unable to verify the incident reporter.');
        }

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array{status: string, photo: ?string}|null
     */
    private function lockOwnedIncident(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT status, photo FROM incident
             WHERE id = :id AND userId = :user_id
             LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function storeUploadedPhoto(array $file): array
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [[], null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)) {
            return [['The selected photo could not be uploaded.'], null];
        }

        $temporaryPath = $file['tmp_name'];
        $actualSize = is_uploaded_file($temporaryPath) ? filesize($temporaryPath) : false;
        if ($actualSize === false || $actualSize < 1 || $actualSize > 3 * 1024 * 1024) {
            return [['Photo size must be 3 MB or less.'], null];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporaryPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mime) || !isset($allowed[$mime])) {
            return [['Only JPG, PNG, and WEBP photos are allowed.'], null];
        }
        $imageInfo = @getimagesize($temporaryPath);
        if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime
            || ($imageInfo[0] * $imageInfo[1]) > 20000000) {
            return [['The uploaded file is not a supported image.'], null];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $destination = $this->uploadDirectory() . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            return [['Unable to save the uploaded photo.'], null];
        }

        return [[], $filename];
    }

    private function uploadDirectory(): string
    {
        $configured = getenv('SMARTLIVING_UPLOAD_DIR');
        if ($configured !== false && trim($configured) !== '') {
            $directory = trim($configured);
        } else {
            // Integrated project: private folder inside the project, closed to the web by
            // storage/.htaccess (photos are only sent through index.php?action=incident_photo).
            $directory = __DIR__ . '/../storage/incident_photos';
            if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
                throw new RuntimeException('Unable to create the private photo directory.');
            }
            $realDirectory = realpath($directory);
            if ($realDirectory === false || !is_file(__DIR__ . '/../storage/.htaccess')) {
                throw new RuntimeException('The private photo directory is not protected.');
            }
            return $realDirectory;
        }

        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the private photo directory.');
        }
        $realDirectory = realpath($directory);
        if ($realDirectory === false) {
            throw new RuntimeException('Unable to resolve the private photo directory.');
        }

        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $realDocumentRoot = is_string($documentRoot) && $documentRoot !== ''
            ? realpath($documentRoot)
            : false;
        if ($realDocumentRoot !== false) {
            $rootPrefix = rtrim(str_replace('/', DIRECTORY_SEPARATOR, $realDocumentRoot), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR;
            $directoryPrefix = rtrim(str_replace('/', DIRECTORY_SEPARATOR, $realDirectory), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR;
            if (stripos($directoryPrefix, $rootPrefix) === 0) {
                throw new RuntimeException('Photo storage must be outside the public document root.');
            }
        }

        return $realDirectory;
    }

    private function removeStoredPhoto(?string $filename): void
    {
        if ($filename === null || !preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
            return;
        }
        try {
            $path = $this->uploadDirectory() . DIRECTORY_SEPARATOR . $filename;
        } catch (RuntimeException) {
            error_log('Incident photo cleanup could not resolve private storage.');
            return;
        }
        if (is_file($path) && !unlink($path)) {
            error_log('Incident photo cleanup failed.');
        }
    }

    private function rollbackIfNeeded(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    /**
     * @return array<int, array{incident: Incident, categoryName: ?string, citizenName: string, username: string}>
     */
    private function mapRows(array $rows): array
    {
        return array_map(fn(array $row) => $this->mapRow($row), $rows);
    }

    /**
     * @return array{incident: Incident, categoryName: ?string, citizenName: string, username: string}
     */
    private function mapRow(array $row): array
    {
        $firstName = trim((string) ($row['first_name'] ?? ''));
        $lastName = trim((string) ($row['last_name'] ?? ''));
        $citizenName = trim($firstName . ' ' . $lastName);

        return [
            'incident' => Incident::fromArray($row),
            'categoryName' => isset($row['category_name']) ? (string) $row['category_name'] : null,
            'citizenName' => $citizenName !== '' ? $citizenName : (string) ($row['username'] ?? 'Unknown user'),
            'username' => (string) ($row['username'] ?? ''),
        ];
    }
}
