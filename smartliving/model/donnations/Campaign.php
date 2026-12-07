<?php
class Campaign {
    private ?int $id;
    private string $title;
    private string $description;
    private float $target_amount;
    private float $collected_amount;
    private string $start_date;
    private string $end_date;
    private string $status;
    private string $category_badge;
    private ?string $created_at;

    public function __construct(
        ?int $id = null,
        string $title = '',
        string $description = '',
        float $target_amount = 1000.0,
        float $collected_amount = 0.0,
        string $start_date = '2026-01-01',
        string $end_date = '2026-12-31',
        string $status = 'Active',
        string $category_badge = 'Green Energy',
        ?string $created_at = null
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->target_amount = $target_amount;
        $this->collected_amount = $collected_amount;
        $this->start_date = $start_date;
        $this->end_date = $end_date;
        $this->status = $status;
        $this->category_badge = $category_badge;
        $this->created_at = $created_at;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getTargetAmount(): float { return $this->target_amount; }
    public function setTargetAmount(float $target_amount): void { $this->target_amount = $target_amount; }

    public function getCollectedAmount(): float { return $this->collected_amount; }
    public function setCollectedAmount(float $collected_amount): void { $this->collected_amount = $collected_amount; }

    public function getStartDate(): string { return $this->start_date; }
    public function setStartDate(string $start_date): void { $this->start_date = $start_date; }

    public function getEndDate(): string { return $this->end_date; }
    public function setEndDate(string $end_date): void { $this->end_date = $end_date; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCategoryBadge(): string { return $this->category_badge; }
    public function setCategoryBadge(string $category_badge): void { $this->category_badge = $category_badge; }

    public function getCreatedAt(): ?string { return $this->created_at; }
    public function setCreatedAt(?string $created_at): void { $this->created_at = $created_at; }
}
?>
