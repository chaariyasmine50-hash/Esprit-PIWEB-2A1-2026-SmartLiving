<?php

class RewardModel
{
    private int $id = 0;
    private string $name = '';
    private string $description = '';
    private int $requiredPoints = 0;
    private string $icon = 'gift';
    private int $packId = 0;
    private string $packName = '';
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

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getRequiredPoints(): int
    {
        return $this->requiredPoints;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function getPackId(): int
    {
        return $this->packId;
    }

    public function getPackName(): string
    {
        return $this->packName;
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

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setRequiredPoints(int $requiredPoints): void
    {
        $this->requiredPoints = $requiredPoints;
    }

    public function setIcon(string $icon): void
    {
        $this->icon = $icon;
    }

    public function setPackId(int $packId): void
    {
        $this->packId = $packId;
    }

    public function setPackName(string $packName): void
    {
        $this->packName = $packName;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public static function fromArray(array $row): self
    {
        $reward = new self();
        $reward->setId((int) ($row['id'] ?? 0));
        $reward->setName((string) ($row['name'] ?? ''));
        $reward->setDescription((string) ($row['description'] ?? ''));
        $reward->setRequiredPoints((int) ($row['required_points'] ?? 0));
        $reward->setIcon((string) ($row['icon'] ?? 'gift'));
        $reward->setPackId((int) ($row['pack_id'] ?? 0));
        $reward->setPackName((string) ($row['pack_name'] ?? ''));
        $reward->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $reward;
    }
}
