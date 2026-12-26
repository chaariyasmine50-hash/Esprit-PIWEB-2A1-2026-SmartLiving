<?php

/**
 * ForumWarningModel - a warning sent by an administrator to a citizen of the forum.
 * User 1 --- * ForumWarning
 */
class ForumWarningModel
{
    private int $id = 0;
    private int $userId = 0;
    private ?int $adminId = null;
    private string $reason = '';
    private string $createdAt = '';
    private ?string $readAt = null;

    // joined (display only)
    private string $userName = '';
    private string $adminName = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getAdminId(): ?int { return $this->adminId; }
    public function getReason(): string { return $this->reason; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getReadAt(): ?string { return $this->readAt; }
    public function isRead(): bool { return $this->readAt !== null; }
    public function getUserName(): string { return $this->userName; }
    public function getAdminName(): string { return $this->adminName; }

    public function setReason(string $reason): void { $this->reason = $reason; }

    public static function fromArray(array $row): self
    {
        $w = new self();
        $w->id        = (int) ($row['id'] ?? 0);
        $w->userId    = (int) ($row['user_id'] ?? 0);
        $w->adminId   = isset($row['admin_id']) ? (int) $row['admin_id'] : null;
        $w->reason    = (string) ($row['reason'] ?? '');
        $w->createdAt = (string) ($row['created_at'] ?? '');
        $w->readAt    = !empty($row['read_at']) ? (string) $row['read_at'] : null;
        $w->userName  = trim(($row['user_first_name'] ?? '') . ' ' . ($row['user_last_name'] ?? ''));
        $w->adminName = trim(($row['admin_first_name'] ?? '') . ' ' . ($row['admin_last_name'] ?? ''));
        return $w;
    }
}
