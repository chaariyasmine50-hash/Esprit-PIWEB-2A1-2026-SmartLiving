<?php

/**
 * CommentModel - an answer to a forum post.
 * Comment 1 --- * CommentReaction (like / dislike)
 */
class CommentModel
{
    private int $id = 0;
    private string $content = '';
    private ?string $imagePath = null;
    private string $status = 'published';
    private string $createdAt = '';
    private ?string $updatedAt = null;
    private int $postId = 0;
    private int $userId = 0;

    // joined / computed (display only)
    private string $authorName = '';
    private string $postTitle = '';
    private int $likeCount = 0;
    private int $dislikeCount = 0;
    private ?string $userReaction = null;

    public function getId(): int { return $this->id; }
    public function getContent(): string { return $this->content; }
    public function getImagePath(): ?string { return $this->imagePath; }
    public function getStatus(): string { return $this->status; }
    public function isHidden(): bool { return $this->status === 'hidden'; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function isEdited(): bool { return $this->updatedAt !== null; }
    public function getPostId(): int { return $this->postId; }
    public function getUserId(): int { return $this->userId; }
    public function getAuthorName(): string { return $this->authorName; }
    public function getAuthorInitial(): string { return mb_strtoupper(mb_substr($this->authorName !== '' ? $this->authorName : '?', 0, 1)); }
    public function getPostTitle(): string { return $this->postTitle; }
    public function getLikeCount(): int { return $this->likeCount; }
    public function getDislikeCount(): int { return $this->dislikeCount; }
    public function getUserReaction(): ?string { return $this->userReaction; }

    public function setContent(string $content): void { $this->content = $content; }
    public function setImagePath(?string $path): void { $this->imagePath = $path; }
    public function setStatus(string $status): void { $this->status = $status; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->id           = (int) ($row['id'] ?? 0);
        $c->content      = (string) ($row['content'] ?? '');
        $c->imagePath    = !empty($row['image_path']) ? (string) $row['image_path'] : null;
        $c->status       = (string) ($row['status'] ?? 'published');
        $c->createdAt    = (string) ($row['created_at'] ?? '');
        $c->updatedAt    = !empty($row['updated_at']) ? (string) $row['updated_at'] : null;
        $c->postId       = (int) ($row['post_id'] ?? 0);
        $c->userId       = (int) ($row['user_id'] ?? 0);
        $c->authorName   = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $c->postTitle    = (string) ($row['post_title'] ?? '');
        $c->likeCount    = (int) ($row['like_count'] ?? 0);
        $c->dislikeCount = (int) ($row['dislike_count'] ?? 0);
        $c->userReaction = !empty($row['user_reaction']) ? (string) $row['user_reaction'] : null;
        return $c;
    }
}
