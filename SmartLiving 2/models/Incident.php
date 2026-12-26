<?php

class Incident
{
    private int $id = 0;
    private string $title = '';
    private ?string $description = null;
    private ?string $photo = null;
    private ?float $latitude = null;
    private ?float $longitude = null;
    private ?string $location = null;
    private string $status = 'SUBMITTED';
    private ?string $priority = null;
    private string $createdAt = '';
    private int $userId = 0;
    private ?int $categoryId = null;

      public function __construct()
    {
    }

    // public function __construct(?int $id = null, string $title, ?string $description, ?string $photo, ?float $latitude, ?float $longitude, ?string $location, string $status = 'SUBMITTED', ?string $priority = null, string $createdAt = '', int $userId = 0, ?int $categoryId = null)
    // {
    //     $this->title = $title;
    //     $this->description = $description;
    //     $this->photo = $photo;
    //     $this->latitude = $latitude;
    //     $this->longitude = $longitude;
    //     $this->location = $location;
    //     $this->status = $status;
    //     $this->priority = $priority;
    //     $this->createdAt = $createdAt;
    //     $this->userId = $userId;
    //     $this->categoryId = $categoryId;
    // }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getPriority(): ?string
    {
        return $this->priority;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setPhoto(?string $photo): void
    {
        $this->photo = $photo;
    }

    public function setLatitude(?float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function setLongitude(?float $longitude): void
    {
        $this->longitude = $longitude;
    }

    public function setLocation(?string $location): void
    {
        $this->location = $location;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setPriority(?string $priority): void
    {
        $this->priority = $priority;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function setCategoryId(?int $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public static function fromArray(array $row): self
    {
        $incident = new self();

        $incident->setId((int) ($row['id'] ?? 0));
        $incident->setTitle((string) ($row['title'] ?? ''));
        $incident->setDescription(
            isset($row['description']) ? (string) $row['description'] : null
        );
        $incident->setPhoto(isset($row['photo']) ? (string) $row['photo'] : null);
        $incident->setLatitude(
            isset($row['latitude']) ? (float) $row['latitude'] : null
        );
        $incident->setLongitude(
            isset($row['longitude']) ? (float) $row['longitude'] : null
        );
        $incident->setLocation(
            isset($row['location']) ? (string) $row['location'] : null
        );
        $incident->setStatus((string) ($row['status'] ?? 'SUBMITTED'));
        $incident->setPriority(
            isset($row['priority']) ? (string) $row['priority'] : null
        );
        $incident->setCreatedAt((string) ($row['createdAt'] ?? ''));
        $incident->setUserId((int) ($row['userId'] ?? 0));
        $incident->setCategoryId(
            isset($row['category_id']) ? (int) $row['category_id'] : null
        );

        return $incident;
    }
}
