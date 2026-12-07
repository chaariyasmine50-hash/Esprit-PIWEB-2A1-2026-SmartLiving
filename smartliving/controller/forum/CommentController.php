<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../model/forum/Comment.php';

class CommentController {
    /**
     * Explicit JOIN: Comment.post_id = Post.id
     */
    public function listComments(?int $post_id = null): array {
        $db = Config::getConnexion();
        $sql = "
            SELECT c.*,
                   p.title AS post_title,
                   p.topic AS post_topic,
                   u.full_name AS author_name,
                   u.avatar_color AS author_color,
                   u.role AS author_role
            FROM comments c
            INNER JOIN posts p ON c.post_id = p.id
            LEFT JOIN users u ON c.user_id = u.id
        ";
        if ($post_id !== null) {
            $sql .= " WHERE c.post_id = :post_id ORDER BY c.is_solution DESC, c.created_at ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute(['post_id' => $post_id]);
            return $stmt->fetchAll();
        }
        $sql .= " ORDER BY c.created_at DESC";
        return $db->query($sql)->fetchAll();
    }

    public function getCommentById(int $id): ?array {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            SELECT c.*, p.title AS post_title, u.full_name AS author_name
            FROM comments c
            INNER JOIN posts p ON c.post_id = p.id
            LEFT JOIN users u ON c.user_id = u.id
            WHERE c.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function addComment(Comment $comment): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            INSERT INTO comments (post_id, user_id, content, is_solution)
            VALUES (:post_id, :user_id, :content, :is_solution)
        ");
        return $stmt->execute([
            'post_id' => $comment->getPostId(),
            'user_id' => $comment->getUserId(),
            'content' => $comment->getContent(),
            'is_solution' => $comment->getIsSolution()
        ]);
    }

    public function updateComment(Comment $comment, int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("
            UPDATE comments SET
                post_id = :post_id,
                content = :content,
                is_solution = :is_solution
            WHERE id = :id
        ");
        return $stmt->execute([
            'post_id' => $comment->getPostId(),
            'content' => $comment->getContent(),
            'is_solution' => $comment->getIsSolution(),
            'id' => $id
        ]);
    }

    public function deleteComment(int $id): bool {
        $db = Config::getConnexion();
        $stmt = $db->prepare("DELETE FROM comments WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
?>
