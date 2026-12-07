<?php
class IncidentCategory {
    private ?int $id;
    private string $name;
    private string $description;
    private string $icon;
    private string $severity_level;
    private ?string $created_at;

    public function __construct(
        ?int $id = null,
        string $name = '',
        string $description = '',
        string $icon = 'fa-city',
        string $severity_level = 'Medium',
        ?string $created_at = null
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->icon = $icon;
        $this->severity_level = $severity_level;
        $this->created_at = $created_at;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getIcon(): string { return $this->icon; }
    public function setIcon(string $icon): void { $this->icon = $icon; }

    public function getSeverityLevel(): string { return $this->severity_level; }
    public function setSeverityLevel(string $severity_level): void { $this->severity_level = $severity_level; }

    public function getCreatedAt(): ?string { return $this->created_at; }
    public function setCreatedAt(?string $created_at): void { $this->created_at = $created_at; }
}
?>
