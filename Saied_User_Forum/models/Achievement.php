<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

final class Achievement
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function awardRegistration(int $userId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user_achievements (user_id, achievement_id)
             SELECT :user_id, id FROM achievements WHERE award_trigger = \'registration\''
            . ' ON DUPLICATE KEY UPDATE achievement_id = VALUES(achievement_id)'
        );
        $stmt->execute(['user_id' => $userId]);
    }

    public function refreshForUser(int $userId): void
    {
        $activity = $this->db->prepare(
            'SELECT
                (SELECT COUNT(*) FROM posts WHERE user_id = :post_user AND status = \'published\') AS posts,
                (SELECT COUNT(*) FROM comments WHERE user_id = :comment_user AND status = \'published\') AS comments,
                (SELECT COUNT(*) FROM post_reactions r JOIN posts p ON p.id = r.post_id
                 WHERE p.user_id = :post_reaction_user AND p.status = \'published\')
                + (SELECT COUNT(*) FROM comment_reactions r JOIN comments c ON c.id = r.comment_id
                   WHERE c.user_id = :comment_reaction_user AND c.status = \'published\') AS reactions'
        );
        $activity->execute([
            'post_user' => $userId,
            'comment_user' => $userId,
            'post_reaction_user' => $userId,
            'comment_reaction_user' => $userId,
        ]);
        $counts = $activity->fetch();
        $achievements = $this->db->query(
            'SELECT id, match_mode, required_posts, required_comments, required_reactions
             FROM achievements WHERE award_trigger = \'activity\''
        )->fetchAll();
        $insert = $this->db->prepare(
            'INSERT INTO user_achievements (user_id, achievement_id) VALUES (:user_id, :achievement_id)
             ON DUPLICATE KEY UPDATE achievement_id = VALUES(achievement_id)'
        );
        foreach ($achievements as $achievement) {
            $conditions = [];
            foreach (['posts' => 'required_posts', 'comments' => 'required_comments', 'reactions' => 'required_reactions'] as $metric => $threshold) {
                if ((int) $achievement[$threshold] > 0) {
                    $conditions[] = (int) $counts[$metric] >= (int) $achievement[$threshold];
                }
            }
            if ($conditions === []) {
                continue;
            }
            $earned = $achievement['match_mode'] === 'all'
                ? !in_array(false, $conditions, true)
                : in_array(true, $conditions, true);
            if ($earned) {
                $insert->execute(['user_id' => $userId, 'achievement_id' => (int) $achievement['id']]);
            }
        }
    }

    public function forUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.id, a.slug, a.title, a.description, ua.earned_at
             FROM user_achievements ua
             JOIN achievements a ON a.id = ua.achievement_id
             WHERE ua.user_id = :user_id
             ORDER BY ua.earned_at DESC, a.id'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
