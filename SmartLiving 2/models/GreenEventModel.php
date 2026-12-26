<?php

class GreenEventModel
{
    private int $id = 0;
    private string $title = '';
    private string $description = '';
    private string $category = 'cleanup';
    private string $location = '';
    private string $eventDate = '';
    private int $capacity = 0;
    private int $points = 0;
    private string $status = 'active';
    private int $organizerId = 0;
    private string $createdAt = '';

    // computed by the controller (not stored)
    private int $bookedTickets = 0;
    private int $participantCount = 0;

    public function __construct()
    {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getEventDate(): string
    {
        return $this->eventDate;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getOrganizerId(): int
    {
        return $this->organizerId;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getBookedTickets(): int
    {
        return $this->bookedTickets;
    }

    public function getParticipantCount(): int
    {
        return $this->participantCount;
    }

    public function getSeatsLeft(): int
    {
        return max(0, $this->capacity - $this->bookedTickets);
    }

    public function isPast(): bool
    {
        return strtotime($this->eventDate) < time();
    }

    public function isFull(): bool
    {
        return $this->getSeatsLeft() === 0;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function setLocation(string $location): void
    {
        $this->location = $location;
    }

    public function setEventDate(string $eventDate): void
    {
        $this->eventDate = $eventDate;
    }

    public function setCapacity(int $capacity): void
    {
        $this->capacity = $capacity;
    }

    public function setPoints(int $points): void
    {
        $this->points = $points;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setOrganizerId(int $organizerId): void
    {
        $this->organizerId = $organizerId;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setBookedTickets(int $bookedTickets): void
    {
        $this->bookedTickets = $bookedTickets;
    }

    public function setParticipantCount(int $participantCount): void
    {
        $this->participantCount = $participantCount;
    }

    public static function fromArray(array $row): self
    {
        $event = new self();
        $event->setId((int) ($row['id'] ?? 0));
        $event->setTitle((string) ($row['title'] ?? ''));
        $event->setDescription((string) ($row['description'] ?? ''));
        $event->setCategory((string) ($row['category'] ?? 'cleanup'));
        $event->setLocation((string) ($row['location'] ?? ''));
        $event->setEventDate((string) ($row['event_date'] ?? ''));
        $event->setCapacity((int) ($row['capacity'] ?? 0));
        $event->setPoints((int) ($row['points'] ?? 0));
        $event->setStatus((string) ($row['status'] ?? 'active'));
        $event->setOrganizerId((int) ($row['organizer_id'] ?? 0));
        $event->setCreatedAt((string) ($row['created_at'] ?? ''));
        $event->setBookedTickets((int) ($row['booked_tickets'] ?? 0));
        $event->setParticipantCount((int) ($row['participant_count'] ?? 0));
        return $event;
    }
}
