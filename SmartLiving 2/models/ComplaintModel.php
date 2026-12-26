<?php

/**
 * ComplaintModel - one complaint filed by a citizen.
 * Attributes + getters/setters only (no SQL), like the other models.
 */
class ComplaintModel
{
    private int $id = 0;
    private string $reference = '';
    private string $subject = '';
    private string $description = '';
    private string $category = 'other';
    private ?string $location = null;
    private string $priority = 'medium';
    private string $status = 'open';
    private ?int $satisfactionRating = null;
    private string $createdAt = '';
    private string $updatedAt = '';
    private int $userId = 0;

    // computed / joined data (for display only)
    private string $userName = '';
    private string $userEmail = '';
    private int $responseCount = 0;
    private int $adminResponseCount = 0;
    private string $lastActivity = '';

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getReference(): string { return $this->reference; }
    public function getSubject(): string { return $this->subject; }
    public function getDescription(): string { return $this->description; }
    public function getCategory(): string { return $this->category; }
    public function getLocation(): ?string { return $this->location; }
    public function getPriority(): string { return $this->priority; }
    public function getStatus(): string { return $this->status; }
    public function getSatisfactionRating(): ?int { return $this->satisfactionRating; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function getUserId(): int { return $this->userId; }
    public function getUserName(): string { return $this->userName; }
    public function getUserEmail(): string { return $this->userEmail; }
    public function getResponseCount(): int { return $this->responseCount; }
    public function getAdminResponseCount(): int { return $this->adminResponseCount; }
    public function getLastActivity(): string { return $this->lastActivity !== '' ? $this->lastActivity : $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setReference(string $reference): void { $this->reference = $reference; }
    public function setSubject(string $subject): void { $this->subject = $subject; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function setLocation(?string $location): void { $this->location = $location; }
    public function setPriority(string $priority): void { $this->priority = $priority; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setSatisfactionRating(?int $rating): void { $this->satisfactionRating = $rating; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    /**
     * The citizen can still edit or delete the complaint while nobody from the municipality answered it.
     */
    public function isEditableByCitizen(): bool
    {
        return $this->status === 'open' && $this->adminResponseCount === 0;
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->id                 = (int) ($row['id'] ?? 0);
        $c->reference          = (string) ($row['reference'] ?? '');
        $c->subject            = (string) ($row['subject'] ?? '');
        $c->description        = (string) ($row['description'] ?? '');
        $c->category           = (string) ($row['category'] ?? 'other');
        $c->location           = isset($row['location']) && $row['location'] !== '' ? (string) $row['location'] : null;
        $c->priority           = (string) ($row['priority'] ?? 'medium');
        $c->status             = (string) ($row['status'] ?? 'open');
        $c->satisfactionRating = isset($row['satisfaction_rating']) ? (int) $row['satisfaction_rating'] : null;
        $c->createdAt          = (string) ($row['created_at'] ?? '');
        $c->updatedAt          = (string) ($row['updated_at'] ?? '');
        $c->userId             = (int) ($row['user_id'] ?? 0);
        $c->userName           = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $c->userEmail          = (string) ($row['email'] ?? '');
        $c->responseCount      = (int) ($row['response_count'] ?? 0);
        $c->adminResponseCount = (int) ($row['admin_response_count'] ?? 0);
        $c->lastActivity       = (string) ($row['last_activity'] ?? '');
        return $c;
    }
}
