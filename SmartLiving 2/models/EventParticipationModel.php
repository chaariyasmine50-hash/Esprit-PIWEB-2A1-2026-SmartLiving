<?php

class EventParticipationModel
{
    private int $id = 0;
    private int $numberOfTickets = 1;
    private string $ticketCode = '';
    private string $status = 'registered';
    private string $registeredAt = '';
    private int $eventId = 0;
    private int $userId = 0;

    // joined data (for display only)
    private string $eventTitle = '';
    private string $eventDate = '';
    private string $eventLocation = '';
    private int $eventPoints = 0;
    private string $userName = '';
    private string $userEmail = '';

    public function __construct()
    {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNumberOfTickets(): int
    {
        return $this->numberOfTickets;
    }

    public function getTicketCode(): string
    {
        return $this->ticketCode;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getRegisteredAt(): string
    {
        return $this->registeredAt;
    }

    public function getEventId(): int
    {
        return $this->eventId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getEventTitle(): string
    {
        return $this->eventTitle;
    }

    public function getEventDate(): string
    {
        return $this->eventDate;
    }

    public function getEventLocation(): string
    {
        return $this->eventLocation;
    }

    public function getEventPoints(): int
    {
        return $this->eventPoints;
    }

    public function getUserName(): string
    {
        return $this->userName;
    }

    public function getUserEmail(): string
    {
        return $this->userEmail;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setNumberOfTickets(int $numberOfTickets): void
    {
        $this->numberOfTickets = $numberOfTickets;
    }

    public function setTicketCode(string $ticketCode): void
    {
        $this->ticketCode = $ticketCode;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setRegisteredAt(string $registeredAt): void
    {
        $this->registeredAt = $registeredAt;
    }

    public function setEventId(int $eventId): void
    {
        $this->eventId = $eventId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function setEventTitle(string $eventTitle): void
    {
        $this->eventTitle = $eventTitle;
    }

    public function setEventDate(string $eventDate): void
    {
        $this->eventDate = $eventDate;
    }

    public function setEventLocation(string $eventLocation): void
    {
        $this->eventLocation = $eventLocation;
    }

    public function setEventPoints(int $eventPoints): void
    {
        $this->eventPoints = $eventPoints;
    }

    public function setUserName(string $userName): void
    {
        $this->userName = $userName;
    }

    public function setUserEmail(string $userEmail): void
    {
        $this->userEmail = $userEmail;
    }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int) ($row['id'] ?? 0));
        $p->setNumberOfTickets((int) ($row['number_of_tickets'] ?? 1));
        $p->setTicketCode((string) ($row['ticket_code'] ?? ''));
        $p->setStatus((string) ($row['status'] ?? 'registered'));
        $p->setRegisteredAt((string) ($row['registered_at'] ?? ''));
        $p->setEventId((int) ($row['event_id'] ?? 0));
        $p->setUserId((int) ($row['user_id'] ?? 0));
        $p->setEventTitle((string) ($row['event_title'] ?? ''));
        $p->setEventDate((string) ($row['event_date'] ?? ''));
        $p->setEventLocation((string) ($row['event_location'] ?? ''));
        $p->setEventPoints((int) ($row['event_points'] ?? 0));
        $p->setUserName(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
        $p->setUserEmail((string) ($row['email'] ?? ''));
        return $p;
    }
}
