<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

final class Post
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function categories(string $locale = 'en'): array
    {
        if (!in_array($locale, ['en', 'fr', 'ar'], true)) {
            $locale = 'en';
        }
        $stmt = $this->db->prepare(
            'SELECT c.id, c.slug, COALESCE(t.name, fallback.name, c.slug) AS name
             FROM forum_categories c
             LEFT JOIN forum_category_translations t
                ON t.category_id = c.id AND t.locale = :locale
             LEFT JOIN forum_category_translations fallback
                ON fallback.category_id = c.id AND fallback.locale = \'en\'
             WHERE c.is_active = 1
             ORDER BY COALESCE(t.name, fallback.name, c.slug)'
        );
        $stmt->execute(['locale' => $locale]);
        return $stmt->fetchAll();
    }

    public function hasCategory(int $categoryId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM forum_categories WHERE id = :id AND is_active = 1');
        $stmt->execute(['id' => $categoryId]);
        return (bool) $stmt->fetchColumn();
    }

    public function allPublished(
        string $search = '',
        int $limit = 50,
        int $offset = 0,
        ?int $userId = null,
        ?int $authorId = null,
        ?int $categoryId = null,
        string $sort = 'newest',
        bool $savedOnly = false,
        string $locale = 'en'
    ): array
    {
        $sql = 'SELECT p.*, u.name AS author_name, u.profile_image_path AS author_profile_image,
                       COALESCE(category_translation.name, category.slug) AS category_name,
                       (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'published\') AS comment_count,
                       (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.reaction = \'like\') AS like_count,
                       (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.reaction = \'dislike\') AS dislike_count,
                       ((SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'published\')
                        + (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id)) AS engagement_score,
                       EXISTS(SELECT 1 FROM forum_bookmarks b WHERE b.post_id = p.id AND b.user_id = :bookmark_user_id) AS is_bookmarked,
                       (SELECT r.reaction FROM post_reactions r WHERE r.post_id = p.id AND r.user_id = :viewer_id) AS user_reaction
                FROM posts p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN forum_categories category ON category.id = p.category_id
                LEFT JOIN forum_category_translations category_translation
                    ON category_translation.category_id = category.id AND category_translation.locale = :category_locale
                WHERE p.status = \'published\'';
        if (!in_array($locale, ['en', 'fr', 'ar'], true)) $locale = 'en';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE :search_title OR p.content LIKE :search_content
                          OR category_translation.name LIKE :search_category)';
            $params['search_title'] = '%' . $search . '%';
            $params['search_content'] = '%' . $search . '%';
            $params['search_category'] = '%' . $search . '%';
        }
        if ($authorId !== null) {
            $sql .= ' AND p.user_id = :author_id';
            $params['author_id'] = $authorId;
        }
        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($savedOnly && $userId !== null) {
            $sql .= ' AND EXISTS(SELECT 1 FROM forum_bookmarks saved WHERE saved.post_id = p.id AND saved.user_id = :saved_user_id)';
            $params['saved_user_id'] = $userId;
        }
        $order = $sort === 'popular'
            ? 'engagement_score DESC, p.created_at DESC'
            : ($sort === 'oldest' ? 'p.created_at ASC' : 'p.created_at DESC');
        $sql .= ' ORDER BY ' . $order . ', p.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue('category_locale', $locale);
        $stmt->bindValue('bookmark_user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue('viewer_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findPublished(int $id, ?int $userId = null, string $locale = 'en'): ?array
    {
        if (!in_array($locale, ['en', 'fr', 'ar'], true)) $locale = 'en';
        $stmt = $this->db->prepare(
            'SELECT p.*, u.name AS author_name, u.profile_image_path AS author_profile_image,
                    COALESCE(category_translation.name, category.slug) AS category_name,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = \'published\') AS comment_count,
                    (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.reaction = \'like\') AS like_count,
                    (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.reaction = \'dislike\') AS dislike_count,
                    (SELECT r.reaction FROM post_reactions r WHERE r.post_id = p.id AND r.user_id = :viewer_id) AS user_reaction
             FROM posts p JOIN users u ON u.id = p.user_id
             LEFT JOIN forum_categories category ON category.id = p.category_id
             LEFT JOIN forum_category_translations category_translation
                ON category_translation.category_id = category.id AND category_translation.locale = :category_locale
             WHERE p.id = :id AND p.status = \'published\''
        );
        $stmt->execute(['id' => $id, 'viewer_id' => $userId, 'category_locale' => $locale]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.name AS author_name, u.profile_image_path AS author_profile_image,
                    COALESCE(category_translation.name, category.slug) AS category_name
             FROM posts p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN forum_categories category ON category.id = p.category_id
             LEFT JOIN forum_category_translations category_translation
                ON category_translation.category_id = category.id AND category_translation.locale = \'en\'
             WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT p.*, u.name AS author_name,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
             FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function create(
        int $userId,
        string $title,
        string $content,
        string $status = 'published',
        ?string $imagePath = null,
        ?int $categoryId = null
    ): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO posts
                (user_id, title, content, status, image_path, category_id)
             VALUES
                (:user_id, :title, :content, :status, :image_path, :category_id)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'title' => $title,
            'content' => $content,
            'status' => $status,
            'image_path' => $imagePath,
            'category_id' => $categoryId,
        ]);
        $id = (int) $this->db->lastInsertId();
        (new Achievement())->refreshForUser($userId);
        return $id;
    }

    public function update(
        int $id,
        string $title,
        string $content,
        ?string $imagePath = null,
        bool $replaceImage = false,
        ?int $categoryId = null,
        bool $updateCategory = false
    ): bool
    {
        $sql = 'UPDATE posts SET title = :title, content = :content';
        $params = ['title' => $title, 'content' => $content, 'id' => $id];
        if ($updateCategory) {
            $sql .= ', category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($replaceImage) {
            $sql .= ', image_path = :image_path';
            $params['image_path'] = $imagePath;
        }
        $sql .= ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        return $this->db->prepare($sql)->execute($params);
    }

    public function setStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE posts SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM posts WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function statistics(): array
    {
        $stmt = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM posts) AS total_posts,
                (SELECT COUNT(*) FROM comments) AS total_comments,
                (SELECT COUNT(*) FROM posts WHERE status = "published") AS published_posts,
                (SELECT COUNT(*) FROM comments WHERE status = "hidden") AS hidden_comments,
                (SELECT COUNT(*) FROM users) AS community_members,
                (SELECT COUNT(*) FROM posts WHERE status = "published") AS active_discussions,
                (SELECT COUNT(*) FROM post_reactions WHERE reaction = "like") +
                (SELECT COUNT(*) FROM comment_reactions WHERE reaction = "like") AS total_likes,
                (SELECT COUNT(*) FROM post_reactions WHERE reaction = "dislike") +
                (SELECT COUNT(*) FROM comment_reactions WHERE reaction = "dislike") AS total_dislikes'
        );
        return $stmt->fetch();
    }
}

