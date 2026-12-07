<?php
class Donation {
    private ?int $id;
    private int $campaign_id;
    private int $user_id;
    private float $amount;
    private string $payment_method;
    private ?string $message;
    private int $is_anonymous;
    private string $status;
    private ?string $donation_date;

    public function __construct(
        ?int $id = null,
        int $campaign_id = 1,
        int $user_id = 1,
        float $amount = 50.0,
        string $payment_method = 'Credit Card',
        ?string $message = null,
        int $is_anonymous = 0,
        string $status = 'Verified',
        ?string $donation_date = null
    ) {
        $this->id = $id;
        $this->campaign_id = $campaign_id;
        $this->user_id = $user_id;
        $this->amount = $amount;
        $this->payment_method = $payment_method;
        $this->message = $message;
        $this->is_anonymous = $is_anonymous;
        $this->status = $status;
        $this->donation_date = $donation_date;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getCampaignId(): int { return $this->campaign_id; }
    public function setCampaignId(int $campaign_id): void { $this->campaign_id = $campaign_id; }

    public function getUserId(): int { return $this->user_id; }
    public function setUserId(int $user_id): void { $this->user_id = $user_id; }

    public function getAmount(): float { return $this->amount; }
    public function setAmount(float $amount): void { $this->amount = $amount; }

    public function getPaymentMethod(): string { return $this->payment_method; }
    public function setPaymentMethod(string $payment_method): void { $this->payment_method = $payment_method; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $message): void { $this->message = $message; }

    public function getIsAnonymous(): int { return $this->is_anonymous; }
    public function setIsAnonymous(int $is_anonymous): void { $this->is_anonymous = $is_anonymous; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getDonationDate(): ?string { return $this->donation_date; }
    public function setDonationDate(?string $donation_date): void { $this->donation_date = $donation_date; }
}
?>
