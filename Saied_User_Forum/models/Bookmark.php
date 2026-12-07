<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;
use RuntimeException;

final class Bookmark
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function toggle(int $postId, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            $post = $this->db->prepare('SELECT id FROM posts WHERE id = :id AND status = \'published\' FOR UPDATE');
            $post->execute(['id' => $postId]);
            if (!$post->fetchColumn()) {
                throw new RuntimeException('This discussion is no longer available.');
            }
            $bookmark = $this->db->prepare(
                'SELECT id FROM forum_bookmarks WHERE post_id = :post_id AND user_id = :user_id FOR UPDATE'
            );
            $bookmark->execute(['post_id' => $postId, 'user_id' => $userId]);
            $bookmarkId = $bookmark->fetchColumn();
            if ($bookmarkId) {
                $delete = $this->db->prepare('DELETE FROM forum_bookmarks WHERE id = :id AND user_id = :user_id');
                $delete->execute(['id' => $bookmarkId, 'user_id' => $userId]);
                $saved = false;
            } else {
                $insert = $this->db->prepare(
                    'INSERT INTO forum_bookmarks (post_id, user_id) VALUES (:post_id, :user_id)'
                );
                $insert->execute(['post_id' => $postId, 'user_id' => $userId]);
                $saved = true;
            }
            $this->db->commit();
            return $saved;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
