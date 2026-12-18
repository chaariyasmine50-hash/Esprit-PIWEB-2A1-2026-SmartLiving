<?php

/**
 * ResponseModel - one message in the thread of a complaint.
 * author_type: 'system' (automatic acknowledgement), 'admin' (municipality) or 'citizen'.
 */
class ResponseModel
{
    private int $id = 0;
    private string $content = '';
    private string $authorType = 'admin';
    private bool $isFinal = false;
    private string $createdAt = '';
    private int $complaintId = 0;
    private ?int $authorId = null;

    // joined data (for display only)
    private string $authorName = '';

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getContent(): string { return $this->content; }
    public function getAuthorType(): string { return $this->authorType; }
    public function isFinal(): bool { return $this->isFinal; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getComplaintId(): int { return $this->complaintId; }
    public function getAuthorId(): ?int { return $this->authorId; }
    public function getAuthorName(): string { return $this->authorName; }

    public function setId(int $id): void { $this->id = $id; }
    public function setContent(string $content): void { $this->content = $content; }
    public function setAuthorType(string $type): void { $this->authorType = $type; }
    public function setIsFinal(bool $isFinal): void { $this->isFinal = $isFinal; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setComplaintId(int $id): void { $this->complaintId = $id; }
    public function setAuthorId(?int $id): void { $this->authorId = $id; }

    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->id          = (int) ($row['id'] ?? 0);
        $r->content     = (string) ($row['content'] ?? '');
        $r->authorType  = (string) ($row['author_type'] ?? 'admin');
        $r->isFinal     = (bool) ($row['is_final'] ?? false);
        $r->createdAt   = (string) ($row['created_at'] ?? '');
        $r->complaintId = (int) ($row['complaint_id'] ?? 0);
        $r->authorId    = isset($row['author_id']) ? (int) $row['author_id'] : null;
        $r->authorName  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        return $r;
    }
}
