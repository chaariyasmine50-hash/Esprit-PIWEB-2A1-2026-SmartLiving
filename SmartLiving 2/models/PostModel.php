<?php

/**
 * PostModel - a discussion started by a citizen in the community forum.
 * Post 1 --- * Comment
 */
class PostModel
{
    private int $id = 0;
    private string $title = '';
    private string $content = '';
    private string $topic = 'other';
    private string $createdAt = '';
    private ?string $updatedAt = null;
    private int $userId = 0;

    // joined / computed (display only)
    private string $authorName = '';
    private int $commentCount = 0;

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getContent(): string { return $this->content; }
    public function getTopic(): string { return $this->topic; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function getUserId(): int { return $this->userId; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getCommentCount(): int { return $this->commentCount; }

    public function setTitle(string $title): void { $this->title = $title; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setTopic(string $topic): void { $this->topic = $topic; }

    /** First characters of the content, for the list */
    public function getExcerpt(int $length = 160): string
    {
        return mb_strlen($this->content) > $length ? mb_substr($this->content, 0, $length) . '…' : $this->content;
    }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->id           = (int) ($row['id'] ?? 0);
        $p->title        = (string) ($row['title'] ?? '');
        $p->content      = (string) ($row['content'] ?? '');
        $p->topic        = (string) ($row['topic'] ?? 'other');
        $p->createdAt    = (string) ($row['created_at'] ?? '');
        $p->updatedAt    = isset($row['updated_at']) ? (string) $row['updated_at'] : null;
        $p->userId       = (int) ($row['user_id'] ?? 0);
        $p->authorName   = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $p->commentCount = (int) ($row['comment_count'] ?? 0);
        return $p;
    }
}
