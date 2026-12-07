<?php
class Incident {
    private ?int $id;
    private string $title;
    private string $description;
    private string $location;
    private float $latitude;
    private float $longitude;
    private string $status;
    private string $priority;
    private int $category_id;
    private int $user_id;
    private ?string $created_at;

    public function __construct(
        ?int $id = null,
        string $title = '',
        string $description = '',
        string $location = '',
        float $latitude = 36.8065,
        float $longitude = 10.1815,
        string $status = 'Pending',
        string $priority = 'Normal',
        int $category_id = 1,
        int $user_id = 1,
        ?string $created_at = null
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->location = $location;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->status = $status;
        $this->priority = $priority;
        $this->category_id = $category_id;
        $this->user_id = $user_id;
        $this->created_at = $created_at;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getLocation(): string { return $this->location; }
    public function setLocation(string $location): void { $this->location = $location; }

    public function getLatitude(): float { return $this->latitude; }
    public function setLatitude(float $latitude): void { $this->latitude = $latitude; }

    public function getLongitude(): float { return $this->longitude; }
    public function setLongitude(float $longitude): void { $this->longitude = $longitude; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getPriority(): string { return $this->priority; }
    public function setPriority(string $priority): void { $this->priority = $priority; }

    public function getCategoryId(): int { return $this->category_id; }
    public function setCategoryId(int $category_id): void { $this->category_id = $category_id; }

    public function getUserId(): int { return $this->user_id; }
    public function setUserId(int $user_id): void { $this->user_id = $user_id; }

    public function getCreatedAt(): ?string { return $this->created_at; }
    public function setCreatedAt(?string $created_at): void { $this->created_at = $created_at; }
}
?>
