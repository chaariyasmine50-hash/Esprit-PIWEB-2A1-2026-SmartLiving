<?php

class PackModel
{
    private int $id = 0;
    private string $name = '';
    private string $description = '';
    private int $level = 1;
    private string $color = '#16A34A';
    private string $createdAt = '';

    // computed values (filled by the controller, never stored)
    private int $rewardCount = 0;
    private int $goal = 0;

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

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getRewardCount(): int
    {
        return $this->rewardCount;
    }

    public function getGoal(): int
    {
        return $this->goal;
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

    public function setLevel(int $level): void
    {
        $this->level = $level;
    }

    public function setColor(string $color): void
    {
        $this->color = $color;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setRewardCount(int $rewardCount): void
    {
        $this->rewardCount = $rewardCount;
    }

    public function setGoal(int $goal): void
    {
        $this->goal = $goal;
    }

    public static function fromArray(array $row): self
    {
        $pack = new self();
        $pack->setId((int) ($row['id'] ?? 0));
        $pack->setName((string) ($row['name'] ?? ''));
        $pack->setDescription((string) ($row['description'] ?? ''));
        $pack->setLevel((int) ($row['level'] ?? 1));
        $pack->setColor((string) ($row['color'] ?? '#16A34A'));
        $pack->setCreatedAt((string) ($row['created_at'] ?? ''));
        $pack->setRewardCount((int) ($row['reward_count'] ?? 0));
        $pack->setGoal((int) ($row['goal'] ?? 0));
        return $pack;
    }
}
