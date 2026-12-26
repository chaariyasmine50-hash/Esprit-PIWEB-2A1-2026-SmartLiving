<?php
declare(strict_types=1);

final class IncidentNotification
{
    private int $id = 0;
    private int $incidentId = 0;
    private int $userId = 0;
    private string $incidentTitle = '';
    private string $status = '';
    private string $createdAt = '';
    private ?string $readAt = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getIncidentId(): int
    {
        return $this->incidentId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getIncidentTitle(): string
    {
        return $this->incidentTitle;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getReadAt(): ?string
    {
        return $this->readAt;
    }

    public static function fromArray(array $row): self
    {
        $notification = new self();
        $notification->id = (int) ($row['id'] ?? 0);
        $notification->incidentId = (int) ($row['incident_id'] ?? 0);
        $notification->userId = (int) ($row['user_id'] ?? 0);
        $notification->incidentTitle = (string) ($row['incident_title'] ?? '');
        $notification->status = (string) ($row['status'] ?? '');
        $notification->createdAt = (string) ($row['created_at'] ?? '');
        $notification->readAt = isset($row['read_at']) ? (string) $row['read_at'] : null;

        return $notification;
    }
}
