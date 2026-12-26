<?php

/**
 * PostModel - a discussion started by a citizen in the community forum.
 * Post 1 --- * Comment, Post 1 --- * PostReaction (like / dislike)
 */
class PostModel
{
    private int $id = 0;
    private string $title = '';
    private string $content = '';
    private string $topic = 'other';
    private ?string $imagePath = null;
    private string $status = 'published';
    private string $createdAt = '';
    private ?string $updatedAt = null;
    private int $userId = 0;

    // joined / computed (display only)
    private string $authorName = '';
    private int $commentCount = 0;
    private int $likeCount = 0;
    private int $dislikeCount = 0;
    private ?string $userReaction = null; // reaction of the person viewing the page

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getContent(): string { return $this->content; }
    public function getTopic(): string { return $this->topic; }
    public function getImagePath(): ?string { return $this->imagePath; }
    public function getStatus(): string { return $this->status; }
    public function isHidden(): bool { return $this->status === 'hidden'; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function getUserId(): int { return $this->userId; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getAuthorInitial(): string { return mb_strtoupper(mb_substr($this->authorName !== '' ? $this->authorName : '?', 0, 1)); }
    public function getCommentCount(): int { return $this->commentCount; }
    public function getLikeCount(): int { return $this->likeCount; }
    public function getDislikeCount(): int { return $this->dislikeCount; }
    public function getUserReaction(): ?string { return $this->userReaction; }

    public function setTitle(string $title): void { $this->title = $title; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setTopic(string $topic): void { $this->topic = $topic; }
    public function setImagePath(?string $path): void { $this->imagePath = $path; }
    public function setStatus(string $status): void { $this->status = $status; }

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
        $p->imagePath    = !empty($row['image_path']) ? (string) $row['image_path'] : null;
        $p->status       = (string) ($row['status'] ?? 'published');
        $p->createdAt    = (string) ($row['created_at'] ?? '');
        $p->updatedAt    = !empty($row['updated_at']) ? (string) $row['updated_at'] : null;
        $p->userId       = (int) ($row['user_id'] ?? 0);
        $p->authorName   = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $p->commentCount = (int) ($row['comment_count'] ?? 0);
        $p->likeCount    = (int) ($row['like_count'] ?? 0);
        $p->dislikeCount = (int) ($row['dislike_count'] ?? 0);
        $p->userReaction = !empty($row['user_reaction']) ? (string) $row['user_reaction'] : null;
        return $p;
    }
}
