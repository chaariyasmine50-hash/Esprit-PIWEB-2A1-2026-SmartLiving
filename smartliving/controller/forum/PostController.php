<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/forum/Post.php';

class PostController {
    public function listPosts(): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT p.*,
                   u.full_name AS author_name,
                   u.avatar_color AS author_color,
                   u.role AS author_role,
                   COUNT(c.id) AS comments_count
            FROM posts p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN comments c ON c.post_id = p.id
            GROUP BY p.id
            ORDER BY (p.status = 'Pinned') DESC, p.created_at DESC
        ";
        return $db->query($sql)->fetchAll();
    }

    public function getPostById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            SELECT p.*, u.full_name AS author_name
            FROM posts p
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addPost(Post $post): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            INSERT INTO posts (title, content, topic, tags, status, user_id)
            VALUES (:title, :content, :topic, :tags, :status, :user_id)
        ");
        return $stmt->execute([
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'topic' => $post->getTopic(),
            'tags' => $post->getTags(),
            'status' => $post->getStatus(),
            'user_id' => $post->getUserId()
        ]);
    }

    public function updatePost(Post $post, int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            UPDATE posts SET
                title = :title,
                content = :content,
                topic = :topic,
                tags = :tags,
                status = :status
            WHERE id = :id
        ");
        return $stmt->execute([
            'title' => $post->getTitle(),
            'content' => $post->getContent(),
            'topic' => $post->getTopic(),
            'tags' => $post->getTags(),
            'status' => $post->getStatus(),
            'id' => $id
        ]);
    }

    public function likePost(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function deletePost(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("DELETE FROM posts WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
?>
