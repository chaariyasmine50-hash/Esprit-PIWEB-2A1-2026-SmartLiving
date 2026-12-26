<?php
/**
 * routes/green_events.php
 * Routing of the Green Events module (GreenEvent 1 --- * EventParticipation).
 * Included by index.php in its "default:" case. Returns true if it handled the action.
 * Uses the variables of index.php: $action, $isPost, $authController and the redirect() helper.
 */

require_once __DIR__ . '/../controllers/GreenEventController.php';
require_once __DIR__ . '/../controllers/EventParticipationController.php';

$eventController         = new GreenEventController($authController);
$participationController = new EventParticipationController($authController);
$categories              = GreenEventController::CATEGORIES;

switch ($action) {

    // =================================================================
    // FRONT OFFICE (citizen)
    // =================================================================

    // ---------------- list of upcoming events ----------------
    case 'events':
        AuthController::requireAuth();

        $q        = trim((string) ($_GET['q'] ?? ''));
        $category = (string) ($_GET['category'] ?? '');
        $events   = $eventController->search($q, $category, 'upcoming');
        $myEventIds = array_map(
            fn($p) => $p->getEventId(),
            array_filter($participationController->getByUser((int) $_SESSION['user_id']), fn($p) => $p->getStatus() !== 'cancelled')
        );
        $flash = AuthController::takeFlash();

        require __DIR__ . '/../views/events.php';
        return true;

    // ---------------- one event (details + register / my ticket) ----------------
    case 'event':
        AuthController::requireAuth();

        $event = $eventController->findById((int) ($_GET['id'] ?? 0));
        if (!$event) {
            AuthController::flash('error', 'This event does not exist.');
            redirect('events');
        }
        $myParticipation = $participationController->findForUser($event->getId(), (int) $_SESSION['user_id']);
        $maxTickets = EventParticipationController::MAX_TICKETS;
        $errors = [];
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/event.php';
        return true;

    // ---------------- register with a number of tickets ----------------
    case 'event_register':
        AuthController::requireAuth();

        $id = (int) ($_GET['id'] ?? 0);
        if (!$isPost) {
            redirect('event', '&id=' . $id);
        }
        $errors = $participationController->register($id, (int) $_SESSION['user_id'], $_POST);
        if (empty($errors)) {
            AuthController::flash('success', 'You are registered! Show your ticket code on the day of the event.');
            redirect('event', '&id=' . $id);
        }
        $event = $eventController->findById($id);
        if (!$event) {
            redirect('events');
        }
        $myParticipation = $participationController->findForUser($id, (int) $_SESSION['user_id']);
        $maxTickets = EventParticipationController::MAX_TICKETS;
        $flash = null;
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/event.php';
        return true;

    // ---------------- change the number of tickets of my registration ----------------
    case 'event_participation_update':
        AuthController::requireAuth();

        $p = $participationController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $p) {
            $errors = $participationController->update($p->getId(), (int) $_SESSION['user_id'], $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Your registration has been updated.' : $errors[0]);
        }
        if (($_POST['back'] ?? '') === 'my_tickets' || !$p) {
            redirect('my_tickets');
        }
        redirect('event', '&id=' . $p->getEventId());
        return true;

    // ---------------- cancel my registration ----------------
    case 'event_cancel':
        AuthController::requireAuth();

        $p = $participationController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost) {
            $errors = $participationController->cancel((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'], $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Your registration has been cancelled.' : $errors[0]);
        }
        if (($_POST['back'] ?? '') === 'my_tickets' || !$p) {
            redirect('my_tickets');
        }
        redirect('event', '&id=' . $p->getEventId());
        return true;

    // ---------------- my tickets ----------------
    case 'my_tickets':
        AuthController::requireAuth();

        $participations = $participationController->getByUser((int) $_SESSION['user_id']);
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/my_tickets.php';
        return true;

    // =================================================================
    // BACK OFFICE (admin)
    // =================================================================

    // ---------------- events list ----------------
    case 'admin_events':
        AuthController::requireRole('admin');

        $user     = $authController->findById((int) $_SESSION['user_id']);
        $q        = trim((string) ($_GET['q'] ?? ''));
        $category = (string) ($_GET['category'] ?? '');
        $when     = in_array($_GET['when'] ?? '', ['upcoming', 'past', 'all'], true) ? $_GET['when'] : 'all';
        $events   = $eventController->search($q, $category, $when, true);
        $stats    = $eventController->getStats();
        $flash    = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/admin_events.php';
        return true;

    // ---------------- create event ----------------
    case 'admin_event_create':
        AuthController::requireRole('admin');

        $user = $authController->findById((int) $_SESSION['user_id']);
        $editEvent = null;
        $errors = [];
        $old = ['category' => 'cleanup', 'capacity' => '30', 'points' => '20'];

        if ($isPost) {
            $errors = $eventController->create($_POST, (int) $_SESSION['user_id']);
            if (empty($errors)) {
                AuthController::flash('success', 'The event has been created.');
                redirect('admin_events');
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_event_form.php';
        return true;

    // ---------------- edit event (incl. cancel it) ----------------
    case 'admin_event_edit':
        AuthController::requireRole('admin');

        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = (int) ($_GET['id'] ?? 0);
        $editEvent = $eventController->findById($id);
        if (!$editEvent) {
            AuthController::flash('error', 'Event not found.');
            redirect('admin_events');
        }
        $errors = [];
        $old = [
            'title'       => $editEvent->getTitle(),
            'description' => $editEvent->getDescription(),
            'category'    => $editEvent->getCategory(),
            'location'    => $editEvent->getLocation(),
            'event_date'  => date('Y-m-d\TH:i', strtotime($editEvent->getEventDate())),
            'capacity'    => (string) $editEvent->getCapacity(),
            'points'      => (string) $editEvent->getPoints(),
            'status'      => $editEvent->getStatus(),
        ];
        if ($isPost) {
            $errors = $eventController->update($id, $_POST);
            if (empty($errors)) {
                AuthController::flash('success', 'The event has been updated.');
                redirect('admin_events');
            }
            $old = array_merge($old, $_POST);
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_event_form.php';
        return true;

    // ---------------- delete event ----------------
    case 'admin_event_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $eventController->delete((int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The event has been deleted.' : $errors[0]);
        }
        redirect('admin_events');
        return true;

    // ---------------- participants of an event ----------------
    case 'admin_participants':
        AuthController::requireRole('admin');

        $user  = $authController->findById((int) $_SESSION['user_id']);
        $event = $eventController->findById((int) ($_GET['id'] ?? 0));
        if (!$event) {
            AuthController::flash('error', 'Event not found.');
            redirect('admin_events');
        }
        $status = (string) ($_GET['status'] ?? '');
        $participants = $participationController->getByEvent($event->getId(), $status);
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/admin_participants.php';
        return true;

    // ---------------- attendance: present / undo (gives or takes back green points) ----------------
    case 'admin_attendance':
        AuthController::requireRole('admin');

        $p = $participationController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $p) {
            $present = ($_POST['attended'] ?? '') === '1';
            $errors = $participationController->setAttendance($p->getId(), $present, $_POST);
            AuthController::flash(
                empty($errors) ? 'success' : 'error',
                empty($errors) ? ($present ? $p->getUserName() . ' earned ' . $p->getEventPoints() . ' green points.' : 'Attendance undone, points taken back.') : $errors[0]
            );
        }
        redirect($p ? 'admin_participants' : 'admin_events', $p ? '&id=' . $p->getEventId() : '');
        return true;

    // ---------------- admin cancels a registration ----------------
    case 'admin_participation_cancel':
        AuthController::requireRole('admin');

        $p = $participationController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $p) {
            $errors = $participationController->adminCancel($p->getId(), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The registration has been cancelled.' : $errors[0]);
        }
        redirect($p ? 'admin_participants' : 'admin_events', $p ? '&id=' . $p->getEventId() : '');
        return true;
}

return false; // not an action of this module
