<?php
declare(strict_types=1);

namespace Controllers;

use Core\Auth;
use Core\Controller;
use Core\Security;
use Models\Comment;
use Models\ForumReport;
use Models\Post;

final class ReportController extends Controller
{
    public function store(): void
    {
        Auth::requireLogin();
        if (!Security::verifyCsrf()) { http_response_code(419); exit('Invalid CSRF token.'); }

        $type = $_POST['target_type'] ?? '';
        $rawId = $_POST['target_id'] ?? '';
        $targetId = is_scalar($rawId) ? filter_var((string) $rawId, FILTER_VALIDATE_INT) : false;
        $reason = $_POST['reason'] ?? '';
        $details = $_POST['details'] ?? '';
        $allowedReasons = ['spam', 'harassment', 'misinformation', 'other'];
        $target = null;
        $postId = 0;
        if ($targetId && $targetId > 0 && $type === 'post') {
            $target = (new Post())->findPublished((int) $targetId);
            $postId = (int) $targetId;
        } elseif ($targetId && $targetId > 0 && $type === 'comment') {
            $target = (new Comment())->find((int) $targetId);
            if ($target && $target['status'] === 'published') {
                $postId = (int) $target['post_id'];
            } else {
                $target = null;
            }
        }

        if (!$target || !is_string($reason) || !in_array($reason, $allowedReasons, true)
            || !is_string($details) || mb_strlen(trim($details)) > 2000) {
            $this->flash('error', 'The report could not be submitted. Check the target and report details.');
            Security::redirect($postId > 0 ? 'forum/details/' . $postId : 'forum/index');
        }

        $created = (new ForumReport())->create(
            (int) Auth::user()['id'],
            $type,
            (int) $targetId,
            $reason,
            trim($details)
        );
        $this->flash('success', $created ? 'Thank you. Your report was sent to the moderators.' : 'You already have an open report for this item.');
        Security::redirect('forum/details/' . $postId);
    }
}
