<?php
class Comment {
    private ?int $id;
    private int $post_id;
    private int $user_id;
    private string $content;
    private int $is_solution;
    private ?string $created_at;

    public function __construct(
        ?int $id = null,
        int $post_id = 1,
        int $user_id = 1,
        string $content = '',
        int $is_solution = 0,
        ?string $created_at = null
    ) {
        $this->id = $id;
        $this->post_id = $post_id;
        $this->user_id = $user_id;
        $this->content = $content;
        $this->is_solution = $is_solution;
        $this->created_at = $created_at;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getPostId(): int { return $this->post_id; }
    public function setPostId(int $post_id): void { $this->post_id = $post_id; }

    public function getUserId(): int { return $this->user_id; }
    public function setUserId(int $user_id): void { $this->user_id = $user_id; }

    public function getContent(): string { return $this->content; }
    public function setContent(string $content): void { $this->content = $content; }

    public function getIsSolution(): int { return $this->is_solution; }
    public function setIsSolution(int $is_solution): void { $this->is_solution = $is_solution; }

    public function getCreatedAt(): ?string { return $this->created_at; }
    public function setCreatedAt(?string $created_at): void { $this->created_at = $created_at; }
}
?>
