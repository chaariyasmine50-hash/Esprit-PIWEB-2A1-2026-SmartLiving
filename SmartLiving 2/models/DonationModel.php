<?php

/**
 * DonationModel - a gift of a citizen to a campaign.
 */
class DonationModel
{
    private int $id = 0;
    private float $amount = 0.0;
    private ?string $message = null;
    private bool $anonymous = false;
    private string $donatedAt = '';
    private int $campaignId = 0;
    private int $userId = 0;

    // joined (display only)
    private string $donorName = '';
    private string $campaignTitle = '';
    private string $campaignType = 'money';

    public function getId(): int { return $this->id; }
    public function getAmount(): float { return $this->amount; }
    public function getMessage(): ?string { return $this->message; }
    public function isAnonymous(): bool { return $this->anonymous; }
    public function getDonatedAt(): string { return $this->donatedAt; }
    public function getCampaignId(): int { return $this->campaignId; }
    public function getUserId(): int { return $this->userId; }
    public function getCampaignTitle(): string { return $this->campaignTitle; }
    public function getCampaignType(): string { return $this->campaignType; }

    /** Name shown to the public: hidden for an anonymous donation */
    public function getDisplayName(bool $showReal = false): string
    {
        return $this->anonymous && !$showReal ? 'Anonymous' : $this->donorName;
    }

    public function getFormattedAmount(): string
    {
        return $this->campaignType === 'money' ? number_format($this->amount, 2, '.', ' ') . ' DT' : (int) $this->amount . ' items';
    }

    public static function fromArray(array $row): self
    {
        $d = new self();
        $d->id            = (int) ($row['id'] ?? 0);
        $d->amount        = (float) ($row['amount'] ?? 0);
        $d->message       = isset($row['message']) && $row['message'] !== '' ? (string) $row['message'] : null;
        $d->anonymous     = (bool) ($row['is_anonymous'] ?? false);
        $d->donatedAt     = (string) ($row['donated_at'] ?? '');
        $d->campaignId    = (int) ($row['campaign_id'] ?? 0);
        $d->userId        = (int) ($row['user_id'] ?? 0);
        $d->donorName     = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $d->campaignTitle = (string) ($row['campaign_title'] ?? '');
        $d->campaignType  = (string) ($row['campaign_type'] ?? 'money');
        return $d;
    }
}
