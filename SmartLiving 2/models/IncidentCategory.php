<?php

class IncidentCategory
{
    private int $id = 0;
    private string $name = '';
    private ?string $description = null;
    private bool $isActive = true;
    private string $createdAt = '';

    public function __construct()
    {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $row): self
    {
        $category = new self();

        $category->setId((int) ($row['id'] ?? 0));
        $category->setName((string) ($row['name'] ?? ''));
        $category->setDescription(
            isset($row['description']) ? (string) $row['description'] : null
        );
        $category->setIsActive(isset($row['is_active']) ? (bool) $row['is_active'] : true);
        $category->setCreatedAt((string) ($row['created_at'] ?? ''));

        return $category;
    }
}
