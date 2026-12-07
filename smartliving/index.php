<?php
/**
 * EcoPulse Smart City — Front Controller (MVC router)
 * Routes: ?page=landing (public) | ?page=user (logged-in) | ?page=admin (admins only) | ?action=logout
 * Login & signup live in view/auth/login.php and view/auth/signup.php
 */
require_once __DIR__ . '/controller/AuthController.php';
require_once __DIR__ . '/controller/urbanReporting/IncidentCategoryController.php';
require_once __DIR__ . '/controller/urbanReporting/IncidentController.php';
require_once __DIR__ . '/controller/forum/PostController.php';
require_once __DIR__ . '/controller/forum/CommentController.php';
require_once __DIR__ . '/controller/donnations/CampaignController.php';
require_once __DIR__ . '/controller/donnations/DonationController.php';

$userC     = new UserController();
$catC      = new IncidentCategoryController();
$incidentC = new IncidentController();
$postC     = new PostController();
$commentC  = new CommentController();
$campaignC = new CampaignController();
$donationC = new DonationController();

// ---------------------------------------------------------------
// 1. Session actions
// ---------------------------------------------------------------
$getAction = $_GET['action'] ?? '';
if ($getAction === 'logout') {
    AuthController::logout();
    AuthController::flash('You have been logged out successfully. See you soon!');
    AuthController::redirect('/index.php?page=landing');
}
if ($getAction === 'login') {
    AuthController::redirect('/view/auth/login.php');
}
if ($getAction === 'signup') {
    AuthController::redirect('/view/auth/signup.php');
}

$currentUser = AuthController::currentUser();
$isAdmin     = AuthController::isAdmin();

$page = $_GET['page'] ?? ($currentUser ? ($isAdmin ? 'admin' : 'user') : 'landing');
if (!in_array($page, ['landing', 'admin', 'user'], true)) {
    $page = 'landing';
}

// ---------------------------------------------------------------
// 2. Public landing page
// ---------------------------------------------------------------
if ($page === 'landing') {
    $allCampaigns = $campaignC->listCampaigns();
    $allIncidents = $incidentC->listIncidents();
    $allPosts     = $postC->listPosts();
    $stats = [
        'incidents' => count($allIncidents),
        'resolved'  => count(array_filter($allIncidents, fn($i) => $i['status'] === 'Resolved')),
        'posts'     => count($allPosts),
        'citizens'  => count($userC->listUsers()),
        'raised'    => array_sum(array_map(fn($c) => (float)$c['collected_amount'], $allCampaigns)),
    ];
    $featuredCampaigns = array_slice(array_values(array_filter($allCampaigns, fn($c) => $c['status'] === 'Active')), 0, 3);
    $latestPosts       = array_slice($allPosts, 0, 3);
    [$flashMessage, $flashType] = AuthController::pullFlash();
    include __DIR__ . '/view/landing.php';
    exit;
}

// ---------------------------------------------------------------
// 3. Protected area (session required, admin page restricted)
// ---------------------------------------------------------------
if (!$currentUser) {
    if (!isset($_SESSION['flash'])) {
        AuthController::flash('Please log in to access your Smart City space.', 'error');
    }
    AuthController::redirect('/view/auth/login.php');
}
if ($page === 'admin' && !$isAdmin) {
    AuthController::flash('Access denied: the admin back-office is reserved for administrators.', 'error');
    AuthController::redirect('/index.php?page=user');
}

$allowedTabs = $page === 'admin' ? ['urban', 'forum', 'donations', 'users'] : ['urban', 'forum', 'donations'];
$activeTab = $_GET['tab'] ?? 'urban';
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'urban';
}

/** Non-admin users may only modify records they own */
function assertOwnership(?array $record, array $currentUser, bool $isAdmin, string $label): void {
    if (!$record) {
        throw new Exception("$label not found.");
    }
    if (!$isAdmin && (int)$record['user_id'] !== (int)$currentUser['id']) {
        throw new Exception("Access denied: you can only modify your own $label.");
    }
}

