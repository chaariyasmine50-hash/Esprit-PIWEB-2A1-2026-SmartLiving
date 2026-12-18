<?php

/**
 * CommentModel - an answer to a forum post.
 */
class CommentModel
{
    private int $id = 0;
    private string $content = '';
    private string $createdAt = '';
    private int $postId = 0;
    private int $userId = 0;
    private string $authorName = '';

    public function getId(): int { return $this->id; }
    public function getContent(): string { return $this->content; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getPostId(): int { return $this->postId; }
    public function getUserId(): int { return $this->userId; }
    public function getAuthorName(): string { return $this->authorName; }

    public function setContent(string $content): void { $this->content = $content; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->id         = (int) ($row['id'] ?? 0);
        $c->content    = (string) ($row['content'] ?? '');
        $c->createdAt  = (string) ($row['created_at'] ?? '');
        $c->postId     = (int) ($row['post_id'] ?? 0);
        $c->userId     = (int) ($row['user_id'] ?? 0);
        $c->authorName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        return $c;
    }
}
