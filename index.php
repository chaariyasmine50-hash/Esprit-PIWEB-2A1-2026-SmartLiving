<?php
declare(strict_types=1);


set_exception_handler(function (Throwable $e): void {
    http_response_code(500);
    $hint = $e instanceof PDOException
        ? 'Database problem: check that MySQL is started in XAMPP and that <b>smartliving.sql</b> was imported in phpMyAdmin (tab SQL).'
        : 'Unexpected error.';
    echo '<div style="font-family:system-ui,Arial;max-width:720px;margin:60px auto;padding:24px;border:1px solid #F8C9C9;background:#FDECEC;border-radius:14px;color:#7F1D1D">'
        . '<h2 style="margin:0 0 10px">Smart Living - server error</h2>'
        . '<p>' . $hint . '</p>'
        . '<p style="font-family:monospace;font-size:13px;background:#fff;padding:10px;border-radius:8px">'
        . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p></div>';
});


ini_set('session.use_strict_mode', '1');   
ini_set('session.cookie_httponly', '1');   
ini_set('session.cookie_samesite', 'Lax'); 

session_start();


$sessionLifetime = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();


header('X-Frame-Options: DENY');                 
header('X-Content-Type-Options: nosniff');       
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'"); // limits XSS


require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';

$authController = new AuthController();
$userController = new UserController($authController);


if (AuthController::isAuthenticated()) {
    $current = $authController->findById((int) $_SESSION['user_id']);
    if (!$current || $current->getStatus() === 'suspended') {
        $authController->logout();
        header('Location: index.php?action=login');
        exit;
    }
    $_SESSION['role']     = $current->getRole();
    $_SESSION['username'] = $current->getUsername();
}


function redirect(string $action, string $extra = ''): void
{
    header('Location: index.php?action=' . $action . $extra);
    exit;
}


$action = $_GET['action'] ?? 'home';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