// In-page validation helpers (contrôle de saisie)
$hasLetters = fn(string $v, int $n = 2): bool => (bool)preg_match('/[\p{L}]{' . $n . ',}/u', $v);
$isAlpha    = fn(string $v): bool => (bool)preg_match('/^[\p{L}\s\-\'\.&]+$/u', $v);

// ---------------------------------------------------------------
// 4. CRUD operations (POST)
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entity = $_POST['entity'] ?? '';
    $action = $_POST['crud_action'] ?? '';
    $uid    = (int)$currentUser['id'];
    $id     = (int)($_POST['id'] ?? 0);

    try {
        if (in_array($entity, ['user', 'incident_category', 'campaign'], true) && !$isAdmin) {
            throw new Exception('Access denied: only administrators can manage this entity.');
        }

        switch ($entity) {
            // ---------------- User (admin) ----------------
            case 'user':
                $activeTab = 'users';
                if ($action === 'create' || $action === 'update') {
                    $fullName = trim($_POST['full_name'] ?? '');
                    $email    = trim($_POST['email'] ?? '');
                    $password = $_POST['password'] ?? '';
                    $role     = $_POST['role'] ?? 'user';
                    $phone    = trim($_POST['phone'] ?? '');
                    $errors   = [];
                    if ($fullName === '' || mb_strlen($fullName) < 3 || !$isAlpha($fullName)) {
                        $errors[] = 'Full Name must contain only letters and spaces (min 3 chars, not empty).';
                    }
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = 'Invalid email address.';
                    } elseif ($userC->emailExists($email, $action === 'update' ? $id : null)) {
                        $errors[] = 'This email is already registered.';
                    }
                    if (($action === 'create' || $password !== '') && mb_strlen($password) < 6) {
                        $errors[] = 'Password must be at least 6 characters.';
                    }
                    if (!in_array($role, ['admin', 'user'], true)) {
                        $errors[] = 'Role must be admin or user.';
                    }
                    if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
                        $errors[] = 'Phone must contain 8 to 20 digits.';
                    }
                    if ($action === 'update' && $id === $uid && $role !== 'admin') {
                        $errors[] = 'You cannot remove your own administrator role.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    $u = new User($action === 'create' ? null : $id, $fullName, $email, $password, $role, $phone);
                    if ($action === 'create') {
                        $userC->addUser($u);
                        AuthController::flash('User account created (password hashed).');
                    } else {
                        if (!$userC->getUserById($id)) {
                            throw new Exception('User not found.');
                        }
                        $userC->updateUser($u, $id);
                        AuthController::flash("User account #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    if ($id === $uid) {
                        throw new Exception('You cannot delete your own account while logged in.');
                    }
                    $userC->deleteUser($id);
                    AuthController::flash('User account deleted.');
                }
                break;

            // ---------------- IncidentCategory (admin) ----------------
            case 'incident_category':
                $activeTab = 'urban';
                if ($action === 'create' || $action === 'update') {
                    $name = trim($_POST['name'] ?? '');
                    $desc = trim($_POST['description'] ?? '');
                    $icon = trim($_POST['icon'] ?? 'fa-city');
                    $sev  = $_POST['severity_level'] ?? 'Medium';
                    $errors = [];
                    if ($name === '' || mb_strlen($name) < 3 || !$isAlpha($name)) {
                        $errors[] = 'Category Name must contain only letters and spaces (min 3 chars).';
                    }
                    if (mb_strlen($desc) < 10 || !$hasLetters($desc, 3)) {
                        $errors[] = 'Description must be at least 10 characters with letters.';
                    }
                    if (!preg_match('/^fa-[a-z0-9\-]+$/i', $icon)) {
                        $errors[] = "Icon must start with 'fa-'.";
                    }
                    if (!in_array($sev, ['Low', 'Medium', 'High', 'Critical'], true)) {
                        $errors[] = 'Invalid severity level.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    $cat = new IncidentCategory($action === 'create' ? null : $id, $name, $desc, $icon, $sev);
                    if ($action === 'create') {
                        $catC->addCategory($cat);
                        AuthController::flash('Incident category created.');
                    } else {
                        $catC->updateCategory($cat, $id);
                        AuthController::flash("Incident category #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $catC->deleteCategory($id);
                    AuthController::flash('Incident category and its incidents deleted.');
                }
                break;

            // ---------------- Incident (owner or admin) ----------------
            case 'incident':
                $activeTab = 'urban';
                $existing = null;
                if ($action === 'update' || $action === 'delete') {
                    $existing = $incidentC->getIncidentById($id);
                    assertOwnership($existing, $currentUser, $isAdmin, 'incident report');
                }
                if ($action === 'create' || $action === 'update') {
                    $title    = trim($_POST['title'] ?? '');
                    $desc     = trim($_POST['description'] ?? '');
                    $location = trim($_POST['location'] ?? '');
                    $catId    = (int)($_POST['category_id'] ?? 0);
                    $priority = $_POST['priority'] ?? 'Normal';
                    // Only admins change the workflow status; citizens' reports start as Pending
                    $status   = $isAdmin ? ($_POST['status'] ?? 'Pending') : ($existing['status'] ?? 'Pending');
                    $errors = [];
                    if (mb_strlen($title) < 5 || !$hasLetters($title)) {
                        $errors[] = 'Incident title must contain letters (min 5 chars).';
                    }
                    if (mb_strlen($location) < 4 || !$hasLetters($location)) {
                        $errors[] = 'Location must contain letters (min 4 chars).';
                    }
                    if (mb_strlen($desc) < 10 || !$hasLetters($desc, 3)) {
                        $errors[] = 'Description must be at least 10 characters with letters.';
                    }
                    if (!$catC->getCategoryById($catId)) {
                        $errors[] = 'Please select a valid category.';
                    }
                    if (!in_array($priority, ['Low', 'Normal', 'High', 'Urgent'], true)) {
                        $errors[] = 'Invalid priority.';
                    }
                    if (!in_array($status, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
                        $errors[] = 'Invalid status.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    if ($action === 'create') {
                        $incidentC->addIncident(new Incident(null, $title, $desc, $location, 36.8065, 10.1815, $status, $priority, $catId, $uid));
                        AuthController::flash('Urban incident report submitted. Thank you!');
                    } else {
                        $incidentC->updateIncident(new Incident($id, $title, $desc, $location, (float)$existing['latitude'], (float)$existing['longitude'], $status, $priority, $catId, (int)$existing['user_id']), $id);
                        AuthController::flash("Urban incident #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $incidentC->deleteIncident($id);
                    AuthController::flash('Urban incident deleted.');
                }
                break;

            // ---------------- Post (owner or admin) ----------------
            case 'post':
                $activeTab = 'forum';
                $existing = null;
                if ($action === 'update' || $action === 'delete') {
                    $existing = $postC->getPostById($id);
                    assertOwnership($existing, $currentUser, $isAdmin, 'forum post');
                }
                if ($action === 'like') {
                    if (!$postC->getPostById($id)) {
                        throw new Exception('Post not found.');
                    }
                    $liked = $_SESSION['liked_posts'] ?? [];
                    if (in_array($id, $liked, true)) {
                        throw new Exception('You already upvoted this proposal during this session.');
                    }
                    $postC->likePost($id);
                    $_SESSION['liked_posts'][] = $id;
                    AuthController::flash('Upvoted forum proposal!');
                } elseif ($action === 'create' || $action === 'update') {
                    $title   = trim($_POST['title'] ?? '');
                    $content = trim($_POST['content'] ?? '');
                    $topic   = trim($_POST['topic'] ?? '');
                    $tags    = trim($_POST['tags'] ?? '');
                    $status  = $isAdmin ? ($_POST['status'] ?? 'Published') : ($existing['status'] ?? 'Published');
                    $errors = [];
                    if (mb_strlen($title) < 5 || !$hasLetters($title)) {
                        $errors[] = 'Post title must contain letters (min 5 chars).';
                    }
                    if (mb_strlen($topic) < 3 || !$isAlpha($topic)) {
                        $errors[] = 'Topic must contain letters only (min 3 chars).';
                    }
                    if (mb_strlen($content) < 10 || !$hasLetters($content, 3)) {
                        $errors[] = 'Content must be at least 10 characters with letters.';
                    }
                    if ($tags !== '' && !preg_match('/^[\p{L}0-9\s,\-_]+$/u', $tags)) {
                        $errors[] = 'Tags may only contain letters, digits and commas.';
                    }
                    if (!in_array($status, ['Published', 'Pinned', 'Archived'], true)) {
                        $errors[] = 'Invalid status.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    if ($action === 'create') {
                        $postC->addPost(new Post(null, $title, $content, $topic, $tags, 0, 0, $status, $uid));
                        AuthController::flash('Forum discussion published.');
                    } else {
                        $postC->updatePost(new Post($id, $title, $content, $topic, $tags, (int)$existing['likes_count'], (int)$existing['views_count'], $status, (int)$existing['user_id']), $id);
                        AuthController::flash("Forum post #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $postC->deletePost($id);
                    AuthController::flash('Forum post deleted.');
                }
                break;

            // ---------------- Comment (owner or admin) ----------------
            case 'comment':
                $activeTab = 'forum';
                $existing = null;
                if ($action === 'update' || $action === 'delete') {
                    $existing = $commentC->getCommentById($id);
                    assertOwnership($existing, $currentUser, $isAdmin, 'comment');
                }
                if ($action === 'create' || $action === 'update') {
                    $postId  = (!$isAdmin && $existing) ? (int)$existing['post_id'] : (int)($_POST['post_id'] ?? 0);
                    $content = trim($_POST['content'] ?? '');
                    // Only admins can mark a reply as the highlighted solution
                    $isSol   = $isAdmin ? (isset($_POST['is_solution']) ? 1 : 0) : ($existing ? (int)$existing['is_solution'] : 0);
                    $errors = [];
                    if (!$postC->getPostById($postId)) {
                        $errors[] = 'Parent post not found.';
                    }
                    if (mb_strlen($content) < 3 || !$hasLetters($content)) {
                        $errors[] = 'Comment cannot be empty and must contain letters (min 3 chars).';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    if ($action === 'create') {
                        $commentC->addComment(new Comment(null, $postId, $uid, $content, $isSol));
                        AuthController::flash('Comment added to the discussion.');
                    } else {
                        $commentC->updateComment(new Comment($id, $postId, (int)$existing['user_id'], $content, $isSol), $id);
                        AuthController::flash("Comment #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $commentC->deleteComment($id);
                    AuthController::flash('Comment deleted.');
                }
                break;

            // ---------------- Campaign (admin) ----------------
            case 'campaign':
                $activeTab = 'donations';
                if ($action === 'create' || $action === 'update') {
                    $title     = trim($_POST['title'] ?? '');
                    $badge     = trim($_POST['category_badge'] ?? '');
                    $desc      = trim($_POST['description'] ?? '');
                    $target    = (float)($_POST['target_amount'] ?? 0);
                    $collected = (float)($_POST['collected_amount'] ?? 0);
                    $start     = $_POST['start_date'] ?? '';
                    $end       = $_POST['end_date'] ?? '';
                    $status    = $_POST['status'] ?? 'Active';
                    $errors = [];
                    if (mb_strlen($title) < 5 || !$hasLetters($title)) {
                        $errors[] = 'Campaign title must contain letters (min 5 chars).';
                    }
                    if (mb_strlen($badge) < 3 || !$isAlpha($badge)) {
                        $errors[] = 'Category badge must contain letters only (min 3 chars).';
                    }
                    if (mb_strlen($desc) < 10 || !$hasLetters($desc, 3)) {
                        $errors[] = 'Description must be at least 10 characters with letters.';
                    }
                    if ($target <= 0) {
                        $errors[] = 'Target amount must be > 0 TND.';
                    }
                    if ($collected < 0) {
                        $errors[] = 'Collected amount cannot be negative.';
                    }
                    if (!strtotime($start) || !strtotime($end) || strtotime($end) < strtotime($start)) {
                        $errors[] = 'End date must be on or after the start date.';
                    }
                    if (!in_array($status, ['Active', 'Completed', 'Paused'], true)) {
                        $errors[] = 'Invalid status.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    $camp = new Campaign($action === 'create' ? null : $id, $title, $desc, $target, $collected, $start, $end, $status, $badge);
                    if ($action === 'create') {
                        $campaignC->addCampaign($camp);
                        AuthController::flash('Green crowdfunding campaign launched.');
                    } else {
                        $campaignC->updateCampaign($camp, $id);
                        AuthController::flash("Campaign #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $campaignC->deleteCampaign($id);
                    AuthController::flash('Campaign and its donations deleted.');
                }
                break;

            // ---------------- Donation (create: any user, update/delete: admin) ----------------
            case 'donation':
                $activeTab = 'donations';
                if (($action === 'update' || $action === 'delete') && !$isAdmin) {
                    throw new Exception('Only administrators can modify or remove recorded donations.');
                }
                if ($action === 'create' || $action === 'update') {
                    $campaignId = (int)($_POST['campaign_id'] ?? 0);
                    $amount     = (float)($_POST['amount'] ?? 0);
                    $method     = $_POST['payment_method'] ?? 'EcoWallet';
                    $message    = trim($_POST['message'] ?? '');
                    $isAnon     = isset($_POST['is_anonymous']) ? 1 : 0;
                    $status     = $isAdmin ? ($_POST['status'] ?? 'Verified') : 'Verified';
                    $campaign   = $campaignC->getCampaignById($campaignId);
                    $errors = [];
                    if (!$campaign) {
                        $errors[] = 'Please select a valid campaign.';
                    } elseif (!$isAdmin && $campaign['status'] !== 'Active') {
                        $errors[] = 'This campaign is not accepting donations right now.';
                    }
                    if ($amount <= 0 || $amount > 1000000) {
                        $errors[] = 'Donation amount must be between 1 and 1,000,000 TND.';
                    }
                    if (!in_array($method, ['Credit Card', 'EcoWallet', 'Bank Transfer', 'Crypto Green'], true)) {
                        $errors[] = 'Invalid payment method.';
                    }
                    if ($message !== '' && (mb_strlen($message) < 3 || !$hasLetters($message))) {
                        $errors[] = 'Message must contain letters (min 3 chars).';
                    }
                    if (!in_array($status, ['Verified', 'Pending', 'Refunded'], true)) {
                        $errors[] = 'Invalid status.';
                    }
                    if ($errors) {
                        throw new Exception(implode(' | ', $errors));
                    }
                    if ($action === 'create') {
                        $donationC->addDonation(new Donation(null, $campaignId, $uid, $amount, $method, $message, $isAnon, $status));
                        AuthController::flash('Thank you! Green donation of ' . number_format($amount, 2) . ' TND recorded.');
                    } else {
                        $existing = $donationC->getDonationById($id);
                        if (!$existing) {
                            throw new Exception('Donation not found.');
                        }
                        $donationC->updateDonation(new Donation($id, $campaignId, (int)$existing['user_id'], $amount, $method, $message, $isAnon, $status), $id);
                        AuthController::flash("Donation #$id updated.");
                    }
                } elseif ($action === 'delete') {
                    $donationC->deleteDonation($id);
                    AuthController::flash('Donation record removed.');
                }
                break;

            default:
                throw new Exception('Unknown operation.');
        }
    } catch (PDOException $e) {
        AuthController::flash('Database error: ' . $e->getMessage(), 'error');
    } catch (Exception $e) {
        AuthController::flash('Contrôle de saisie: ' . $e->getMessage(), 'error');
    }

    AuthController::redirect("/index.php?page=$page&tab=$activeTab");
}

// ---------------------------------------------------------------
// 5. Render views
// ---------------------------------------------------------------
$users      = $isAdmin ? $userC->listUsers() : [];
$categories = $catC->listCategories();
$incidents  = $incidentC->listIncidents();
$posts      = $postC->listPosts();
$comments   = $commentC->listComments();
$campaigns  = $campaignC->listCampaigns();
$donations  = $donationC->listDonations();

[$flashMessage, $flashType] = AuthController::pullFlash();

if ($page === 'admin') {
    include __DIR__ . '/view/admin_dashboard.php';
} else {
    include __DIR__ . '/view/user_portal.php';
}
?>
