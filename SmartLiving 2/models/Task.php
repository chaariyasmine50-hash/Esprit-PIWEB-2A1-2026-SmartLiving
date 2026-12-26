<?php
declare(strict_types=1);

class Task
{
    private int $id = 0;
    private string $title = '';
    private ?string $description = null;
    private ?string $assignedTeam = null;
    private ?string $dueDate = null;
    private string $status = 'TODO';
    private int $incidentId = 0;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getAssignedTeam(): ?string
    {
        return $this->assignedTeam;
    }

    public function getDueDate(): ?string
    {
        return $this->dueDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getIncidentId(): int
    {
        return $this->incidentId;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setAssignedTeam(?string $assignedTeam): void
    {
        $this->assignedTeam = $assignedTeam;
    }

    public function setDueDate(?string $dueDate): void
    {
        $this->dueDate = $dueDate;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function setIncidentId(int $incidentId): void
    {
        $this->incidentId = $incidentId;
    }

    public static function fromArray(array $row): self
    {
        $task = new self();
        $task->setId((int) ($row['id'] ?? 0));
        $task->setTitle((string) ($row['title'] ?? ''));
        $task->setDescription(isset($row['description']) ? (string) $row['description'] : null);
        $task->setAssignedTeam(isset($row['assignedTeam']) ? (string) $row['assignedTeam'] : null);
        $task->setDueDate(isset($row['dueDate']) ? (string) $row['dueDate'] : null);
        $task->setStatus((string) ($row['status'] ?? 'TODO'));
        $task->setIncidentId((int) ($row['incidentId'] ?? 0));

        return $task;
    }
}
