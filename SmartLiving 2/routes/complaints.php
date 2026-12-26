<?php
/**
 * routes/complaints.php
 * Routing of the Complaints module (Complaint 1 --- 1..* Response).
 * Included by index.php in its "default:" case. Returns true if it handled the action.
 * Uses the variables of index.php: $action, $isPost, $authController and the redirect() helper.
 */

require_once __DIR__ . '/../controllers/ComplaintController.php';
require_once __DIR__ . '/../controllers/ResponseController.php';

$complaintController = new ComplaintController($authController);
$responseController  = new ResponseController($authController);
$categories = ComplaintController::CATEGORIES;
$statuses   = ComplaintController::STATUSES;
$priorities = ComplaintController::PRIORITIES;

switch ($action) {

    // =================================================================
    // FRONT OFFICE (citizen)
    // =================================================================

    // ---------------- my complaints ----------------
    case 'complaints':
        AuthController::requireAuth();

        $userId     = (int) $_SESSION['user_id'];
        $status     = (string) ($_GET['status'] ?? '');
        $complaints = $complaintController->search('', $status, '', '', $userId);
        $stats      = $complaintController->getStats($userId);
        $canCreate  = $complaintController->countActiveForUser($userId) < ComplaintController::MAX_ACTIVE;
        $flash      = AuthController::takeFlash();

        require __DIR__ . '/../views/complaints.php';
        return true;

    // ---------------- new complaint ----------------
    case 'complaint_create':
        AuthController::requireAuth();

        $editComplaint = null;
        $errors = [];
        $old = ['category' => ''];
        if ($isPost) {
            [$errors, $newId] = $complaintController->create($_POST, (int) $_SESSION['user_id']);
            if (empty($errors)) {
                AuthController::flash('success', 'Your complaint has been sent. You will be notified here when the municipality answers.');
                redirect('complaint', '&id=' . $newId);
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/complaint_form.php';
        return true;

    // ---------------- one complaint + its responses ----------------
    case 'complaint':
        AuthController::requireAuth();

        $complaint = $complaintController->findById((int) ($_GET['id'] ?? 0));
        if (!$complaint || $complaint->getUserId() !== (int) $_SESSION['user_id']) {
            AuthController::flash('error', 'This complaint does not exist.');
            redirect('complaints');
        }
        $responses = $responseController->getByComplaint($complaint->getId());
        $errors = [];
        $old = [];
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/complaint.php';
        return true;

    // ---------------- edit (only while nobody answered) ----------------
    case 'complaint_edit':
        AuthController::requireAuth();

        $id = (int) ($_GET['id'] ?? 0);
        $editComplaint = $complaintController->findById($id);
        if (!$editComplaint || $editComplaint->getUserId() !== (int) $_SESSION['user_id']) {
            AuthController::flash('error', 'This complaint does not exist.');
            redirect('complaints');
        }
        if (!$editComplaint->isEditableByCitizen()) {
            AuthController::flash('error', 'The municipality is already working on this complaint: it cannot be changed anymore.');
            redirect('complaint', '&id=' . $id);
        }
        $errors = [];
        $old = [
            'subject'     => $editComplaint->getSubject(),
            'description' => $editComplaint->getDescription(),
            'category'    => $editComplaint->getCategory(),
            'location'    => (string) $editComplaint->getLocation(),
        ];
        if ($isPost) {
            $errors = $complaintController->update($id, (int) $_SESSION['user_id'], $_POST);
            if (empty($errors)) {
                AuthController::flash('success', 'Your complaint has been updated.');
                redirect('complaint', '&id=' . $id);
            }
            $old = array_merge($old, $_POST);
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/complaint_form.php';
        return true;

    // ---------------- delete (only while nobody answered) ----------------
    case 'complaint_delete':
        AuthController::requireAuth();
        if ($isPost) {
            $errors = $complaintController->deleteByCitizen((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id'], $_POST);
            if (!empty($errors)) {
                AuthController::flash('error', $errors[0]);
                redirect('complaint', '&id=' . (int) ($_POST['id'] ?? 0));
            }
            AuthController::flash('success', 'Your complaint has been deleted.');
        }
        redirect('complaints');
        return true;

    // ---------------- citizen replies in the thread ----------------
    case 'complaint_reply':
        AuthController::requireAuth();

        $id = (int) ($_GET['id'] ?? 0);
        if (!$isPost) {
            redirect('complaint', '&id=' . $id);
        }
        $errors = $responseController->citizenReply($id, (int) $_SESSION['user_id'], $_POST);
        if (empty($errors)) {
            AuthController::flash('success', 'Your message has been sent.');
            redirect('complaint', '&id=' . $id);
        }
        $complaint = $complaintController->findById($id);
        if (!$complaint || $complaint->getUserId() !== (int) $_SESSION['user_id']) {
            redirect('complaints');
        }
        $responses = $responseController->getByComplaint($id);
        $old = $_POST;
        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/complaint.php';
        return true;

    // ---------------- citizen rates the answer (closes the complaint) ----------------
    case 'complaint_rate':
        AuthController::requireAuth();

        $id = (int) ($_GET['id'] ?? 0);
        if ($isPost) {
            $errors = $complaintController->rate($id, (int) $_SESSION['user_id'], $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'Thank you for your feedback! The complaint is now closed.' : $errors[0]);
        }
        redirect('complaint', '&id=' . $id);
        return true;

    // =================================================================
    // BACK OFFICE (admin)
    // =================================================================

    // ---------------- all complaints ----------------
    case 'admin_complaints':
        AuthController::requireRole('admin');

        $user       = $authController->findById((int) $_SESSION['user_id']);
        $q          = trim((string) ($_GET['q'] ?? ''));
        $status     = (string) ($_GET['status'] ?? '');
        $category   = (string) ($_GET['category'] ?? '');
        $priority   = (string) ($_GET['priority'] ?? '');
        $complaints = $complaintController->search($q, $status, $category, $priority);
        $stats      = $complaintController->getStats();
        $flash      = AuthController::takeFlash();
        $csrfToken  = $authController->getCsrfToken();

        require __DIR__ . '/../views/admin_complaints.php';
        return true;

    // ---------------- one complaint: thread + answer + status ----------------
    case 'admin_complaint':
        AuthController::requireRole('admin');

        $user      = $authController->findById((int) $_SESSION['user_id']);
        $complaint = $complaintController->findById((int) ($_GET['id'] ?? 0));
        if (!$complaint) {
            AuthController::flash('error', 'Complaint not found.');
            redirect('admin_complaints');
        }
        $responses = $responseController->getByComplaint($complaint->getId());
        $errors = [];
        $old = [];
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/../views/admin_complaint.php';
        return true;

    // ---------------- admin answers ----------------
    case 'admin_complaint_respond':
        AuthController::requireRole('admin');

        $id = (int) ($_GET['id'] ?? 0);
        if (!$isPost) {
            redirect('admin_complaint', '&id=' . $id);
        }
        $errors = $responseController->adminRespond($id, (int) $_SESSION['user_id'], $_POST);
        if (empty($errors)) {
            $final = ($_POST['is_final'] ?? '') === '1';
            AuthController::flash('success', $final ? 'Final answer sent: the complaint is now resolved.' : 'Your answer has been sent to the citizen.');
            redirect('admin_complaint', '&id=' . $id);
        }
        $user      = $authController->findById((int) $_SESSION['user_id']);
        $complaint = $complaintController->findById($id);
        if (!$complaint) {
            redirect('admin_complaints');
        }
        $responses = $responseController->getByComplaint($id);
        $old = $_POST;
        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/../views/admin_complaint.php';
        return true;

    // ---------------- admin changes status / priority ----------------
    case 'admin_complaint_update':
        AuthController::requireRole('admin');

        $id = (int) ($_GET['id'] ?? 0);
        if ($isPost) {
            $errors = $complaintController->adminUpdate($id, $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The complaint has been updated.' : $errors[0]);
        }
        redirect('admin_complaint', '&id=' . $id);
        return true;

    // ---------------- admin edits one of his responses ----------------
    case 'admin_response_update':
        AuthController::requireRole('admin');

        $r = $responseController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $r) {
            $errors = $responseController->adminUpdate($r->getId(), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The message has been updated.' : $errors[0]);
        }
        redirect($r ? 'admin_complaint' : 'admin_complaints', $r ? '&id=' . $r->getComplaintId() : '');
        return true;

    // ---------------- admin deletes one response ----------------
    case 'admin_response_delete':
        AuthController::requireRole('admin');

        $r = $responseController->findById((int) ($_POST['id'] ?? 0));
        if ($isPost && $r) {
            $errors = $responseController->adminDelete($r->getId(), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The response has been deleted.' : $errors[0]);
        }
        redirect($r ? 'admin_complaint' : 'admin_complaints', $r ? '&id=' . $r->getComplaintId() : '');
        return true;

    // ---------------- admin deletes a complaint ----------------
    case 'admin_complaint_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $complaintController->adminDelete((int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The complaint and its responses have been deleted.' : $errors[0]);
        }
        redirect('admin_complaints');
        return true;
}

return false; // not an action of this module