switch ($action) {

    
    case 'home':
        if (AuthController::isAuthenticated()) {
            redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard');
        }
        redirect('login');
        break;

    
    case 'register':
        if (AuthController::isAuthenticated()) {
            redirect('dashboard');
        }
        $errors = [];
        $old = [];

        if ($isPost) {
            $errors = $authController->register($_POST);
            $old = [
                'first_name' => $_POST['first_name'] ?? '',
                'last_name'  => $_POST['last_name'] ?? '',
                'username'   => $_POST['username'] ?? '',
                'email'      => $_POST['email'] ?? '',
            ];

            if (empty($errors)) {
                redirect('login', '&registered=1');
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/register.php';
        break;

    
    case 'login':
        if (AuthController::isAuthenticated()) {
            redirect('dashboard');
        }
        $errors = [];
        $old = [];

        if ($isPost) {
            $errors = $authController->login($_POST);
            $old = ['email' => $_POST['email'] ?? ''];

            if (empty($errors)) {
                redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard');
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/login.php';
        break;

    
    case 'logout':
        $authController->logout();
        redirect('login');
        break;

    
    case 'dashboard':
        AuthController::requireAuth();

        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user || $user->getStatus() === 'suspended') {
            $authController->logout();
            redirect('login');
        }
        $flash = AuthController::takeFlash();
        require __DIR__ . '/views/user_space.php';
        break;

    
    case 'profile':
        AuthController::requireAuth();

        $id = (int) $_SESSION['user_id'];
        $errors = [];
        $passwordErrors = [];
        $deleteErrors = [];

        if ($isPost) {
            $errors = $userController->update($id, $_POST, false);
            if (empty($errors)) {
                AuthController::flash('success', 'Your profile has been updated.');
                redirect('profile');
            }
        }
        $user = $userController->findById($id);
        if (!$user) {
            $authController->logout();
            redirect('login');
        }
        $old = $isPost ? $_POST : [];
        $flash = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    
    case 'password':
        AuthController::requireAuth();
        if (!$isPost) {
            redirect('profile');
        }
        $id = (int) $_SESSION['user_id'];
        $passwordErrors = $userController->changePassword($id, $_POST);
        if (empty($passwordErrors)) {
            AuthController::flash('success', 'Your password has been changed.');
            redirect('profile');
        }
        $errors = [];
        $deleteErrors = [];
        $user = $userController->findById($id);
        $old = [];
        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    
    case 'account_delete':
        AuthController::requireAuth();
        if (!$isPost) {
            redirect('profile');
        }
        $id = (int) $_SESSION['user_id'];
        $deleteErrors = $userController->deleteOwnAccount($id, $_POST);
        if (empty($deleteErrors)) {
            $authController->logout();
            redirect('login', '&deleted=1');
        }
        $errors = [];
        $passwordErrors = [];
        $user = $userController->findById($id);
        $old = [];
        $flash = null;
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/profile.php';
        break;

    
    case 'admin':
        AuthController::requireRole('admin');

        $user         = $authController->findById((int) $_SESSION['user_id']);
        $allUsers     = $authController->getAllUsers();
        $latestUsers  = $userController->latest(5);
        $totalUsers   = $authController->countAllUsers();
        $totalAdmins  = $authController->countByRole('admin');
        $totalRegular = $authController->countByRole('user');
        $totalSuspended = $authController->countByStatus('suspended');
        $flash = AuthController::takeFlash();

        require __DIR__ . '/views/admin_space.php';
        break;

    
    case 'admin_users':
        AuthController::requireRole('admin');

        $user   = $authController->findById((int) $_SESSION['user_id']);
        $q      = trim((string) ($_GET['q'] ?? ''));
        $role   = (string) ($_GET['role'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $users  = $userController->search($q, $role, $status);
        $userCounts = $userController->getCounts();
        $flash  = AuthController::takeFlash();
        $csrfToken = $authController->getCsrfToken();

        require __DIR__ . '/views/admin_users.php';
        break;

    
    case 'admin_user_create':
        AuthController::requireRole('admin');

        $user = $authController->findById((int) $_SESSION['user_id']);
        $errors = [];
        $old = ['role' => 'user', 'status' => 'active'];
        $editUser = null;

        if ($isPost) {
            $errors = $userController->create($_POST);
            if (empty($errors)) {
                AuthController::flash('success', 'The user has been created.');
                redirect('admin_users');
            }
            $old = $_POST;
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/admin_user_form.php';
        break;

    
    case 'admin_user_edit':
        AuthController::requireRole('admin');

        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = (int) ($_GET['id'] ?? 0);
        $editUser = $userController->findById($id);
        if (!$editUser) {
            AuthController::flash('error', 'User not found.');
            redirect('admin_users');
        }
        $errors = [];
        $old = [
            'first_name' => $editUser->getFirstName(),
            'last_name'  => $editUser->getLastName(),
            'username'   => $editUser->getUsername(),
            'email'      => $editUser->getEmail(),
            'role'       => $editUser->getRole(),
            'status'     => $editUser->getStatus(),
            'points'     => (string) $editUser->getPoints(),
        ];

        if ($isPost) {
            $errors = $userController->update($id, $_POST, true);
            if (empty($errors)) {
                AuthController::flash('success', 'The user has been updated.');
                redirect('admin_users');
            }
            $old = array_merge($old, $_POST);
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/admin_user_form.php';
        break;

    
    case 'admin_user_role':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $userController->updateRole((int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The role has been updated.' : $errors[0]);
        }
        redirect('admin_users');
        break;

    
    case 'admin_user_status':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $userController->updateStatus((int) ($_POST['id'] ?? 0), $_POST);
            $done = ($_POST['status'] ?? '') === 'suspended' ? 'The account has been suspended.' : 'The account has been reactivated.';
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? $done : $errors[0]);
        }
        redirect('admin_users');
        break;

    
    case 'admin_user_delete':
        AuthController::requireRole('admin');
        if ($isPost) {
            $errors = $userController->delete((int) ($_POST['id'] ?? 0), $_POST);
            AuthController::flash(empty($errors) ? 'success' : 'error', empty($errors) ? 'The user has been deleted.' : $errors[0]);
        }
        redirect('admin_users');
        break;

    default:
        
        if (require __DIR__ . '/routes/green_events.php') {
            break;
        }
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
