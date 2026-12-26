<?php

/**
 * CampaignModel - a solidarity campaign of the municipality.
 * Campaign 1 --- * Donation. The type says what is collected: money (DT) or items.
 */
class CampaignModel
{
    private int $id = 0;
    private string $title = '';
    private string $description = '';
    private string $type = 'money';
    private float $goalAmount = 0.0;
    private string $endDate = '';
    private string $status = 'active';
    private string $createdAt = '';

    // computed (display only)
    private float $collectedAmount = 0.0;
    private int $donationCount = 0;

    public function getId(): int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getType(): string { return $this->type; }
    public function getGoalAmount(): float { return $this->goalAmount; }
    public function getEndDate(): string { return $this->endDate; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getCollectedAmount(): float { return $this->collectedAmount; }
    public function getDonationCount(): int { return $this->donationCount; }

    public function setTitle(string $title): void { $this->title = $title; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function isMoney(): bool { return $this->type === 'money'; }

    /** "DT" for money, "items" for the other types */
    public function getUnit(): string { return $this->isMoney() ? 'DT' : 'items'; }

    public function isEnded(): bool { return $this->endDate < date('Y-m-d'); }

    /** A citizen can donate only to an active campaign that has not ended */
    public function isOpen(): bool { return $this->status === 'active' && !$this->isEnded(); }

    public function getProgress(): int
    {
        return $this->goalAmount > 0 ? (int) min(100, round($this->collectedAmount * 100 / $this->goalAmount)) : 0;
    }

    public function getDaysLeft(): int
    {
        return max(0, (int) ((strtotime($this->endDate) - strtotime(date('Y-m-d'))) / 86400));
    }

    /** Amount formatted with its unit */
    public function format(float $value): string
    {
        return ($this->isMoney() ? number_format($value, 2, '.', ' ') : (string) (int) $value) . ' ' . $this->getUnit();
    }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->id              = (int) ($row['id'] ?? 0);
        $c->title           = (string) ($row['title'] ?? '');
        $c->description     = (string) ($row['description'] ?? '');
        $c->type            = (string) ($row['type'] ?? 'money');
        $c->goalAmount      = (float) ($row['goal_amount'] ?? 0);
        $c->endDate         = (string) ($row['end_date'] ?? '');
        $c->status          = (string) ($row['status'] ?? 'active');
        $c->createdAt       = (string) ($row['created_at'] ?? '');
        $c->collectedAmount = (float) ($row['collected_amount'] ?? 0);
        $c->donationCount   = (int) ($row['donation_count'] ?? 0);
        return $c;
    }
}
