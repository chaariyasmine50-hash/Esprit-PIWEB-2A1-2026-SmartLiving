<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use DateTimeImmutable;
use PDO;

final class AdminAnalytics
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function summary(): array
    {
        $row = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM post_reactions) + (SELECT COUNT(*) FROM comment_reactions) AS total_reactions,
                (SELECT COUNT(*) FROM forum_reports WHERE status = \'open\') AS open_reports'
        )->fetch();
        return [
            'total_reactions' => (int) $row['total_reactions'],
            'open_reports' => (int) $row['open_reports'],
        ];
    }

    public function chartData(): array
    {
        $months = [];
        $start = (new DateTimeImmutable('first day of this month'))->modify('-11 months');
        for ($offset = 0; $offset < 12; $offset++) {
            $months[] = $start->modify('+' . $offset . ' months')->format('Y-m');
        }
        $startMonth = $months[0];
        $activity = $this->db->prepare(
            'SELECT month, SUM(posts) AS posts, SUM(comments) AS comments, SUM(reactions) AS reactions
             FROM (
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, COUNT(*) AS posts, 0 AS comments, 0 AS reactions
                  FROM posts WHERE created_at >= :posts_start GROUP BY month
                UNION ALL
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, 0 AS posts, COUNT(*) AS comments, 0 AS reactions
                  FROM comments WHERE created_at >= :comments_start GROUP BY month
                UNION ALL
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, 0 AS posts, 0 AS comments, COUNT(*) AS reactions
                  FROM post_reactions WHERE created_at >= :post_reactions_start GROUP BY month
                UNION ALL
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, 0 AS posts, 0 AS comments, COUNT(*) AS reactions
                  FROM comment_reactions WHERE created_at >= :comment_reactions_start GROUP BY month
             ) activity_events GROUP BY month ORDER BY month'
        );
        $startDate = $startMonth . '-01 00:00:00';
        $activity->execute([
            'posts_start' => $startDate,
            'comments_start' => $startDate,
            'post_reactions_start' => $startDate,
            'comment_reactions_start' => $startDate,
        ]);
        $activityByMonth = [];
        foreach ($activity->fetchAll() as $row) {
            $activityByMonth[$row['month']] = [
                (int) $row['posts'],
                (int) $row['comments'],
                (int) $row['reactions'],
            ];
        }

        $moderation = $this->db->prepare(
            'SELECT month, SUM(reports) AS reports, SUM(warnings) AS warnings
             FROM (
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, COUNT(*) AS reports, 0 AS warnings
                  FROM forum_reports WHERE created_at >= :reports_start GROUP BY month
                UNION ALL
                SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, 0 AS reports, COUNT(*) AS warnings
                  FROM user_warnings WHERE created_at >= :warnings_start GROUP BY month
             ) moderation_events GROUP BY month ORDER BY month'
        );
        $moderation->execute(['reports_start' => $startDate, 'warnings_start' => $startDate]);
        $moderationByMonth = [];
        foreach ($moderation->fetchAll() as $row) {
            $moderationByMonth[$row['month']] = [(int) $row['reports'], (int) $row['warnings']];
        }

        $userCounts = $this->monthCounts(
            'SELECT DATE_FORMAT(created_at, \'%Y-%m\') AS month, COUNT(*) AS count
             FROM users WHERE created_at >= :start_date GROUP BY month',
            $startDate
        );
        $userSeries = [];
        $activitySeries = [];
        $moderationSeries = [];
        foreach ($months as $month) {
            $userSeries[] = ['label' => $month, 'users' => $userCounts[$month] ?? 0];
            $activityValues = $activityByMonth[$month] ?? [0, 0, 0];
            $activitySeries[] = [
                'label' => $month,
                'posts' => $activityValues[0],
                'comments' => $activityValues[1],
                'reactions' => $activityValues[2],
            ];
            $moderationValues = $moderationByMonth[$month] ?? [0, 0];
            $moderationSeries[] = [
                'label' => $month,
                'reports' => $moderationValues[0],
                'warnings' => $moderationValues[1],
            ];
        }

        return [
            'userGrowth' => $userSeries,
            'forumActivity' => $activitySeries,
            'moderation' => $moderationSeries,
            'popularDiscussions' => $this->popularDiscussions(),
        ];
    }

    private function monthCounts(string $sql, string $startDate): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['start_date' => $startDate]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['month']] = (int) $row['count'];
        }
        return $counts;
    }

    private function popularDiscussions(): array
    {
        $stmt = $this->db->query(
            'SELECT p.id, p.title, u.name AS author_name,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'published\') AS comments,
                    (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.reaction = \'like\') AS likes
             FROM posts p JOIN users u ON u.id = p.user_id
             WHERE p.status = \'published\'
             ORDER BY comments DESC, likes DESC, p.created_at DESC
             LIMIT 5'
        );
        return $stmt->fetchAll();
    }
}
