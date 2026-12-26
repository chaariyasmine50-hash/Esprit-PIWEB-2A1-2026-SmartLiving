<?php
/**
 * routes/incidents.php - Module Urban Reporting (Ahmed Rtemi):
 * IncidentCategory 1-* Incident 1-* Task, photos, map, duplicate detection,
 * priority recommendation, notifications, analytics.
 * Included by index.php ("default:"). Returns true if it handled the action.
 */

require_once __DIR__ . '/../services/I18n.php';
// Same language as the rest of the site (EN / FR / AR switcher at the top)
$_SESSION['locale'] = current_lang();
I18n::initialize();
require_once __DIR__ . '/../controllers/IncidentCategoryController.php';
require_once __DIR__ . '/../controllers/IncidentController.php';
require_once __DIR__ . '/../controllers/TaskController.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

$incidentCategoryController = new IncidentCategoryController($authController);
$incidentController = new IncidentController($authController);
$taskController = new TaskController($authController);
$notificationController = new NotificationController($authController);

switch ($action) {
    case 'incident_categories':
        AuthController::requireAuth();
        $categories = $incidentCategoryController->findActive();
        $flash = AuthController::takeFlash();
        require __DIR__ . '/../views/incident_categories.php';
        return true;

    // ---------------- URBAN REPORTING (frontoffice) ----------------
    case 'incidents':
        AuthController::requireAuth();
        $incidents = $incidentController->findAllForUser((int) $_SESSION['user_id']);
        $csrfToken = $authController->getCsrfToken();
        $flash = AuthController::takeFlash();
        require __DIR__ . '/../views/incidents.php';
        return true;

    case 'notification_unread_count':
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        if (!AuthController::hasRole('user')) {
            http_response_code(403);
            echo json_encode(['error' => 'You are not authorized to access these notifications.'], JSON_THROW_ON_ERROR);
            exit;
        }
        try {
            $unreadCount = $notificationController->countUnreadForUser((int) $_SESSION['user_id']);
            echo json_encode(['count' => $unreadCount], JSON_THROW_ON_ERROR);
        } catch (RuntimeException) {
            http_response_code(503);
            echo json_encode(
                ['error' => 'Unable to load notification count.'],
                JSON_THROW_ON_ERROR
            );
        }
        exit;

    case 'notifications':
        AuthController::requireRole('user');
        $notificationError = null;
        try {
            $notifications = $notificationController->findForUser((int) $_SESSION['user_id']);
        } catch (RuntimeException) {
            $notifications = [];
            $notificationError = 'Unable to load notifications.';
        }
        $csrfToken = $authController->getCsrfToken();
        $flash = AuthController::takeFlash();
        require __DIR__ . '/../views/notifications.php';
        return true;

    case 'notification_mark_read':
        AuthController::requireRole('user');
        if (!$isPost) {
            AuthController::flash('error', 'Invalid request method.');
            redirect('notifications');
        }
        $rawNotificationId = $_POST['id'] ?? null;
        $notificationId = is_string($rawNotificationId)
            ? filter_var($rawNotificationId, FILTER_VALIDATE_INT)
            : false;
        $errors = $notificationController->markAsRead(
            $notificationId === false ? 0 : (int) $notificationId,
            (int) $_SESSION['user_id'],
            $_POST
        );
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'Notification marked as read.'
        );
        redirect('notifications');
        return true;

    case 'incident_create':
        AuthController::requireRole('user');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $categories = $incidentCategoryController->findActive();
        $errors = [];
        $old = [];
        $duplicateWarning = false;
        $duplicatePhotoWasSelected = false;

        if ($isPost) {
            $photo = $_FILES['photo'] ?? [];
            $confirmedDuplicate = is_string($_POST['confirm_duplicate'] ?? null)
                && $_POST['confirm_duplicate'] === '1';
            $result = $incidentController->create(
                $_POST,
                $photo,
                (int) $_SESSION['user_id'],
                $confirmedDuplicate
            );
            $errors = $result['errors'];
            $duplicateWarning = $result['potentialDuplicate'];
            if (!$errors && !$duplicateWarning) {
                AuthController::flash('success', 'Your incident has been submitted.');
                redirect('incidents');
            }
            $duplicatePhotoWasSelected = $duplicateWarning
                && (($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK);
            $old = $_POST;
        }

        $editIncident = null;
        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/incident_form.php';
        return true;

    case 'incident_edit':
        AuthController::requireRole('user');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $record = $incidentController->findById(
            $id === false ? 0 : (int) $id,
            (int) $_SESSION['user_id']
        );
        if (!$record || $record['incident']->getStatus() !== 'SUBMITTED') {
            AuthController::flash('error', 'Only your submitted incidents can be edited.');
            redirect('incidents');
        }

        $editIncident = $record['incident'];
        $categories = $incidentCategoryController->findActive();
        $errors = [];
        $old = [];
        if ($isPost) {
            $errors = $incidentController->updateOwn(
                $editIncident->getId(),
                $_POST,
                $_FILES['photo'] ?? [],
                (int) $_SESSION['user_id']
            );
            if (!$errors) {
                AuthController::flash('success', 'Your incident has been updated.');
                redirect('incident_show', '&id=' . $editIncident->getId());
            }
            $old = $_POST;
        }

        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/incident_form.php';
        return true;

    case 'incident_show':
        AuthController::requireAuth();
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $isAdmin = AuthController::hasRole('admin');
        $record = $incidentController->findById(
            $id === false ? 0 : (int) $id,
            $isAdmin ? null : (int) $_SESSION['user_id'],
            $isAdmin
        );
        if (!$record) {
            http_response_code(404);
            $title = 'Incident not found';
            $content = '<section class="block"><div class="container narrow"><h1>Incident not found</h1><p class="muted">This incident is unavailable.</p></div></section>';
            require __DIR__ . '/../views/layout.php';
            return true;
        }
        $user = $authController->findById((int) $_SESSION['user_id']);
        $incident = $record['incident'];
        $canEdit = !$isAdmin && $incident->getUserId() === (int) $_SESSION['user_id']
            && $incident->getStatus() === 'SUBMITTED';
        $tasks = $taskController->findForIncident(
            $incident->getId(),
            $isAdmin ? null : (int) $_SESSION['user_id'],
            $isAdmin
        );
        $csrfToken = $authController->getCsrfToken();
        $flash = AuthController::takeFlash();
        $errors = [];
        require __DIR__ . '/../views/incident_detail.php';
        return true;

    case 'task_create':
        AuthController::requireRole('admin');
        $rawIncidentId = $_GET['incident_id'] ?? null;
        $incidentId = is_string($rawIncidentId) ? filter_var($rawIncidentId, FILTER_VALIDATE_INT) : false;
        $record = $incidentId === false ? null : $incidentController->findById((int) $incidentId, null, true);
        if (!$record) {
            http_response_code(404);
            redirect('admin_incidents');
        }

        $user = $authController->findById((int) $_SESSION['user_id']);
        $incident = $record['incident'];
        $task = null;
        if ($isPost) {
            $errors = $taskController->create($incident->getId(), $_POST);
            AuthController::flash(
                $errors ? 'error' : 'success',
                $errors ? $errors[0] : 'The task has been added.'
            );
            redirect('incident_show', '&id=' . $incident->getId());
        }

        $errors = [];
        $old = [];
        $csrfToken = $authController->getCsrfToken();
        $flash = null;
        require __DIR__ . '/../views/task_form.php';
        return true;

    case 'task_edit':
        AuthController::requireRole('admin');
        $rawIncidentId = $_GET['incident_id'] ?? null;
        $rawTaskId = $_GET['id'] ?? null;
        $incidentId = is_string($rawIncidentId) ? filter_var($rawIncidentId, FILTER_VALIDATE_INT) : false;
        $taskId = is_string($rawTaskId) ? filter_var($rawTaskId, FILTER_VALIDATE_INT) : false;
        $record = $incidentId === false ? null : $incidentController->findById((int) $incidentId, null, true);
        if (!$record) {
            http_response_code(404);
            redirect('admin_incidents');
        }
        $incident = $record['incident'];
        $task = $taskId === false
            ? null
            : $taskController->findByIdForIncident((int) $taskId, $incident->getId());
        if (!$task) {
            AuthController::flash('error', 'Task not found for this incident.');
            redirect('incident_show', '&id=' . $incident->getId());
        }

        $user = $authController->findById((int) $_SESSION['user_id']);
        if ($isPost) {
            $errors = $taskController->update($task->getId(), $incident->getId(), $_POST);
            AuthController::flash(
                $errors ? 'error' : 'success',
                $errors ? $errors[0] : 'The task has been updated.'
            );
            redirect('incident_show', '&id=' . $incident->getId());
        }

        $errors = [];
        $old = [];
        $csrfToken = $authController->getCsrfToken();
        $flash = null;
        require __DIR__ . '/../views/task_form.php';
        return true;

    case 'task_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            AuthController::flash('error', 'Invalid request method.');
            redirect('admin_incidents');
        }
        $rawIncidentId = $_POST['incident_id'] ?? null;
        $rawTaskId = $_POST['id'] ?? null;
        $incidentId = is_string($rawIncidentId) ? filter_var($rawIncidentId, FILTER_VALIDATE_INT) : false;
        $taskId = is_string($rawTaskId) ? filter_var($rawTaskId, FILTER_VALIDATE_INT) : false;
        $incident = $incidentId === false
            ? null
            : $incidentController->findById((int) $incidentId, null, true);
        if (!$incident) {
            AuthController::flash('error', 'Incident not found.');
            redirect('admin_incidents');
        }

        $errors = $taskController->delete(
            $taskId === false ? 0 : (int) $taskId,
            $incident['incident']->getId(),
            $_POST
        );
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'The task has been deleted.'
        );
        redirect('incident_show', '&id=' . $incident['incident']->getId());
        return true;

    case 'incident_delete':
        AuthController::requireRole('user');
        if (!$isPost) {
            AuthController::flash('error', 'Invalid request method.');
            redirect('incidents');
        }
        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $errors = $incidentController->deleteOwn(
            $id === false ? 0 : (int) $id,
            $_POST,
            (int) $_SESSION['user_id']
        );
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'Your incident has been deleted.'
        );
        redirect('incidents');
        return true;

    case 'incident_photo':
        AuthController::requireAuth();
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $isAdmin = AuthController::hasRole('admin');
        $photo = $incidentController->getAuthorizedPhoto(
            $id === false ? 0 : (int) $id,
            $isAdmin ? null : (int) $_SESSION['user_id'],
            $isAdmin
        );
        if ($photo === null) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $photo['mime']);
        header('Content-Length: ' . $photo['size']);
        header('Content-Disposition: inline; filename="incident-photo"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($photo['path']);
        exit;

    case 'incident_geocode':
        AuthController::requireRole('user');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        if (!$isPost) {
            http_response_code(405);
            header('Allow: POST');
            echo json_encode(['error' => 'Use POST for address lookup.']);
            exit;
        }
        if (!$authController->verifyCsrfToken(
            is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null
        )) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid security token.']);
            exit;
        }

        require_once __DIR__ . '/../services/NominatimReverseGeocoder.php';
        try {
            $geocoder = new NominatimReverseGeocoder(I18n::locale());
            $address = $geocoder->reverse(
                $_POST['latitude'] ?? null,
                $_POST['longitude'] ?? null
            );
            echo json_encode(['address' => $address], JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException) {
            http_response_code(422);
            echo json_encode(['error' => 'Choose valid map coordinates.']);
        } catch (RuntimeException) {
            http_response_code(503);
            echo json_encode(['error' => 'Address lookup is temporarily unavailable.']);
        }
        exit;

    // ---------------- MY PROFILE: read + update (frontoffice) ----------------

    case 'admin_analytics':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $incidentAnalytics = $incidentController->getAnalyticsData();
        $taskAnalytics = $taskController->getAnalyticsStats();
        $totalUsers = $authController->countAllUsers();
        require __DIR__ . '/../views/admin_analytics.php';
        return true;

    // ---------------- ADMIN: INCIDENT CATEGORIES ----------------
    case 'admin_incident_categories':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $categories = $incidentCategoryController->findAll();
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_incident_categories.php';
        return true;

    case 'admin_incident_map':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $filters = [
            'category_id' => is_string($_GET['category_id'] ?? null) ? $_GET['category_id'] : '',
            'priority' => is_string($_GET['priority'] ?? null) ? $_GET['priority'] : '',
            'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
        ];
        $categoryId = $filters['category_id'] !== ''
            ? filter_var($filters['category_id'], FILTER_VALIDATE_INT)
            : false;
        if ($filters['category_id'] !== '' && ($categoryId === false || $categoryId < 1)) {
            $filters['category_id'] = '';
        }
        if ($filters['priority'] !== ''
            && !in_array($filters['priority'], IncidentController::PRIORITIES, true)) {
            $filters['priority'] = '';
        }
        if ($filters['status'] !== ''
            && !in_array($filters['status'], IncidentController::STATUSES, true)) {
            $filters['status'] = '';
        }
        $categories = $incidentCategoryController->findAll();
        $mapIncidents = $incidentController->findMapIncidents($filters);
        $mapIncidentsJson = json_encode(
            $mapIncidents,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
        $includeCityIncidentMap = true;
        require __DIR__ . '/../views/admin_city_incident_map.php';
        return true;

    // ---------------- ADMIN: INCIDENT MANAGEMENT ----------------
    case 'admin_incidents':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $filters = [
            'q' => is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '',
            'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
            'category_id' => is_string($_GET['category_id'] ?? null) ? $_GET['category_id'] : '',
        ];
        if ($filters['status'] !== '' && !in_array($filters['status'], IncidentController::STATUSES, true)) {
            $filters['status'] = '';
        }
        $incidents = $incidentController->findAllAdmin($filters);
        $categories = $incidentCategoryController->findAll();
        $stats = $incidentController->getStatusStats();
        $csrfToken = $authController->getCsrfToken();
        $flash = AuthController::takeFlash();
        require __DIR__ . '/../views/admin_incidents.php';
        return true;

    case 'admin_incident_update':
        AuthController::requireRole('admin');
        if (!$isPost) {
            AuthController::flash('error', 'Invalid request method.');
            redirect('admin_incidents');
        }
        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $errors = $incidentController->updateByAdmin($id === false ? 0 : (int) $id, $_POST);
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'The incident has been updated.'
        );
        redirect('admin_incidents');
        return true;

    case 'admin_category_create':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $errors = [];
        $old = ['is_active' => '1'];
        $editCategory = null;

        if ($isPost) {
            $errors = $incidentCategoryController->create($_POST);
            if (!$errors) {
                AuthController::flash('success', 'The category has been created.');
                redirect('admin_incident_categories');
            }
            $old = $_POST;
        }

        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_incident_category_form.php';
        return true;

    case 'admin_category_edit':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $rawId = $_GET['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $editCategory = $incidentCategoryController->findById($id === false ? 0 : (int) $id);
        if (!$editCategory) {
            AuthController::flash('error', 'Category not found.');
            redirect('admin_incident_categories');
        }

        $errors = [];
        $old = [
            'name' => $editCategory->getName(),
            'description' => $editCategory->getDescription() ?? '',
            'is_active' => $editCategory->getIsActive() ? '1' : '0',
        ];

        if ($isPost) {
            $errors = $incidentCategoryController->update($editCategory->getId(), $_POST);
            if (!$errors) {
                AuthController::flash('success', 'The category has been updated.');
                redirect('admin_incident_categories');
            }
            $old = $_POST;
        }

        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_incident_category_form.php';
        return true;

    case 'admin_category_toggle':
        AuthController::requireRole('admin');
        if (!$isPost) {
            redirect('admin_incident_categories');
        }

        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $category = $incidentCategoryController->findById($id === false ? 0 : (int) $id);
        if (!$category) {
            $errors = ['Category not found.'];
        } else {
            $errors = $incidentCategoryController->update($category->getId(), [
                'csrf_token' => $_POST['csrf_token'] ?? null,
                'name' => $category->getName(),
                'description' => $category->getDescription() ?? '',
                'is_active' => $_POST['is_active'] ?? null,
            ]);
        }
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'The category status has been updated.'
        );
        redirect('admin_incident_categories');
        return true;

    case 'admin_category_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            AuthController::flash('error', 'Invalid request method.');
            redirect('admin_incident_categories');
        }

        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;
        $errors = $incidentCategoryController->delete(
            $id === false ? 0 : (int) $id,
            $_POST
        );
        AuthController::flash(
            $errors ? 'error' : 'success',
            $errors ? $errors[0] : 'The category has been deleted.'
        );
        redirect('admin_incident_categories');
        return true;

    // ---------------- ADMIN: USERS LIST (read + search + filters) ----------------
}

return false;
